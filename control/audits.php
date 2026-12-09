<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

// Serialize admin edits with public audit submissions and report downloads.
$auditDataLockPath = $PRIVATE_DIR . '/audits.lock';
$auditDataLock = @fopen($auditDataLockPath, 'c');
if (!$auditDataLock || !flock($auditDataLock, LOCK_EX)) {
    if ($auditDataLock) fclose($auditDataLock);
    http_response_code(503);
    exit('Audit records are temporarily busy. Please try again.');
}
register_shutdown_function(static function () use ($auditDataLock, $auditDataLockPath): void {
    flock($auditDataLock, LOCK_UN);
    fclose($auditDataLock);
    @chmod($auditDataLockPath, 0600);
});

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
   $uploadError='';$reportUploaded=false;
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
      else{@chmod($dir.'/'.$stored,0600);$audits[$index]['report_file']=$stored;$audits[$index]['report_name']='Grabuild-Audit-'.$id.'.pdf';$reportUploaded=true;}
     }
    }
   }
   if($uploadError)$error=$uploadError;
   elseif(($status==='report_ready'||!empty($reportUploaded))&&empty($audits[$index]['report_file']))$error='Upload the PDF report before setting the status to Report Ready.';
   else{
    // A newly uploaded PDF is the only admin action that triggers a report email.
    // Uploading a report automatically marks the request as ready, regardless of the dropdown value.
    if(!empty($reportUploaded))$status='report_ready';
    $audits[$index]['status']=$status;$audits[$index]['admin_note']=$note;$audits[$index]['updated_at']=gmdate('c');
    $mailDetails=null;
    if(!empty($reportUploaded)&&$status==='report_ready'){
     $token=bin2hex(random_bytes(32));$audits[$index]['access_token_hash']=hash('sha256',$token);
     $link='https://grabuild.com/audit/download.php?id='.rawurlencode($id).'&token='.rawurlencode($token);
     $mailDetails=[
      'to'=>(string)$audits[$index]['email'],'name'=>(string)$audits[$index]['name'],
      'details'=>['Audit ID'=>'#'.$id,'Website'=>(string)$audits[$index]['website_url'],'Audit type'=>(string)$audits[$index]['audit_type'],'Status'=>'Report Ready'],
      'subject'=>'Your SEO Audit Report Is Ready | Grabuild',
      'eyebrow'=>'AUDIT REPORT READY','heading'=>'Your SEO audit report is ready',
      'intro'=>'We’ve completed your website review. Your PDF report is now available using the secure download link below.',
      'button'=>'Download PDF report','url'=>$link,
      'footer'=>'This is a private link to your audit report. Please do not share it publicly.'
     ];
    }
    if(write_json('audits.json',$audits)){
     if($mailDetails!==null){
      require_once __DIR__ . '/includes/email.php';
      $emailSent=grabuild_send_email(
       $mailDetails['to'],$mailDetails['subject'],$mailDetails['name'],
       $mailDetails['eyebrow'],$mailDetails['heading'],$mailDetails['intro'],
       $mailDetails['details'],$mailDetails['button'],$mailDetails['url'],$mailDetails['footer']
      );
      $notice='PDF uploaded and audit marked Report Ready. '.($emailSent?'The report-ready email was sent to the registered address.':'Email delivery could not be confirmed; please check the hosting email configuration.');
     } else $notice='Audit status updated. No email was sent.';
    } else $error='Could not save the audit update. No report email was sent.';
   }
  }
 }
}
usort($audits,fn($a,$b)=>strcmp((string)($b['created_at']??''),(string)($a['created_at']??'')));
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Website Audits | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261206-nav"><style>
.audit-list-panel{padding:0;overflow:hidden}.audit-list-head,.audit-row-summary{display:grid;grid-template-columns:1.25fr 1.5fr 1fr 1fr 1fr;align-items:center;gap:14px}.audit-list-head{padding:11px 18px;background:#F7F8FA;color:#777D8D;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.06em}.audit-row{border-top:1px solid #ECEEF2}.audit-row-summary{list-style:none;cursor:pointer;padding:13px 18px;min-height:58px;font-size:12px;color:#343849}.audit-row-summary::-webkit-details-marker{display:none}.audit-row-summary:hover{background:#FAFBFC}.audit-client,.audit-date{display:flex;flex-direction:column;gap:4px;min-width:0}.audit-client strong{font-size:12px;color:#25283A}.audit-client small{font-size:11px;color:#858A98;overflow-wrap:anywhere}.audit-website,.audit-type{overflow-wrap:anywhere}.audit-date{position:relative;color:#6D7280;white-space:nowrap}.audit-expand-icon{position:absolute;right:0;top:0;font-size:17px;color:#8A8F9D}.audit-row[open] .audit-expand-icon{transform:rotate(45deg)}.audit-row-status{display:inline-block;width:max-content;max-width:100%;padding:5px 8px;border-radius:20px;background:#F0F2F5;color:#555C6D;font-size:10px;font-style:normal;font-weight:700}.audit-row-status.ready{background:#E5F6EA;color:#187A3D}.audit-row-details{padding:20px;background:#FCFCFD;border-top:1px solid #ECEEF2}.audit-detail-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:14px}.audit-detail-heading h2{overflow-wrap:anywhere}.audit-admin-card{margin-bottom:18px}.audit-admin-card .posts-heading{align-items:flex-start;gap:14px}
.audit-ready-mark{display:inline-flex;align-items:center;gap:7px;background:#E5F6EA;color:#187A3D;border:1px solid #B9E6C6;border-radius:999px;padding:7px 12px;font-size:12px;font-weight:800;white-space:nowrap}
.audit-ready-mark .tick{display:inline-grid;place-items:center;width:19px;height:19px;border-radius:50%;background:#239B55;color:#fff;font-size:13px}
.audit-download-stats{display:flex;flex-wrap:wrap;gap:10px;margin:13px 0;padding:12px 14px;background:#F7F8FA;border:1px solid #ECEEF2;border-radius:10px;font-size:12px;color:#515466}
.audit-download-stats strong{color:#25283A}.audit-admin-card form{display:grid;grid-template-columns:1fr;gap:7px}.audit-admin-card form label{margin-top:7px}
@media(max-width:760px){.audit-list-head{display:none}.audit-row-summary{grid-template-columns:1fr auto;gap:6px 12px;padding:13px}.audit-client{grid-column:1}.audit-website{grid-column:1;grid-row:2;font-size:11px;color:#777D8D}.audit-type{grid-column:1;grid-row:3;font-size:11px}.audit-row-summary>span:nth-child(4){grid-column:2;grid-row:1}.audit-date{grid-column:2;grid-row:2/4;text-align:right;padding-right:20px;font-size:10px}.audit-expand-icon{right:0}.audit-row-details{padding:14px}.audit-detail-heading{flex-direction:column}}</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">ADMIN PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a class="active" href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="research.php">Website Research</a>
  </nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><button class="logout" type="submit">Log out</button></form></aside><main class="main-content"><header class="topbar"><div><p class="eyebrow">FREE AUDIT MANAGEMENT</p><h1>Website Audits</h1></div><span class="admin-pill"><?=count($audits)?> requests</span></header>
<?php if($notice):?><div class="notice"><?=h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=h($error)?></div><?php endif;?>
<?php if(!$audits):?><section class="posts-panel"><p class="muted">No audit requests received yet.</p></section><?php else:?>
<section class="posts-panel audit-list-panel">
 <div class="audit-list-head"><span>Audit request</span><span>Website</span><span>Type</span><span>Status</span><span>Submitted</span></div>
 <?php foreach($audits as $a): ?>
 <details class="audit-row">
  <summary class="audit-row-summary">
   <span class="audit-client"><strong>#<?=h((string)$a['id'])?> · <?=h((string)$a['name'])?></strong><small><?=h((string)$a['email'])?></small></span>
   <span class="audit-website"><?=h((string)$a['website_url'])?></span>
   <span class="audit-type"><?=h((string)$a['audit_type'])?></span>
   <span><?php if(($a['status']??'')==='report_ready'&&!empty($a['report_file'])): ?><em class="audit-row-status ready">Report Ready</em><?php else: ?><em class="audit-row-status"><?=h(str_replace('_',' ',ucfirst((string)($a['status']??'received'))))?></em><?php endif;?></span>
   <span class="audit-date"><?=h(substr((string)($a['created_at']??''),0,16))?><b class="audit-expand-icon">+</b></span>
  </summary>
  <div class="audit-row-details">
   <div class="audit-detail-heading"><div><p class="eyebrow">AUDIT ID #<?=h((string)$a['id'])?></p><h2><?=h((string)$a['website_url'])?></h2><p class="muted"><?=h((string)$a['name'])?> · <?=h((string)$a['email'])?> · <?=h((string)$a['phone'])?></p></div><?php if(($a['status']??'')==='report_ready'&&!empty($a['report_file'])): ?><span class="audit-ready-mark"><span class="tick">✓</span> Report ready</span><?php endif;?></div>
   <p class="muted">Type: <?=h((string)$a['audit_type'])?> · Submitted: <?=h(substr((string)($a['created_at']??''),0,16))?></p>
   <?php if(!empty($a['report_file'])):?><p class="muted">PDF report uploaded: <?=h((string)($a['report_name']??'Audit PDF'))?></p><?php endif;?>
   <div class="audit-download-stats"><span>Downloads: <strong><?= (int)($a['download_count']??0) ?></strong></span><span>Last downloaded: <strong><?= !empty($a['last_downloaded_at'])?h(date('d M Y, H:i',strtotime((string)$a['last_downloaded_at']))):'Not downloaded yet' ?></strong></span></div>
   <form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="audit_id" value="<?=h((string)$a['id'])?>"><label>Status</label><select name="status"><option value="received" <?=$a['status']==='received'?'selected':''?>>Received</option><option value="in_review" <?=$a['status']==='in_review'?'selected':''?>>In Review</option><option value="report_ready" <?=$a['status']==='report_ready'?'selected':''?>>Report Ready</option></select><label>Upload A4 PDF report (max 15 MB)</label><input type="file" name="report" accept="application/pdf,.pdf"><label>Admin note (internal)</label><textarea name="admin_note" rows="2" maxlength="3000"><?=h((string)($a['admin_note']??''))?></textarea><button type="submit">Save Audit / Send Report Link</button></form>
  </div>
 </details>
 <?php endforeach;?>
</section><?php endif;?><footer>Grabuild Admin · Audit requests</footer></main></div><script src="assets/sidebar.js?v=20261209-icons" defer></script></body></html>
