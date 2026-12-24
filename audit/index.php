<?php
declare(strict_types=1);
require_once __DIR__ . '/../control/includes/bootstrap.php';
$memberCurrent = null;
if (!empty($_SESSION['user_id'])) {
 $memberUsers = read_json('users.json', []);
 foreach ($memberUsers as $member) if (($member['id'] ?? '') === $_SESSION['user_id'] && ($member['status'] ?? 'active') === 'active') { $memberCurrent = $member; break; }
 if (!$memberCurrent) unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name']);
}
$memberLoggedIn = is_array($memberCurrent);
$private = dirname(__DIR__, 2) . '/private_data/control-cms';
if (!is_dir($private)) @mkdir($private,0700,true);
function audit_h(string $v): string { return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function audit_read(string $file): array { global $private; $p=$private.'/'.$file; if(!is_file($p))return []; $v=json_decode((string)file_get_contents($p),true); return is_array($v)?$v:[]; }
function audit_write(string $file,array $data): bool { global $private; $p=$private.'/'.$file; $j=json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); if($j===false)return false; $ok=file_put_contents($p,$j,LOCK_EX)!==false; if($ok)@chmod($p,0600); return $ok; }
function audit_mail(string $to,string $subject,string $body): bool { require_once __DIR__ . '/../control/includes/email.php'; $headers="From: Grabuild Audits <audits@grabuild.com>\r\nReply-To: support@grabuild.com\r\nContent-Type: text/plain; charset=UTF-8"; return grabuild_mail_send($to,$subject,$body,$headers); }

