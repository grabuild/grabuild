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
     $mailDetails=[
      'to'=>(string)$audits[$index]['email'],
      'subject'=>'Your Grabuild SEO Audit Report is Ready',
      'body'=>"Hello ".(string)$audits[$index]['name'].",\n\nYour website audit report is ready.\nAudit ID: ".$id."\nDownload your PDF report using this secure link:\n".$link."\n\nGrabuild"
     ];
    }
    if(write_json('audits.json',$audits)){
     if($mailDetails!==null){
      $headers="From: Grabuild Audits <audits@grabuild.com>\r\nReply-To: support@grabuild.com\r\nContent-Type: text/plain; charset=UTF-8";
      $emailSent=@mail($mailDetails['to'],$mailDetails['subject'],$mailDetails['body'],$headers);
      $notice='Report saved. '.($emailSent?'A download link email was sent.':'Email delivery could not be confirmed; the customer can recover the access link from the audit page.');
     } else $notice='Audit record updated.';
    } else $error='Could not save the audit update. No report email was sent.';
   }
  }
 }
}
usort($audits,fn($a,$b)=>strcmp((string)($b['created_at']??''),(string)($a['created_at']??'')));
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Website Audits | Grabuild</title><link rel="stylesheet" href="assets/style.css"></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">ADMIN PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a class="active" href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="dashboard.php#settings">Settings</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><button class="logout" type="submit">Log out</button></form></aside><main class="main-content"><header class="topbar"><div><p class="eyebrow">FREE AUDIT MANAGEMENT</p><h1>Website Audits</h1></div><span class="admin-pill"><?=count($audits)?> requests</span></header>
<?php if($notice):?><div class="notice"><?=h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=h($error)?></div><?php endif;?>
<?php if(!$audits):?><section class="posts-panel"><p class="muted">No audit requests received yet.</p></section><?php else:foreach($audits as $a):?><section class="posts-panel audit-admin-card"><div class="posts-heading"><div><p class="eyebrow">AUDIT ID #<?=h((string)$a['id'])?></p><h2><?=h((string)$a['website_url'])?></h2><p class="muted"><?=h((string)$a['name'])?> · <?=h((string)$a['email'])?> · <?=h((string)$a['phone'])?></p></div><span class="status"><?=h(str_replace('_',' ',ucfirst((string)$a['status'])))?></span></div><p class="muted">Type: <?=h((string)$a['audit_type'])?> · Submitted: <?=h(substr((string)$a['created_at'],0,16))?></p><?php if(!empty($a['report_file'])):?><p class="muted">PDF report uploaded.</p><?php endif;?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="audit_id" value="<?=h((string)$a['id'])?>"><label>Status</label><select name="status"><option value="received" <?=$a['status']==='received'?'selected':''?>>Received</option><option value="in_review" <?=$a['status']==='in_review'?'selected':''?>>In Review</option><option value="report_ready" <?=$a['status']==='report_ready'?'selected':''?>>Report Ready</option></select><label>Upload A4 PDF report (max 15 MB)</label><input type="file" name="report" accept="application/pdf,.pdf"><label>Admin note (internal)</label><textarea name="admin_note" rows="2" maxlength="3000"><?=h((string)($a['admin_note']??''))?></textarea><button type="submit">Save Audit / Send Report Link</button></form></section><?php endforeach;endif;?><footer>Grabuild Admin · Audit requests</footer></main></div></body></html>
