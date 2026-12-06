<?php
declare(strict_types=1);
$c=require dirname(__DIR__).'/config.php';$d=$c['db'];
try{$pdo=new PDO('mysql:host='.$d['host'].';dbname='.$d['name'].';charset='.$d['charset'],$d['user'],$d['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);}catch(Throwable $e){http_response_code(204);exit;}
$token=preg_replace('/[^a-f0-9]/','',strtolower($_GET['t']??''));
if(strlen($token)===48){
$q=$pdo->prepare("SELECT em.id,em.lead_id,l.pipeline_status,l.replied_at,l.unsubscribed_at FROM email_messages em JOIN leads l ON l.id=em.lead_id WHERE em.tracking_token=? AND em.delivery_status='sent' LIMIT 1");$q->execute([$token]);$m=$q->fetch();
if($m){
$pdo->prepare("UPDATE email_messages SET first_opened_at=COALESCE(first_opened_at,NOW()),open_count=open_count+1 WHERE id=?")->execute([$m['id']]);
$ip=hash('sha256',($_SERVER['REMOTE_ADDR']??'').($_SERVER['HTTP_USER_AGENT']??''));
$pdo->prepare("INSERT INTO email_events(email_message_id,event_type,ip_hash,user_agent) VALUES(?,'open',?,?)")->execute([$m['id'],$ip,substr($_SERVER['HTTP_USER_AGENT']??'',0,500)]);
if(!$m['replied_at']&&!$m['unsubscribed_at']&&!in_array($m['pipeline_status'],['Interested','Converted','Not Interested','Bounced','Unsubscribed'],true)){
$pdo->prepare("UPDATE leads SET pipeline_status='Opened' WHERE id=? AND pipeline_status IN ('First Email Sent','New Lead')")->execute([$m['lead_id']]);
$exists=$pdo->prepare("SELECT COUNT(*) FROM followups WHERE email_message_id=?");$exists->execute([$m['id']]);
if(!(int)$exists->fetchColumn()){foreach([3,6,10] as $i=>$days){$due=(new DateTimeImmutable('now'))->modify("+{$days} days")->format('Y-m-d H:i:s');$pdo->prepare("INSERT INTO followups(lead_id,email_message_id,sequence_no,due_at) VALUES(?,?,?,?)")->execute([$m['lead_id'],$m['id'],$i+1,$due]);if($i===0){$pdo->prepare('UPDATE leads SET next_followup_at=? WHERE id=?')->execute([$due,$m['lead_id']]);}}}
}
}}
header('Content-Type: image/gif');header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');echo base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=');
