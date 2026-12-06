<?php
declare(strict_types=1);
$c=require dirname(__DIR__).'/config.php';$d=$c['db'];
try{$pdo=new PDO('mysql:host='.$d['host'].';dbname='.$d['name'].';charset='.$d['charset'],$d['user'],$d['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}catch(Throwable $e){http_response_code(503);exit('Tracking unavailable');}
$token=preg_replace('/[^a-f0-9]/','',strtolower($_GET['t']??''));$raw=$_GET['u']??'';$url=base64_decode(strtr($raw,'-_','+/'),true);
if(strlen($token)!==48||!$url||!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower(parse_url($url,PHP_URL_SCHEME)??''),['http','https'],true)){http_response_code(400);exit('Invalid tracking link');}
$q=$pdo->prepare("SELECT id FROM email_messages WHERE tracking_token=? AND delivery_status='sent' LIMIT 1");$q->execute([$token]);$id=$q->fetchColumn();if(!$id){http_response_code(404);exit('Link not found');}
$pdo->prepare("UPDATE email_messages SET click_count=click_count+1 WHERE id=?")->execute([$id]);
$ip=hash('sha256',($_SERVER['REMOTE_ADDR']??'').($_SERVER['HTTP_USER_AGENT']??''));
$pdo->prepare("INSERT INTO email_events(email_message_id,event_type,target_url,ip_hash,user_agent) VALUES(?,'click',?,?,?)")->execute([$id,substr($url,0,1000),$ip,substr($_SERVER['HTTP_USER_AGENT']??'',0,500)]);
header('Location: '.$url,true,302);exit;
