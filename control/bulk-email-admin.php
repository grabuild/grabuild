<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/bulk-email.php';
require_admin();
$notice=''; $error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 if (!csrf_valid()) $error='Session expired. Refresh and try again.';
 else {
  $action=(string)($_POST['action']??'');
  if ($action==='credit') {
   $uid=trim((string)($_POST['user_id']??'')); $amount=filter_var($_POST['amount']??null,FILTER_VALIDATE_INT);
   $result=bulk_email_lock(function (&$s) use ($uid,$amount) {
    if ($uid==='' || $amount===false || $amount < -100000 || $amount > 100000) return false;
    $s['balances'][$uid]=max(0,bulk_email_user_balance($s,$uid)+(int)$amount); return true;
   });
   if ($result===true) $notice='User email credits updated.'; else $error='Could not update credits.';
  } elseif ($action==='edit') {
   $id=(string)($_POST['campaign_id']??''); $subject=trim((string)($_POST['subject']??'')); $body=trim((string)($_POST['body']??''));
   $result=bulk_email_lock(function (&$s) use ($id,$subject,$body) {
    if ($id==='' || $subject==='' || strlen($subject)>180 || $body==='') return false;
    foreach ($s['campaigns'] as &$c) if (($c['id']??'')===$id) { $c['subject']=$subject; $c['body']=$body; $c['admin_edited_at']=gmdate('c'); return true; }
    unset($c); return false;
   });
   if ($result===true) $notice='Campaign details updated. This does not resend messages.'; else $error='Could not update campaign.';
  } elseif ($action==='delete') {
   $id=(string)($_POST['campaign_id']??'');
   $result=bulk_email_lock(function (&$s) use ($id) { $before=count($s['campaigns']); $s['campaigns']=array_values(array_filter($s['campaigns'],static fn($c)=>(string)($c['id']??'')!==$id)); return count($s['campaigns'])<$before; });
   if ($result===true) $notice='Campaign report deleted.'; else $error='Campaign not found.';
  }
 }
}
$state=bulk_email_state(); $users=read_json('users.json',[]); $editId=(string)($_GET['edit']??''); $editing=null;
foreach ($state['campaigns'] as $c) if (($c['id']??'')===$editId) $editing=$c;
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title>Bulk Email Control | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261203"><style>.ba{background:#fff;border:1px solid #e9e7ee;border-radius:15px;padding:20px;margin:18px 0}.ba table{width:100%;border-collapse:collapse;font-size:13px}.ba th,.ba td{text-align:left;padding:10px;border-bottom:1px solid #eee}.ba input,.ba textarea{padding:10px;border:1px solid #ddd;border-radius:8px;max-width:100%}.ba textarea{width:100%;min-height:110px}.ba .row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.ba .muted{font-size:12px;color:#777}.ba form{margin:0}.ba button{padding:8px 12px;border:0;border-radius:8px;cursor:pointer}.ba .danger{background:#ffeded;color:#9b3434}.ba .edit{background:#eeeafa;color:#5c4b98}.ba-over{overflow:auto}</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="bulk-email-admin.php">Bulk Email Control</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside><main class="main-content"><header class="topbar"><div><p class="eyebrow">CAMPAIGN MANAGEMENT</p><h1>Bulk Email Control</h1></div></header>
<?php if($notice): ?><p style="background:#e8f6ed;padding:12px;border-radius:9px"><?=h($notice)?></p><?php endif;?><?php if($error): ?><p style="background:#fff0ef;padding:12px;border-radius:9px"><?=h($error)?></p><?php endif;?>
<section class="ba"><h2>User email credits</h2><p class="muted">New accounts start with 5 credits. Add or deduct credits here. Payment processing is not connected.</p><div class="ba-over"><table><thead><tr><th>User</th><th>Email</th><th>Credits</th><th>Adjust credits (+/-)</th></tr></thead><tbody><?php foreach($users as $u): $uid=(string)($u['id']??''); ?><tr><td><?=h((string)($u['name']??$uid))?></td><td><?=h((string)($u['email']??''))?></td><td><?=bulk_email_user_balance($state,$uid)?></td><td><form class="row" method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="credit"><input type="hidden" name="user_id" value="<?=h($uid)?>"><input type="number" name="amount" value="5" min="-100000" max="100000" style="width:90px"><button type="submit">Update</button></form></td></tr><?php endforeach;?></tbody></table></div></section>
<?php if($editing): ?><section class="ba"><h2>Edit campaign</h2><p class="muted">Editing changes the saved report/content only; it never resends the campaign.</p><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="edit"><input type="hidden" name="campaign_id" value="<?=h((string)$editing['id'])?>"><label>Subject</label><input name="subject" maxlength="180" required value="<?=h((string)$editing['subject'])?>" style="width:100%"><label>Message</label><textarea name="body" required><?=h((string)$editing['body'])?></textarea><button type="submit">Save changes</button></form></section><?php endif;?>
<section class="ba"><h2>All campaigns and reports</h2><div class="ba-over"><table><thead><tr><th>Date</th><th>User</th><th>Subject</th><th>Recipients</th><th>Accepted</th><th>Failed</th><th>Actions</th></tr></thead><tbody><?php foreach(array_reverse($state['campaigns']) as $c): $rs=$c['recipients']??[]; ?><tr><td><?=h(substr((string)($c['created_at']??''),0,16))?></td><td><?=h((string)($c['user_name']??$c['user_email']??''))?><br><span class="muted"><?=h((string)($c['user_email']??''))?></span></td><td><?=h((string)($c['subject']??''))?><details style="margin-top:6px"><summary>Recipient report</summary><div style="max-height:180px;overflow:auto"><?php foreach($rs as $rr): ?><div class="muted"><?=h((string)($rr['email']??''))?> — <?=h((string)($rr['status']??'queued'))?></div><?php endforeach;?></div></details></td><td><?=count($rs)?></td><td><?= (int)($c['sent_count']??0)?></td><td><?= (int)($c['failed_count']??0)?></td><td><div class="row"><a class="edit" style="padding:8px;border-radius:8px;text-decoration:none" href="?edit=<?=rawurlencode((string)$c['id'])?>">Edit</a><form method="post" onsubmit="return confirm('Delete this campaign report?')"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="campaign_id" value="<?=h((string)$c['id'])?>"><button class="danger" type="submit">Delete</button></form></div></td></tr><?php endforeach;?><?php if(!$state['campaigns']):?><tr><td colspan="7">No campaigns yet.</td></tr><?php endif;?></tbody></table></div></section>
<section class="ba"><h2>Unsubscribed addresses</h2><p class="muted">These addresses are blocked from future campaigns sent through this tool.</p><div class="ba-over"><table><thead><tr><th>Email</th><th>Unsubscribed at (UTC)</th></tr></thead><tbody><?php foreach($state['suppressions'] as $email=>$at):?><tr><td><?=h((string)$email)?></td><td><?=h((string)$at)?></td></tr><?php endforeach;?><?php if(!$state['suppressions']):?><tr><td colspan="2">No unsubscribes yet.</td></tr><?php endif;?></tbody></table></div></section>
</main></div></body></html>
