<?php
declare(strict_types=1);
require_once __DIR__ . '/../control/includes/bootstrap.php';
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$id=(string)($_GET['id']??'');
$token=(string)($_GET['token']??'');
if($id===''||!preg_match('/^[0-9]{1,12}$/',$id)){http_response_code(404);exit('Report not found.');}

$lockPath=$PRIVATE_DIR.'/audits.lock';
$lock=@fopen($lockPath,'c');
if(!$lock||!flock($lock,LOCK_EX)){if($lock)fclose($lock);http_response_code(503);exit('Report is temporarily unavailable. Please try again.');}
$audits=read_json('audits.json',[]);
$index=null;
foreach($audits as $i=>$audit)if((string)($audit['id']??'')===$id){$index=$i;break;}
if($index===null){flock($lock,LOCK_UN);fclose($lock);http_response_code(404);exit('Report not found.');}
$audit=$audits[$index];
$tokenValid=preg_match('/^[a-f0-9]{64}$/',$token)===1 && hash_equals((string)($audit['access_token_hash']??''),hash('sha256',$token));
$memberValid=!empty($_SESSION['user_id']) && strtolower((string)($_SESSION['user_email']??''))===strtolower((string)($audit['email']??''));
$portalValid=!empty($_SESSION['audit_verified_email'])
    && (int)($_SESSION['audit_verified_until']??0)>=time()
    && strtolower((string)$_SESSION['audit_verified_email'])===strtolower((string)($audit['email']??''));
if(!$tokenValid&&!$memberValid&&!$portalValid){flock($lock,LOCK_UN);fclose($lock);http_response_code(403);exit('Please verify your email through the audit history portal or use your secure report link.');}
if(($audit['status']??'')!=='report_ready'||empty($audit['report_file'])){flock($lock,LOCK_UN);fclose($lock);http_response_code(409);exit('Your report is not ready yet.');}
$file=basename((string)$audit['report_file']);
$path=$PRIVATE_DIR.'/audit-reports/'.$file;
if(!is_file($path)||!is_readable($path)){flock($lock,LOCK_UN);fclose($lock);http_response_code(404);exit('Report file not found.');}
$content=@file_get_contents($path);
if($content===false||substr($content,0,5)!=='%PDF-'){flock($lock,LOCK_UN);fclose($lock);http_response_code(500);exit('The report file could not be read.');}

// Count only a valid, readable report download request; retain an audit trail.
$audits[$index]['download_count']=(int)($audits[$index]['download_count']??0)+1;
$audits[$index]['last_downloaded_at']=gmdate('c');
$audits[$index]['last_downloaded_by']=$memberValid?'member':($portalValid?'verified_audit_portal':'secure_link');
if(!write_json('audits.json',$audits)){flock($lock,LOCK_UN);fclose($lock);http_response_code(503);exit('Download could not be recorded. Please try again.');}
flock($lock,LOCK_UN);fclose($lock);

header('Content-Type: application/pdf');
header('Content-Length: '.strlen($content));
header('Content-Disposition: attachment; filename="Grabuild-Audit-'.$id.'.pdf"');
echo $content;
exit;
