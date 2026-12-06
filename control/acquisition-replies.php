<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('acquisition_leads.json', []);
$selectedLeadId = trim((string)($_GET['lead_id'] ?? ''));
$replies = read_json('acquisition_replies.json', []);
$error = '';
$notice = '';
function acquisition_reply_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        $leadId = trim((string)($_POST['lead_id'] ?? ''));
        $replyDate = trim((string)($_POST['reply_date'] ?? ''));
        $replyType = trim((string)($_POST['reply_type'] ?? ''));
        $replyText = trim((string)($_POST['reply_text'] ?? ''));
        $interest = trim((string)($_POST['interest'] ?? ''));
        $nextAction = trim((string)($_POST['next_action'] ?? ''));
        $nextDate = trim((string)($_POST['next_date'] ?? ''));
        $leadExists = false;
        foreach ($leads as $lead) {
            if (($lead['id'] ?? '') === $leadId) { $leadExists = true; break; }
        }
        if (!$leadExists) $error = 'Select a valid lead first.';
        elseif (!in_array($replyType, ['positive','question','not_interested','no_reply','other'], true)) $error = 'Choose a valid reply type.';
        elseif (!in_array($interest, ['new','interested','not_interested','client'], true)) $error = 'Choose a valid interest status.';
        elseif ($replyText === '' || strlen($replyText) > 5000) $error = 'Enter a reply summary (up to 5,000 characters).';
        elseif ($nextDate !== '' && !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $nextDate)) $error = 'Enter a valid next-action date.';
        else {
            $replies[] = [
                'id' => 'RP-' . gmdate('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                'lead_id' => $leadId,
                'reply_date' => $replyDate !== '' ? $replyDate : gmdate('Y-m-d'),
                'reply_type' => $replyType,
                'reply_text' => $replyText,
                'interest' => $interest,
                'next_action' => $nextAction,
                'next_date' => $nextDate,
                'created_at' => gmdate('c')
            ];
            $leadStatus = $interest === 'client' ? 'converted' : ($interest === 'interested' ? 'interested' : ($interest === 'not_interested' ? 'not_interested' : 'new'));
            foreach ($leads as &$leadRecord) {
                if (($leadRecord['id'] ?? '') === $leadId) {
                    $leadRecord['status'] = $leadStatus;
                    $leadRecord['updated_at'] = gmdate('c');
                    break;
                }
            }
            unset($leadRecord);
            if (write_json('acquisition_leads.json', $leads) && write_json('acquisition_replies.json', $replies)) {
                header('Location: acquisition-replies.php?saved=1'); exit;
            }
            array_pop($replies);
            $error = 'Could not save the reply and lead status. Check private storage permissions.';
        }
    }
}
if (isset($_GET['saved'])) $notice = 'Reply and next action saved.';
$leadNames = [];
foreach ($leads as $lead) $leadNames[(string)($lead['id'] ?? '')] = (string)($lead['business_name'] ?? 'Unnamed business');
$rows = array_reverse($replies);
$csrf = csrf_token();
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Replies & Interest | Grabuild Control</title><link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.reply-layout{display:grid;grid-template-columns:minmax(280px,.8fr) minmax(0,1.5fr);gap:17px;margin-top:22px;align-items:start}
.reply-form,.reply-list{background:#fff;border:1px solid #E6EAF0;border-radius:15px;padding:21px;box-shadow:0 8px 28px rgba(31,45,61,.05);min-width:0}
.reply-form .eyebrow,.reply-list .eyebrow{margin:0 0 7px}.reply-form h2,.reply-list h2{font-size:21px}
.reply-form label{margin-top:13px}.reply-form input,.reply-form textarea,.reply-form select{font-size:13px;padding:11px 12px}
.reply-form button{margin-top:16px}.reply-table-wrap{overflow:auto;border:1px solid #E6EAF0;border-radius:11px;margin-top:16px}
.reply-table{border-collapse:collapse;width:100%;min-width:650px;font-size:12px}
.reply-table th,.reply-table td{padding:11px 12px;border-bottom:1px solid #ECEEF2;text-align:left;vertical-align:top}
.reply-table th{background:#F8FAFC;color:#64748B;font-size:10px;text-transform:uppercase;letter-spacing:.05em}
.reply-table td small{display:block;color:#64748B;margin-top:4px;white-space:pre-wrap;max-width:380px}
.reply-status{display:inline-block;padding:4px 8px;border-radius:20px;background:#FFF0F2;color:#A33E55;font-size:10px;font-weight:700}
.reply-empty{text-align:center;padding:28px;color:#64748B}
@media(max-width:1000px){.reply-layout{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= acquisition_reply_h($csrf) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Replies & Interest</h1><p class="muted topbar-subtitle">Record responses, qualify prospects and plan the next action.</p></div><span class="admin-pill"><?= count($replies) ?> records</span></header>
<?php if($notice):?><div class="notice"><?=acquisition_reply_h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=acquisition_reply_h($error)?></div><?php endif;?>
<div class="reply-layout"><section class="reply-form"><p class="eyebrow">LOG A RESPONSE</p><h2>Add reply / update interest</h2>
<?php if(!$leads):?><p class="muted">Add a prospect in the Lead Database before recording a reply.</p><a class="text-link" href="acquisition-leads.php">Open Lead Database</a><?php else:?>
<form method="post"><input type="hidden" name="csrf" value="<?=acquisition_reply_h($csrf)?>">
<label>Business lead *</label><select name="lead_id" required><option value="">Select a business</option><?php foreach($leads as $lead):?><option value="<?=acquisition_reply_h($lead['id']??'')?>" <?=($selectedLeadId===($lead['id']??''))?'selected':''?>><?=acquisition_reply_h($lead['business_name']??'Unnamed')?> — <?=acquisition_reply_h($lead['niche']??'')?></option><?php endforeach;?></select>
<label>Reply date</label><input type="date" name="reply_date" value="<?=gmdate('Y-m-d')?>">
<label>Response type *</label><select name="reply_type" required><option value="positive">Positive / wants details</option><option value="question">Asked a question</option><option value="not_interested">Not interested</option><option value="no_reply">No reply yet</option><option value="other">Other</option></select>
<label>Interest status *</label><select name="interest" required><option value="new">New / not qualified</option><option value="interested">Interested</option><option value="not_interested">Not interested</option><option value="client">Converted to client</option></select>
<label>Reply summary / message *</label><textarea name="reply_text" rows="5" maxlength="5000" required placeholder="Paste or summarise the response..."></textarea>
<label>Next action</label><input name="next_action" maxlength="500" placeholder="e.g. Send audit details">
<label>Next action date</label><input type="date" name="next_date">
<button type="submit">Save response</button></form><?php endif;?></section>
<section class="reply-list"><p class="eyebrow">RESPONSE HISTORY</p><h2>Saved replies & next actions</h2><div class="reply-table-wrap"><table class="reply-table"><thead><tr><th>Business / Date</th><th>Response</th><th>Interest</th><th>Next action</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="4" class="reply-empty">No replies recorded yet.</td></tr><?php else:foreach($rows as $r):?><tr><td><strong><?=acquisition_reply_h($leadNames[$r['lead_id']??'']??'Lead no longer available')?></strong><small><?=acquisition_reply_h($r['reply_date']??'')?></small></td><td><span class="reply-status"><?=acquisition_reply_h(str_replace('_',' ',$r['reply_type']??'other'))?></span><small><?=acquisition_reply_h($r['reply_text']??'')?></small></td><td><?=acquisition_reply_h(str_replace('_',' ',$r['interest']??'new'))?></td><td><?=acquisition_reply_h($r['next_action']??'—')?><small><?=acquisition_reply_h($r['next_date']??'No date set')?></small></td></tr><?php endforeach;endif;?>
</tbody></table></div></section></div><footer>Grabuild Control Panel · Replies & Interest</footer></main></div><script src="assets/sidebar.js?v=20261206-nav" defer></script></body></html>