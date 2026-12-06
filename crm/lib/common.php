<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
  $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  session_name('grabuild_crm_session');
  session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
  session_start();
}
$configFile=dirname(__DIR__).'/config.php';
if(!is_file($configFile)){http_response_code(503);exit('CRM setup required.');}
$config=require $configFile;
date_default_timezone_set($config['app']['timezone']??'Asia/Dhaka');
$d=$config['db'];
$pdo=new PDO('mysql:host='.$d['host'].';dbname='.$d['name'].';charset='.($d['charset']??'utf8mb4'),$d['user'],$d['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
function h($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function csrf():string{if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf():void{if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(419);exit('Session expired. Please reload.');}}
function require_admin():void{if(empty($_SESSION['admin_id'])){header('Location: index.php');exit;}}
function redirect_to(string $url='index.php'):never{header('Location: '.$url);exit;}
function notice(string $msg):void{$_SESSION['notice']=$msg;}
function base_url():string{return rtrim($GLOBALS['config']['app']['base_url']??'https://crm.grabuild.com','/');}
function mailer():object{
  $autoload=dirname(__DIR__).'/vendor/autoload.php';
  if(!is_file($autoload))throw new RuntimeException('Composer packages are missing. Run composer install.');
  require_once $autoload;
  $s=$GLOBALS['config']['smtp'];
  if(empty($s['host'])||empty($s['from_email']))throw new RuntimeException('SMTP settings are not configured in private config.php.');
  $m=new PHPMailer\PHPMailer\PHPMailer(true);
  $m->isSMTP();$m->Host=$s['host'];$m->SMTPAuth=true;$m->Username=$s['username'];$m->Password=$s['password'];$m->Port=(int)($s['port']??587);
  $enc=strtolower($s['encryption']??'tls');
  if($enc==='ssl')$m->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;elseif($enc==='tls')$m->SMTPSecure=PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
  $m->CharSet='UTF-8';$m->setFrom($s['from_email'],$s['from_name']??'Grabuild');return $m;
}
function stop_followups(PDO $pdo,int $leadId):void{$pdo->prepare("UPDATE followups SET status='cancelled' WHERE lead_id=? AND status='pending'")->execute([$leadId]);$pdo->prepare("UPDATE leads SET next_followup_at=NULL WHERE id=?")->execute([$leadId]);}
