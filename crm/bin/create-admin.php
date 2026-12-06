<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI only.\n"); }
$configFile = dirname(__DIR__) . '/config.php';
if (!is_file($configFile)) exit("Create crm/config.php first.\n");
$c = require $configFile; $d=$c['db'];
$pdo=new PDO('mysql:host='.$d['host'].';dbname='.$d['name'].';charset='.$d['charset'],$d['user'],$d['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name=trim($argv[1]??'');$email=strtolower(trim($argv[2]??''));
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)){exit("Usage: php bin/create-admin.php \"Admin Name\" admin@example.com\n");}
fwrite(STDOUT,"New password: ");$password=trim((string)fgets(STDIN));
if(strlen($password)<12)exit("Use at least 12 characters.\n");
$q=$pdo->prepare("INSERT INTO admins(name,email,password_hash,role) VALUES(?,?,?,'owner')");
$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
fwrite(STDOUT,"Administrator created. Delete this script after setup if desired.\n");
