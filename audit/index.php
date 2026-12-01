<?php
declare(strict_types=1);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('grabuild_audit_session');
session_set_cookie_params(['lifetime'=>0,'path'=>'/audit/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
session_start();
$private = dirname(__DIR__, 2) . '/private_data/control-cms';
if (!is_dir($private)) @mkdir($private,0700,true);
function audit_h(string $v): string { return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function audit_read(string $file): array { global $private; $p=$private.'/'.$file; if(!is_file($p))return []; $v=json_decode((string)file_get_contents($p),true); return is_array($v)?$v:[]; }
function audit_write(string $file,array $data): bool { global $private; $p=$private.'/'.$file; $j=json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); if($j===false)return false; $ok=file_put_contents($p,$j,LOCK_EX)!==false; if($ok)@chmod($p,0600); return $ok; }
function audit_mail(string $to,string $subject,string $body): bool { $headers="From: Grabuild Audits <audits@grabuild.com>\r\nReply-To: support@grabuild.com\r\nContent-Type: text/plain; charset=UTF-8"; return @mail($to,$subject,$body,$headers); }
if (empty($_SESSION['audit_csrf'])) $_SESSION['audit_csrf']=bin2hex(random_bytes(32));
$error=''; $notice=''; $auditId='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!isset($_POST['csrf']) || !hash_equals($_SESSION['audit_csrf'],(string)$_POST['csrf'])) $error='Your session expired. Reload the page and try again.';
 else {
  $action=(string)($_POST['action']??'request');
  if ($action==='request') {
   $guardPath=$private.'/audit_requests.lock';
   $guard=@fopen($guardPath,'c');
   if(!$guard || !flock($guard,LOCK_EX)){
    if($guard) fclose($guard);
    $error='The audit system is temporarily busy. Please try again shortly.';
   } else {
   $honeypot=trim((string)($_POST['company_website']??''));
   if($honeypot!==''){
    $notice='Thank you. If your request was submitted successfully, you will receive an email.';
   } else {
    $saltPath=$private.'/audit_rate_salt.key';
    if(!is_file($saltPath)){
     $salt=@bin2hex(random_bytes(32));
     if(@file_put_contents($saltPath,$salt,LOCK_EX)===false)$salt='';
     else @chmod($saltPath,0600);
    } else $salt=trim((string)@file_get_contents($saltPath));
    if(strlen($salt)!==64 || !ctype_xdigit($salt)){
     $error='The audit security check is temporarily unavailable. Please try again later.';
    } else {
     $rateFile='audit_rate_limits.json';
     $rates=audit_read($rateFile);
     $ratePath=$private.'/'.$rateFile;
     if(is_file($ratePath) && !is_array(json_decode((string)@file_get_contents($ratePath),true))){
      $error='The audit security check needs administrator attention.';
     } else {
      $now=time();
      foreach($rates as $key=>$times){
       if(!is_array($times)){$rates[$key]=[];continue;}
       $rates[$key]=array_values(array_filter($times,static fn($t)=>is_numeric($t)&&(int)$t>$now-3600));
       if(!$rates[$key])unset($rates[$key]);
      }
      $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
      $rateKey=hash_hmac('sha256',$ip,$salt);
      $recentAttempts=$rates[$rateKey]??[];
      if(count($recentAttempts)>=5){
       $error='Too many audit requests from this connection. Please try again later.';
      } else {
       $recentAttempts[]=$now;
       $rates[$rateKey]=$recentAttempts;
       if(!audit_write($rateFile,$rates))$error='The audit security check could not be saved. Please try again later.';
      }
     }
    }
    if(!$error){
   $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??''))); $phone=trim((string)($_POST['phone']??'')); $url=trim((string)($_POST['website_url']??'')); $type=(string)($_POST['audit_type']??'');
   $parts=parse_url($url); $host=strtolower((string)($parts['host']??'')); $host=preg_replace('/^www\./','',$host);
   if ($name===''||strlen($name)>100) $error='Please enter your name.';
   elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190) $error='Please enter a valid email address.';
   elseif(!preg_match('/^[0-9+().\-\s]{7,25}$/',$phone)) $error='Please enter a valid phone number.';
   elseif(!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)($parts['scheme']??'')),['http','https'],true)||$host===''||!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/',$host)) $error='Please enter a complete website URL, including https://.';
   elseif(!in_array($type,['technical','on-page','local'],true)) $error='Please select an audit type.';
   else {
    $audits=audit_read('audits.json'); $recent=false;
    foreach($audits as $a) if(($a['site_key']??'')===$host && strtotime((string)($a['created_at']??''))>time()-30*86400){$recent=true;break;}
    if($recent) $error='A free audit for this website has already been requested within the last 30 days.';
    else {
     $lockPath=$private.'/audit_sequence.lock'; $lock=@fopen($lockPath,'c');
     $next=null;
     if(!$lock || !flock($lock,LOCK_EX)) {
      if($lock) fclose($lock);
      $error='The audit system is temporarily busy. Please try again shortly.';
     } else {
      $seqPath=$private.'/audit_sequence.json';
      $next=11750;
      $sequenceValid=true;
      if(is_file($seqPath)) {
       $decoded=json_decode((string)file_get_contents($seqPath),true);
       if(!is_array($decoded) || !isset($decoded['next']) || !is_numeric($decoded['next']) || (int)$decoded['next']<11750) {
        $sequenceValid=false;
       } else $next=(int)$decoded['next'];
      }
      if(!$sequenceValid) {
       $error='The Audit ID sequence needs administrator attention. Please contact support.';
       $next=null;
      } else {
       $tmp=$private.'/audit_sequence_'.bin2hex(random_bytes(8)).'.tmp';
       $saved=@file_put_contents($tmp,json_encode(['next'=>$next+1]),LOCK_EX);
       if($saved===false || !@rename($tmp,$seqPath)) {
        @unlink($tmp);
        $error='Could not reserve an Audit ID. Please try again later.';
        $next=null;
       } else @chmod($seqPath,0600);
      }
      flock($lock,LOCK_UN); fclose($lock); @chmod($lockPath,0600);
     }
     if($next!==null) {
     $auditId=(string)$next; $token=bin2hex(random_bytes(32));
     $record=['id'=>$auditId,'name'=>$name,'email'=>$email,'phone'=>$phone,'website_url'=>$url,'site_key'=>$host,'audit_type'=>$type,'status'=>'received','created_at'=>gmdate('c'),'updated_at'=>gmdate('c'),'report_file'=>null,'report_name'=>null,'access_token_hash'=>hash('sha256',$token),'admin_note'=>''];
     $audits[]=$record;
     if(audit_write('audits.json',$audits)){
      $link='https://grabuild.com/audit/download.php?id='.rawurlencode($auditId).'&token='.rawurlencode($token);
      $sent=audit_mail($email,'Your Grabuild Website Audit ID: '.$auditId,"Hello ".$name.",\n\nYour free website audit request has been received.\nAudit ID: ".$auditId."\nWebsite: ".$url."\nType: ".$type."\n\nKeep this secure report-access link for later: ".$link."\n\nStandard report target: within 72 hours. Free assistance target: within 6 hours where available.\n\nGrabuild");
      $notice='Your request has been saved. Your Audit ID is '.$auditId.'. '.($sent?'We have sent the details to your email.':'Email delivery could not be confirmed; please save your Audit ID and return to this page to recover access.');
      $_SESSION['last_audit_id']=$auditId;
     } else $error='We could not save your request. Please try again later.';
     }
    }
   }
    }
   }
   flock($guard,LOCK_UN);
   fclose($guard);
   @chmod($guardPath,0600);
   }
  } elseif($action==='recover') {
   $email=strtolower(trim((string)($_POST['recover_email']??'')));
   if(!filter_var($email,FILTER_VALIDATE_EMAIL)) $error='Enter the email address used for the audit request.';
   else {
    $audits=audit_read('audits.json'); $links=[];
    foreach($audits as &$a) if(strtolower((string)($a['email']??''))===$email){
     $token=bin2hex(random_bytes(32)); $a['access_token_hash']=hash('sha256',$token);
     $links[]='Audit ID: '.$a['id'].' | Website: '.$a['website_url'].' | Status: '.$a['status'].' | Access: https://grabuild.com/audit/download.php?id='.rawurlencode((string)$a['id']).'&token='.$token;
    }
    unset($a);
    if($links){
     if(audit_write('audits.json',$audits)){
      $sent=audit_mail($email,'Your Grabuild audit details',"Your audit records:\n\n".implode("\n\n",$links)."\n\nKeep these links private.");
     } else {
      $links=[];
      $error='We could not save the recovery request. Please try again later.';
     }
    }
    if(!$error)$notice='If matching audit records exist, their details and secure access links have been sent to that email address.';
   }
  }
 }
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="index,follow"><title>Free Website SEO Audit | Grabuild</title><meta name="description" content="Request a free website SEO audit from Grabuild. Choose a technical, on-page or local SEO review and receive your report by email."><link rel="stylesheet" href="../control/assets/style.css"><style>.audit-wrap{max-width:980px;margin:50px auto;padding:24px}.audit-head{text-align:center;margin-bottom:30px}.audit-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:20px}.audit-box{background:var(--panel);border:1px solid var(--line);border-radius:16px;padding:25px}.audit-box input,.audit-box select{margin-bottom:4px}.audit-box button{margin-top:18px}.audit-box .muted{font-size:13px}.audit-box .eyebrow{margin:0 0 10px}.audit-note{border-left:3px solid var(--accent);padding:12px 15px;background:#171a20;margin:20px 0;font-size:13px}.audit-brand{display:block;margin-bottom:28px}.audit-trap{position:absolute!important;left:-10000px!important;top:auto!important;width:1px!important;height:1px!important;overflow:hidden!important}@media(max-width:760px){.audit-grid{grid-template-columns:1fr}.audit-wrap{margin:20px auto;padding:15px}}</style></head><body><main class="audit-wrap"><a class="brand audit-brand" href="../">GRABUILD<span>.</span></a><header class="audit-head"><p class="eyebrow">FREE WEBSITE REVIEW</p><h1>Request Your Free SEO Audit</h1><p class="muted">Choose the review that best fits your website. No account or login required.</p></header>
<?php if($error):?><div class="notice error"><?=audit_h($error)?></div><?php endif;?><?php if($notice):?><div class="notice"><?=audit_h($notice)?></div><?php endif;?>
<div class="audit-grid"><section class="audit-box"><p class="eyebrow">NEW REQUEST</p><h2>Get your audit</h2><form method="post"><input type="hidden" name="csrf" value="<?=audit_h($_SESSION['audit_csrf'])?>"><input type="hidden" name="action" value="request"><div class="audit-trap" aria-hidden="true"><label for="company_website">Leave this field empty</label><input id="company_website" name="company_website" type="text" tabindex="-1" autocomplete="off"></div><label>Your name</label><input name="name" maxlength="100" required autocomplete="name"><label>Email address</label><input type="email" name="email" maxlength="190" required autocomplete="email"><label>Phone number</label><input type="tel" name="phone" maxlength="25" required autocomplete="tel"><label>Website URL</label><input type="url" name="website_url" placeholder="https://example.com" required><label>Audit type</label><select name="audit_type" required><option value="">Choose an audit</option><option value="technical">Technical SEO Audit</option><option value="on-page">On-Page SEO Audit</option><option value="local">Local SEO Audit</option></select><p class="muted">Your details are used to process this audit and contact you about its report. No marketing opt-in is required.</p><button type="submit">Request Free Audit</button></form></section>
<aside class="audit-box"><p class="eyebrow">REPORT ACCESS</p><h2>Already requested?</h2><p class="muted">Use the secure link sent to your email to access a completed report. If you have lost your Audit ID, request recovery below.</p><div class="audit-note"><strong>Report target:</strong> within 72 hours.<br><strong>Free assistance:</strong> target response within 6 hours, subject to availability.</div><form method="post"><input type="hidden" name="csrf" value="<?=audit_h($_SESSION['audit_csrf'])?>"><input type="hidden" name="action" value="recover"><label>Registered email address</label><input type="email" name="recover_email" required placeholder="you@example.com"><button type="submit">Recover Audit Details</button></form></aside></div><p class="muted" style="text-align:center;margin-top:28px;font-size:12px">© Grabuild · <a class="text-link" href="../">Back to website</a></p></main></body></html>