$error=''; $notice=''; $auditId='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!csrf_valid()) $error='Your session expired. Reload the page and try again.';
 else {
  $action=(string)($_POST['action']??'request');
  if ($action==='request') {
   $guardPath=$private.'/audits.lock';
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
    $audits=audit_read('audits.json');
    // Repeat requests are allowed; retain all previous audit records.
    {
     $lockPath=$private.'/audit_sequence.lock'; $lock=@fopen($lockPath,'c');
     $next=null;
     if(!$lock || !flock($lock,LOCK_EX)) {
      if($lock) fclose($lock);
      $error='The audit system is temporarily busy. Please try again shortly.';
     } else {
      $seqPath=$private.'/audit_sequence.json';
      $next=11750;
      $sequenceValid=true;
      $maxExistingId=11749;
      foreach($audits as $existingAudit){$existingId=(string)($existingAudit['id']??'');if(preg_match('/^[0-9]{1,12}$/',$existingId))$maxExistingId=max($maxExistingId,(int)$existingId);}
      if(is_file($seqPath)) {
       $decoded=json_decode((string)file_get_contents($seqPath),true);
       if(!is_array($decoded) || !isset($decoded['next']) || !is_numeric($decoded['next']) || (int)$decoded['next']<11750) {
        $sequenceValid=false;
       } else $next=(int)$decoded['next'];
      }
      $next=max($next,$maxExistingId+1);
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
      require_once __DIR__ . '/../control/includes/email.php';
      $typeLabel=['technical'=>'Technical SEO Audit','on-page'=>'On-Page SEO Audit','local'=>'Local SEO Audit'][$type]??$type;
      $sent=grabuild_send_email(
       $email,
       'We Received Your SEO Audit Request | Grabuild',
       $name,
       'AUDIT REQUEST RECEIVED',
       'We’ve received your request',
       'Thank you for requesting a free website SEO review. Your request has been saved successfully. We’ll email you when your audit moves into review and again when your PDF report is ready.',
       ['Audit ID'=>'#'.$auditId,'Website'=>$url,'Audit type'=>$typeLabel,'Status'=>'Received'],
       'Visit the audit page',
       'https://grabuild.com/audit/',
       'Our standard report target is within 72 hours. Free assistance is subject to availability.'
      );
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
  } elseif($action==='logout_access') {
   unset($_SESSION['audit_verified_email'],$_SESSION['audit_verified_audit_id'],$_SESSION['audit_verified_until']);
   $notice='You have signed out of your audit results.';
  } elseif($action==='recover') {
   $lookup=strtolower(trim((string)($_POST['recover_lookup']??'')));
   $auditIdLookup='';
   $email='';
   if(filter_var($lookup,FILTER_VALIDATE_EMAIL)) {
    $email=$lookup;
   } elseif(preg_match('/^[0-9]{1,12}$/',$lookup)) {
    $auditIdLookup=$lookup;
   } else {
    $error='Enter a valid email address or Audit ID.';
   }
   if(!$error) {
    $portalLockPath=$private.'/audit_portal_tokens.lock';
    $portalLock=@fopen($portalLockPath,'c');
    if(!$portalLock||!flock($portalLock,LOCK_EX)){
     if($portalLock)fclose($portalLock);
     $notice='If matching audit records exist, a secure history-access link will be sent to that email address. Check your inbox.';
    } else {
     $auditsLockPath=$private.'/audits.lock';
     $auditsLock=@fopen($auditsLockPath,'c');
     $audits=[];
     if($auditsLock&&flock($auditsLock,LOCK_SH)){
      $audits=audit_read('audits.json');
      flock($auditsLock,LOCK_UN);fclose($auditsLock);
     } else {
      if($auditsLock)fclose($auditsLock);
     }
     $matches=false;
     foreach($audits as $a){
      if($auditIdLookup!=='' && (string)($a['id']??'')===$auditIdLookup){$email=strtolower((string)($a['email']??''));$matches=filter_var($email,FILTER_VALIDATE_EMAIL)!==false;break;}
      if($auditIdLookup==='' && strtolower((string)($a['email']??''))===$email){$matches=true;break;}
     }
     if($matches){
      $rateFile='audit_portal_recovery_limits.json';
      $ratePath=$private.'/'.$rateFile;
      $limits=audit_read($rateFile);
      if(is_file($ratePath)&&!is_array(json_decode((string)@file_get_contents($ratePath),true)))$limits=[];
      $now=time();
      foreach($limits as $key=>$times){
       if(!is_array($times)){$limits[$key]=[];continue;}
       $limits[$key]=array_values(array_filter($times,static fn($t)=>is_numeric($t)&&(int)$t>$now-3600));
       if(!$limits[$key])unset($limits[$key]);
      }
      $rateKey=hash('sha256',$email);
      $recent=array_values(array_filter($limits[$rateKey]??[],static fn($t)=>is_numeric($t)&&(int)$t>$now-3600));
      if(count($recent)<5){
       $recent[]=$now;
       $limits[$rateKey]=$recent;
       if(audit_write($rateFile,$limits)){
        $tokens=audit_read('audit_portal_tokens.json');
        foreach($tokens as $key=>$entry)if(!is_array($entry)||(int)($entry['expires_at']??0)<$now)unset($tokens[$key]);
        $portalToken=bin2hex(random_bytes(32));
        $tokenHash=hash('sha256',$portalToken);
        $tokens[$tokenHash]=['email'=>$email,'audit_id'=>$auditIdLookup!==''?$auditIdLookup:null,'expires_at'=>$now+1800,'created_at'=>gmdate('c')];
        if(audit_write('audit_portal_tokens.json',$tokens)){
         $portalLink='https://grabuild.com/audit/history.php?token='.rawurlencode($portalToken);
         $sent=audit_mail($email,'Secure access to your Grabuild audit history',"You requested access to your Grabuild audit information.\n\nOpen this secure link within 30 minutes:\n".$portalLink."\n\nFor your security, the link can be used once. If you did not request this, you can ignore this email.");
         if(!$sent){unset($tokens[$tokenHash]);audit_write('audit_portal_tokens.json',$tokens);}
        }
       }
      }
     }
     flock($portalLock,LOCK_UN);fclose($portalLock);@chmod($portalLockPath,0600);
     $notice='If matching audit records exist, a secure history-access link will be sent to that email address. Check your inbox.';
    }
   }
  }

 }
}

// Load audit results only after the email ownership has been verified.
$accessRecords=[];
$accessEmail=strtolower((string)($_SESSION['audit_verified_email']??''));
$accessUntil=(int)($_SESSION['audit_verified_until']??0);
if($accessEmail!=='' && $accessUntil>=time()){
 $accessId=(string)($_SESSION['audit_verified_audit_id']??'');
 $readLockPath=$private.'/audits.lock';
 $readLock=@fopen($readLockPath,'c');
 if($readLock && flock($readLock,LOCK_SH)){
  foreach(audit_read('audits.json') as $item){
   if(strtolower((string)($item['email']??''))===$accessEmail && ($accessId==='' || (string)($item['id']??'')===$accessId))$accessRecords[]=$item;
  }
  flock($readLock,LOCK_UN);fclose($readLock);
 } else { if($readLock)fclose($readLock); $error='Audit records are temporarily unavailable. Please reload this page.'; }
 usort($accessRecords,static fn($a,$b)=>strcmp((string)($b['created_at']??''),(string)($a['created_at']??'')));
} else {
 unset($_SESSION['audit_verified_email'],$_SESSION['audit_verified_audit_id'],$_SESSION['audit_verified_until']);
}
// Select the most relevant request for the report/status panel below the service targets.
$targetAuditRecord = $accessRecords[0] ?? null;
if (!$targetAuditRecord) {
 $targetAuditId = (string)($_SESSION['last_audit_id'] ?? '');
 $targetEmail = $memberLoggedIn ? strtolower((string)($memberCurrent['email'] ?? '')) : '';
 if ($targetAuditId !== '' || $targetEmail !== '') {
  $targetLockPath = $private . '/audits.lock';
  $targetLock = @fopen($targetLockPath, 'c');
  if ($targetLock && flock($targetLock, LOCK_SH)) {
   $targetAudits = audit_read('audits.json');
   flock($targetLock, LOCK_UN);
   fclose($targetLock);
   foreach (array_reverse($targetAudits) as $candidate) {
    $sameId = $targetAuditId !== '' && (string)($candidate['id'] ?? '') === $targetAuditId;
    $sameMember = $targetEmail !== '' && strtolower((string)($candidate['email'] ?? '')) === $targetEmail;
    if ($sameId || $sameMember) { $targetAuditRecord = $candidate; break; }
   }
  } elseif ($targetLock) fclose($targetLock);
 }
}
function audit_status_label(string $status): string {
 return ['received'=>'Request Received','in_review'=>'Under Review','report_ready'=>'Report Ready','completed'=>'Completed'][$status]??ucwords(str_replace('_',' ',$status));
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="index,follow"><title>Free Website SEO Audit | Grabuild</title><meta name="description" content="Request a free website SEO audit from Grabuild. Choose a technical, on-page or local SEO review and receive your report by email."><link rel="stylesheet" href="../control/assets/style.css?v=20261203"><style>
.audit-page{min-height:100vh;background:#F7F6F3;color:#29283A}
.audit-page .main-content{max-width:1500px;padding:clamp(20px,4vw,48px)}
.audit-page .sidebar{background:#29283A;color:#fff;padding:27px 18px}
.audit-page .sidebar .brand{color:#fff;font-size:24px}
.audit-page .sidebar .eyebrow{color:#B9B2D6;margin:36px 0 13px}
.audit-page .sidebar nav a{color:#D4D1E0;border-radius:11px;padding:12px 13px}
.audit-page .sidebar nav a:hover,.audit-page .sidebar nav a.active{background:rgba(255,255,255,.12);color:#fff;box-shadow:inset 3px 0 #FF91A5}
.audit-page .logout{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);color:#fff}
.audit-page .topbar{border:0;padding:0 0 18px}
.audit-page .topbar h1{font-size:30px;margin:0}
.audit-wrap{max-width:1080px;margin:12px auto 35px;padding:0}
.audit-head{text-align:center;margin-bottom:26px}
.audit-head .eyebrow{color:#A16B9C;margin:0 0 9px}
.audit-head h1{font-size:clamp(27px,4vw,38px);line-height:1.15;margin:0 0 10px;color:#29283A}
.audit-head>p:last-child{color:#77798B;font-size:14px;margin:0}
.audit-grid{display:grid;grid-template-columns:1.15fr .85fr;gap:18px;align-items:start}
.audit-box{background:#fff;border:1px solid #ECEAF0;border-radius:19px;padding:clamp(19px,3vw,28px);box-shadow:0 8px 26px rgba(48,42,74,.045);min-width:0}
.audit-box .eyebrow{font-size:10px;letter-spacing:1.3px;font-weight:800;color:#A16B9C;margin:0 0 8px}
.audit-box h2{font-size:21px;margin:0 0 19px;color:#29283A}
.audit-box label{display:block!important;font-size:13px;font-weight:700;color:#454357;margin:15px 0 7px}
.audit-box input,.audit-box select{display:block;width:100%;min-height:47px;margin:0!important;padding:11px 13px;border:1px solid #DEDCE6;border-radius:11px;background:#fff;color:#29283A;font:inherit;font-size:14px;box-sizing:border-box}
.audit-box input:focus,.audit-box select:focus{outline:3px solid #F47F9625;border-color:#F47F96}
.audit-box button{margin-top:18px;width:100%;min-height:48px;border-radius:12px}
.audit-box .muted{font-size:12px;line-height:1.65;color:#77798B;margin:14px 0 0}
.audit-note{border:1px solid #F7DDE2;border-left:3px solid #FF788D;border-radius:11px;background:#FFF3F5;color:#69404A;padding:14px 15px;margin:19px 0;font-size:12px;line-height:1.8}
.audit-brand{display:block;margin-bottom:20px}
.audit-trap{position:absolute!important;left:-10000px!important;top:auto!important;width:1px!important;height:1px!important;overflow:hidden!important}
.audit-footer{text-align:center;margin-top:24px;color:#9692A2;font-size:12px}
@media(max-width:850px){.audit-page .sidebar{position:relative;height:auto;padding:18px}.audit-page .sidebar .eyebrow{margin:18px 0 9px}.audit-page .sidebar nav{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px}.audit-page .logout{margin-top:14px}.audit-page .main-content{padding:20px 15px}}
@media(max-width:680px){.audit-grid{grid-template-columns:1fr}.audit-page .sidebar nav{grid-template-columns:repeat(2,minmax(0,1fr))}.audit-page .topbar h1{font-size:25px}}
</style></head><body class="audit-page">
<?php if ($memberLoggedIn): ?>
<div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MEMBER WORKSPACE</p><nav aria-label="Member navigation"><a href="../control/user-dashboard.php">Overview</a><a href="../control/user-dashboard.php#tools">My Tools</a><a href="../control/my-audits.php">My Audits</a><a href="../control/member-messages.php">Messages</a><a class="active" href="./">Request Audit</a><a href="../control/account.php">My Profile</a></nav><form method="post" action="../control/user-logout.php"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">MEMBER WORKSPACE</p><h1>Request an SEO Audit</h1></div><a href="../control/user-dashboard.php">Back to overview</a></header>
<?php else: ?>
<main class="audit-wrap"><a class="brand audit-brand" href="../">GRABUILD<span>.</span></a>
<?php endif; ?>
<div class="audit-wrap"><header class="audit-head"><p class="eyebrow">FREE WEBSITE REVIEW</p><h1>Request Your Free SEO Audit</h1><p>Choose the review that best fits your website. <?= $memberLoggedIn ? 'Your request will be added to your member workspace.' : 'No account or login required.' ?></p></header>
<?php if($error):?><div class="notice error"><?=audit_h($error)?></div><?php endif;?><?php if($notice):?><div class="notice"><?=audit_h($notice)?></div><?php endif;?>
<div class="audit-grid"><section class="audit-box"><p class="eyebrow">NEW REQUEST</p><h2>Get your audit</h2><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="request"><label for="audit-name">Your name</label><input id="audit-name" name="name" maxlength="100" required autocomplete="name" value="<?= $memberLoggedIn ? audit_h((string)($memberCurrent['name']??'')) : '' ?>"><label for="audit-email">Email address</label><input id="audit-email" type="email" name="email" maxlength="190" required autocomplete="email" value="<?= $memberLoggedIn ? audit_h((string)($memberCurrent['email']??'')) : '' ?>"><label for="audit-phone">Phone number</label><input id="audit-phone" type="tel" name="phone" maxlength="25" required autocomplete="tel"><label for="audit-url">Website URL</label><input id="audit-url" type="url" name="website_url" placeholder="https://example.com" required><label for="audit-type">Audit type</label><select id="audit-type" name="audit_type" required><option value="">Choose an audit</option><option value="technical">Technical SEO Audit</option><option value="on-page">On-Page SEO Audit</option><option value="local">Local SEO Audit</option></select><p class="muted">Your details are used to process this audit and contact you about its report. No marketing opt-in is required.</p><button type="submit">Request Free Audit</button></form></section>
<aside class="audit-box" id="recover"><p class="eyebrow">REPORT ACCESS</p><h2>Already requested?</h2><p class="muted">Search using your registered email address to view all audits, or enter an Audit ID to view one request. Verify access securely by email.</p><div class="audit-note"><strong>Report target:</strong> within 72 hours.<br><strong>Free assistance:</strong> target response within 6 hours, subject to availability.</div>
<section class="audit-file-panel" aria-live="polite" style="margin:0 0 19px;padding:17px;border:1px solid #E8E5ED;border-radius:13px;background:#FAF9FC">
 <p class="eyebrow" style="margin-bottom:7px">YOUR AUDIT FILE</p>
 <?php if($targetAuditRecord): ?>
  <p style="margin:0 0 10px;font-size:13px;color:#77798B">Audit #<?=audit_h((string)($targetAuditRecord['id']??''))?></p>
  <?php if(($targetAuditRecord['status']??'')==='report_ready'&&!empty($targetAuditRecord['report_file'])): ?>
   <?php if($accessEmail!=='' && $accessUntil>=time()): ?>
    <strong style="display:block;color:#187747;margin-bottom:10px">🎉 Congratulations! Your Audit Report Is Ready</strong>
    <a class="history-download" style="display:inline-flex;align-items:center;justify-content:center;width:100%;min-height:46px;box-sizing:border-box;padding:11px 15px;border-radius:9px;background:#FF788D;color:#24151A;font-size:13px;font-weight:800;text-decoration:none" href="download.php?id=<?=rawurlencode((string)$targetAuditRecord['id'])?>">↓ Download Audit File (PDF)</a>
   <?php else: ?>
    <span style="display:inline-block;padding:10px 13px;border-radius:9px;background:#EAF6EF;color:#187747;font-size:12px;font-weight:700">Current Status: Report Ready</span>
    <p class="muted">Your PDF is ready. Verify your email below to access the secure download.</p>
   <?php endif; ?>
  <?php else: ?>
   <span style="display:inline-block;padding:10px 13px;border-radius:9px;background:#EEF2F7;color:#35445A;font-size:12px;font-weight:700">Current Status: <?=audit_h(audit_status_label((string)($targetAuditRecord['status']??'received')))?></span>
   <p class="muted">Your audit file is not ready yet. The current status will appear here until your report is uploaded.</p>
  <?php endif; ?>
 <?php else: ?>
  <p class="muted" style="margin:0">Your audit file or current status will appear here after you submit a request.</p>
 <?php endif; ?>
</section>
<?php if($accessRecords): ?>
<div class="audit-results" style="margin:18px 0;padding:16px;border:1px solid #DCEFE3;background:#F3FBF6;border-radius:13px">
<?php foreach($accessRecords as $result): ?>
<div style="padding:12px 0;border-bottom:1px solid #E3EEE7">
<?php if(($result['status']??'')==='report_ready'&&!empty($result['report_file'])): ?>
<strong style="display:block;color:#187747;margin-bottom:8px">🎉 Congratulations! Your Audit Report Is Ready</strong>
<a class="history-download" style="display:inline-block;padding:11px 15px;border-radius:9px;background:#FF788D;color:#24151A;font-size:12px;font-weight:700;text-decoration:none" href="download.php?id=<?=rawurlencode((string)$result['id'])?>">↓ Download PDF Report</a>
<?php else: ?>
<strong style="display:block;margin-bottom:8px">Audit #<?=audit_h((string)($result['id']??''))?></strong>
<span style="display:inline-block;padding:10px 13px;border-radius:9px;background:#EEF2F7;color:#35445A;font-size:12px;font-weight:700">Current Status: <?=audit_h(audit_status_label((string)($result['status']??'received')))?></span>
<p class="muted">Your report is not ready yet. You can check this section again later.</p>
<?php endif; ?>
</div>
<?php endforeach; ?>
<form method="post" style="margin-top:12px"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="logout_access"><button type="submit" style="margin-top:0">Sign out of audit results</button></form>
</div>
<?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="recover"><label for="recover-lookup">Email address or Audit ID</label><input id="recover-lookup" type="text" name="recover_lookup" required maxlength="190" autocomplete="email" placeholder="you@example.com or 11750"><button type="submit">AUDIT STATUS</button></form></aside></div><p class="audit-footer">© Grabuild · <a href="../">Back to website</a></p></div></main><?php if($memberLoggedIn): ?></div><?php endif; ?><script src="/js/snowfall.js" defer></script>
</body></html>
