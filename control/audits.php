<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$audits=read_json('audits.json',[]);
$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!csrf_valid())$error='Your session expired. Reload and try again.';
 else{
  $id=(string)($_POST['audit_id']??'');$status=(string)($_POST['status']??'received');$note=trim((string)($_POST['admin_note']??''));$allowed=['received','in_review','report_ready'];
  $index=null;foreach($audits as $i=>$a)if(($a['id']??'')===$id){$index=$i;break;}
  if($index===null)$error='Audit request not found.';
  elseif(!in_array($status,$allowed,true))$error='Invalid audit status.';
  elseif(strlen($note)>3000)$error='Admin note must be 3,000 characters or fewer.';
  else{
   $uploadError='';
   if(isset($_FILES['report'])&&($_FILES['report']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
    $f=$_FILES['report'];
    if(($f['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK)$uploadError='Report upload failed.';
    elseif(($f['size']??0)>15*1024*1024)$uploadError='PDF report must be 15 MB or smaller.';
    else{
     $mime=function_exists('finfo_open')?(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']):'application/pdf';
     $head=(string)file_get_contents($f['tmp_name'],false,null,0,5);
     if($mime!=='application/pdf'||$head!=='%PDF-')$uploadError='Only a valid PDF report is accepted.';
     else{
      $dir=$PRIVATE_DIR.'/audit-reports';if(!is_dir($dir))@mkdir($dir,0700,true);
      $stored=bin2hex(random_bytes(20)).'.pdf';
      if(!is_dir($dir)||!move_uploaded_file($f['tmp_name'],$dir.'/'.$stored))$uploadError='Could not save the report outside the public folder.';
      else{@chmod($dir.'/'.$stored,0600);$audits[$index]['report_file']=$stored;$audits[$index]['report_name']='Grabuild-Audit-'.$id.'.pdf';}
     }
    }
   }
   if($uploadError)$error=$uploadError;
   elseif($status==='report_ready'&&empty($audits[$index]['report_file']))$error='Upload the PDF report before setting the status to Report Ready.';
   else{
    $audits[$index]['status']=$status;$audits[$index]['admin_note']=$note;$audits[$index]['updated_at']=gmdate('c');
    $mailDetails=null;
    if($status==='report_ready'){
     $token=bin2hex(random_bytes(32));$audits[$index]['access_token_hash']=hash('sha256',$token);
     $link='https://grabuild.com/audit/download.php?id='.rawurlencode($id).'&token='.rawurlencode($token);
     $customerName=(string)$audits[$index]['name'];
     $safeName=htmlspecialchars($customerName,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
     $safeId=htmlspecialchars($id,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
     $safeLink=htmlspecialchars($link,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
     $plainBody="Hello ".$customerName.",\n\nGood news — your Grabuild SEO audit report is ready.\nAudit ID: ".$id."\nDownload your PDF report using this secure link:\n".$link."\n\nIf the button does not work, copy and paste the link into your browser.\n\nGrabuild | Practical SEO for Small Businesses";
     $htmlBody='<!doctype html><html><body style="margin:0;padding:0;background:#F5F5F7;font-family:Arial,Helvetica,sans-serif;color:#29283A;">'
      .'<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#F5F5F7;padding:32px 12px;"><tr><td align="center">'
      .'<table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#FFFFFF;border:1px solid #EAE8ED;border-radius:16px;overflow:hidden;">'
      .'<tr><td style="background:#29283A;padding:25px 30px;"><div style="font-size:25px;font-weight:800;letter-spacing:1px;color:#FFFFFF;">GRABUILD<span style="color:#FF788D;">.</span></div><div style="font-size:11px;letter-spacing:2px;color:#D9D5E2;margin-top:7px;">WEBSITE SEO REVIEW</div></td></tr>'
      .'<tr><td style="padding:32px 30px 14px;"><div style="display:inline-block;background:#E7F6EC;color:#187A3D;border:1px solid #BDE6C9;border-radius:30px;padding:7px 12px;font-size:12px;font-weight:bold;">&#10003;&nbsp; REPORT READY</div>'
      .'<h1 style="font-size:26px;line-height:1.25;margin:20px 0 12px;color:#29283A;">Your SEO audit is ready!</h1>'
      .'<p style="font-size:15px;line-height:1.7;margin:0 0 12px;color:#555466;">Hello '.$safeName.',</p>'
      .'<p style="font-size:15px;line-height:1.7;margin:0;color:#555466;">We have completed your website review. Your PDF report is now available to download from Grabuild.</p></td></tr>'
      .'<tr><td style="padding:18px 30px;"><table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#FFF3F5;border:1px solid #F8DCE2;border-radius:12px;"><tr><td style="padding:16px 18px;"><div style="font-size:11px;letter-spacing:1px;color:#98616D;font-weight:bold;">YOUR AUDIT REFERENCE</div><div style="font-size:21px;font-weight:bold;color:#29283A;margin-top:6px;">#'.$safeId.'</div></td></tr></table></td></tr>'
      .'<tr><td align="center" style="padding:12px 30px 22px;"><a href="'.$safeLink.'" style="display:inline-block;background:#FF788D;color:#29283A;text-decoration:none;font-weight:bold;font-size:15px;padding:15px 27px;border-radius:10px;">Download Your PDF Report</a></td></tr>'
      .'<tr><td style="padding:0 30px 28px;"><p style="font-size:12px;line-height:1.7;color:#777584;margin:0;">If the button does not work, copy this secure link into your browser:<br><a href="'.$safeLink.'" style="color:#C65370;word-break:break-all;">'.$safeLink.'</a></p></td></tr>'
      .'<tr><td style="background:#F8F7F9;border-top:1px solid #ECEAF0;padding:20px 30px;"><div style="font-size:13px;font-weight:bold;color:#29283A;">GRABUILD<span style="color:#FF788D;">.</span></div><div style="font-size:11px;line-height:1.6;color:#858391;margin-top:5px;">Practical SEO for Small Businesses<br><a href="https://grabuild.com/" style="color:#C65370;text-decoration:none;">grabuild.com</a> &nbsp;|&nbsp; <a href="mailto:support@grabuild.com" style="color:#C65370;text-decoration:none;">Contact support</a></div></td></tr>'
      .'</table><div style="font-size:10px;color:#9997A2;padding:15px 5px;">This email contains a private link to your audit report. Please do not share it publicly.</div></td></tr></table></body></html>';
     $mailDetails=[
      'to'=>(string)$audits[$index]['email'],
      'subject'=>'Your Grabuild SEO Audit Report is Ready',
      'plain'=>$plainBody,
      'html'=>$htmlBody
     ];
    }
    if(write_json('audits.json',$audits)){
     if($mailDetails!==null){
      $boundary='grabuild_alt_'.bin2hex(random_bytes(12));
      $headers="From: Grabuild Audits <audits@grabuild.com>\r\nReply-To: support@grabuild.com\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"".$boundary."\"";
      $message="--".$boundary."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".$mailDetails['plain']."\r\n\r\n--".$boundary."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".$mailDetails['html']."\r\n\r\n--".$boundary."--";
      $emailSent=@mail($mailDetails['to'],$mailDetails['subject'],$message,$headers);
      $notice='Report saved. '.($emailSent?'A download link email was sent.':'Email delivery could not be confirmed; the customer can recover the access link from the audit page.');
     } else $notice='Audit record updated.';
    } else $error='Could not save the audit update. No report email was sent.';
   }
  }
 }
}
usort($audits,fn($a,$b)=>strcmp((string)($b['created_at']??''),(string)($a['created_at']??'')));
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Website Audits | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261201"><style>
.audit-admin-card{margin-bottom:18px}.audit-admin-card .posts-heading{align-items:flex-start;gap:14px}
.audit-ready-mark{display:inline-flex;align-items:center;gap:7px;background:#E5F6EA;color:#187A3D;border:1px solid #B9E6C6;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:800;white-space:nowrap}
.audit-ready-mark .tick{display:inline-grid;place-items:center;width:19px;height:19px;border-radius:50%;background:#239B55;color:#fff;font-size:13px}
.audit-download-stats{display:flex;flex-wrap:wrap;gap:10px;margin:13px 0;padding:12px 14px;background:#F7F8FA;border:1px solid #ECEEF2;border-radius:10px;font-size:12px;color:#515466}
.audit-download-stats strong{color:#25283A}.audit-admin-card form{display:grid;grid-template-columns:1fr;gap:7px}.audit-admin-card form label{margin-top:7px}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">ADMIN PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a class="active" href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><button class="logout" type="submit">Log out</button></form></aside><main class="main-content"><header class="topbar"><div><p class="eyebrow">FREE AUDIT MANAGEMENT</p><h1>Website Audits</h1></div><span class="admin-pill"><?=count($audits)?> requests</span></header>
<?php if($notice):?><div class="notice"><?=h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=h($error)?></div><?php endif;?>
<?php if(!$audits):?><section class="posts-panel"><p class="muted">No audit requests received yet.</p></section><?php else:foreach($audits as $a):?><section class="posts-panel audit-admin-card"><div class="posts-heading"><div><p class="eyebrow">AUDIT ID #<?=h((string)$a['id'])?></p><h2><?=h((string)$a['website_url'])?></h2><p class="muted"><?=h((string)$a['name'])?> · <?=h((string)$a['email'])?> · <?=h((string)$a['phone'])?></p></div><?php if(($a['status']??'')==='report_ready'&&!empty($a['report_file'])): ?><span class="audit-ready-mark"><span class="tick">✓</span> Report ready</span><?php else: ?><span class="status"><?=h(str_replace('_',' ',ucfirst((string)$a['status'])))?></span><?php endif; ?></div><p class="muted">Type: <?=h((string)$a['audit_type'])?> · Submitted: <?=h(substr((string)$a['created_at'],0,16))?></p><?php if(!empty($a['report_file'])):?><p class="muted">PDF report uploaded: <?=h((string)($a['report_name']??'Audit PDF'))?></p><?php endif;?>
<div class="audit-download-stats"><span>Downloads: <strong><?= (int)($a['download_count']??0) ?></strong></span><span>Last downloaded: <strong><?= !empty($a['last_downloaded_at'])?h(date('d M Y, H:i',strtotime((string)$a['last_downloaded_at']))):'Not downloaded yet' ?></strong></span></div>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="audit_id" value="<?=h((string)$a['id'])?>"><label>Status</label><select name="status"><option value="received" <?=$a['status']==='received'?'selected':''?>>Received</option><option value="in_review" <?=$a['status']==='in_review'?'selected':''?>>In Review</option><option value="report_ready" <?=$a['status']==='report_ready'?'selected':''?>>Report Ready</option></select><label>Upload A4 PDF report (max 15 MB)</label><input type="file" name="report" accept="application/pdf,.pdf"><label>Admin note (internal)</label><textarea name="admin_note" rows="2" maxlength="3000"><?=h((string)($a['admin_note']??''))?></textarea><button type="submit">Save Audit / Send Report Link</button></form></section><?php endforeach;endif;?><footer>Grabuild Admin · Audit requests</footer></main></div></body></html>
