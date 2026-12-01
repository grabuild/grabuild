<?php
declare(strict_types=1);
$private=dirname(__DIR__,2).'/private_data/control-cms';
$audits=[];$p=$private.'/audits.json';if(is_file($p)){$v=json_decode((string)file_get_contents($p),true);if(is_array($v))$audits=$v;}
header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
$id=(string)($_GET['id']??'');$token=(string)($_GET['token']??'');$found=null;
foreach($audits as $a)if(($a['id']??'')===$id){$found=$a;break;}
if(!$found||!preg_match('/^[a-f0-9]{64}$/',$token)||!hash_equals((string)($found['access_token_hash']??''),hash('sha256',$token))){http_response_code(403);exit('Invalid or expired report access link. Use the recovery form on the audit page.');}
if(($found['status']??'')!=='report_ready'||empty($found['report_file'])){header('Content-Type:text/html; charset=UTF-8');echo '<!doctype html><meta name="viewport" content="width=device-width"><title>Audit Status</title><p>Your report is not ready yet. Current status: '.htmlspecialchars((string)$found['status'],ENT_QUOTES,'UTF-8').'. Please check again later.</p>';exit;}
$file=basename((string)$found['report_file']);$path=$private.'/audit-reports/'.$file;if(!is_file($path)){http_response_code(404);exit('Report file not found.');}
header('X-Content-Type-Options: nosniff');header('Content-Type: application/pdf');header('Content-Length: '.filesize($path));header('Content-Disposition: attachment; filename="Grabuild-Audit-'.$id.'.pdf"');readfile($path);exit;
