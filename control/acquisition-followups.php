<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('acquisition_leads.json', []);
$selectedLeadId = trim((string)($_GET['lead_id'] ?? ''));
$items = read_json('acquisition_followups.json', []);
$replies = read_json('acquisition_replies.json', []);
$error = '';
$notice = '';
function acquisition_followup_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        $id = trim((string)($_POST['id'] ?? ''));
        if ($action === 'add') {
            $leadId = trim((string)($_POST['lead_id'] ?? ''));
            $stage = (string)($_POST['stage'] ?? '3');
            $due = trim((string)($_POST['due_date'] ?? ''));
            $note = trim((string)($_POST['note'] ?? ''));
            $exists = false;
            foreach ($leads as $lead) if (($lead['id'] ?? '') === $leadId) { $exists = true; break; }
            if (!$exists) $error = 'Select a valid lead.';
            elseif (!in_array($stage, ['3','6','10','custom'], true)) $error = 'Choose a valid follow-up stage.';
            elseif ($due === '' || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $due)) $error = 'Choose a valid due date.';
            elseif (strlen($note) > 1500) $error = 'Note is too long.';
            else {
                $items[] = [
                    'id' => 'FU-' . gmdate('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                    'lead_id' => $leadId, 'stage' => $stage, 'due_date' => $due,
                    'note' => $note, 'status' => 'pending',
                    'created_at' => gmdate('c'), 'completed_at' => null
                ];
                if (write_json('acquisition_followups.json', $items)) {
                    header('Location: acquisition-followups.php?saved=1'); exit;
                }
                array_pop($items);
                $error = 'Could not save the reminder.';
            }
        } elseif ($action === 'complete' || $action === 'reopen') {
            $found = false;
            foreach ($items as &$item) {
                if (($item['id'] ?? '') === $id) {
                    $item['status'] = $action === 'complete' ? 'done' : 'pending';
                    $item['completed_at'] = $action === 'complete' ? gmdate('c') : null;
                    $found = true; break;
                }
            }
            unset($item);
            if (!$found) $error = 'Reminder not found.';
            elseif (write_json('acquisition_followups.json', $items)) {
                header('Location: acquisition-followups.php?updated=1'); exit;
            } else $error = 'Could not update this reminder.';
        } elseif ($action === 'delete') {
            $before = count($items);
            $items = array_values(array_filter($items, static fn($item) => ($item['id'] ?? '') !== $id));
            if (count($items) === $before) $error = 'Reminder not found.';
            elseif (write_json('acquisition_followups.json', $items)) {
                header('Location: acquisition-followups.php?deleted=1'); exit;
            } else $error = 'Could not delete this reminder.';
        } else $error = 'Unknown action.';
    }
}
if (isset($_GET['saved'])) $notice = 'Follow-up reminder added.';
elseif (isset($_GET['updated'])) $notice = 'Reminder status updated.';
elseif (isset($_GET['deleted'])) $notice = 'Reminder deleted.';
$names = [];
foreach ($leads as $lead) $names[(string)($lead['id'] ?? '')] = (string)($lead['business_name'] ?? 'Unnamed business');
$today = gmdate('Y-m-d');
$pending = array_values(array_filter($items, static fn($x) => ($x['status'] ?? 'pending') === 'pending'));
$done = array_values(array_filter($items, static fn($x) => ($x['status'] ?? '') === 'done'));
usort($pending, static fn($a,$b) => strcmp((string)($a['due_date']??''),(string)($b['due_date']??'')));
usort($done, static fn($a,$b) => strcmp((string)($b['completed_at']??''),(string)($a['completed_at']??'')));
$overdue = count(array_filter($pending, static fn($x) => (string)($x['due_date']??'') < $today));
$csrf = csrf_token();
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Follow-up Manager | Grabuild Control</title><link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.fu-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:22px 0}.fu-stat,.fu-form,.fu-list{background:#fff;border:1px solid #E6EAF0;border-radius:15px;padding:19px;box-shadow:0 8px 28px rgba(31,45,61,.05)}.fu-stat span{display:block;color:#64748B;font-size:12px}.fu-stat strong{display:block;font:700 27px 'Bricolage Grotesque',sans-serif;margin-top:4px}.fu-layout{display:grid;grid-template-columns:minmax(270px,.75fr) minmax(0,1.6fr);gap:16px;align-items:start}.fu-form .eyebrow,.fu-list .eyebrow{margin:0 0 7px}.fu-form label{margin-top:13px}.fu-form input,.fu-form select,.fu-form textarea{font-size:13px;padding:11px 12px}.fu-form button{margin-top:16px}.fu-list{min-width:0}.fu-item{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;padding:15px 0;border-bottom:1px solid #ECEEF2}.fu-item:last-child{border-bottom:0}.fu-item strong{font-size:14px}.fu-item p{margin:5px 0;color:#64748B;font-size:12px;white-space:pre-wrap}.fu-meta{font-size:11px;color:#64748B;margin-top:6px}.fu-actions{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.fu-actions form{margin:0}.fu-actions button{width:auto;margin:0;padding:7px 9px;font-size:11px}.fu-actions .secondary{background:#fff;color:#667085;border-color:#DCE2EA}.fu-tag{display:inline-block;padding:4px 8px;border-radius:20px;background:#FFF0F2;color:#A33E55;font-size:10px;font-weight:700}.fu-tag.overdue{background:#FFF1F2;color:#B42335}.fu-tag.done{background:#ECFDF3;color:#176B49}.fu-empty{padding:25px;text-align:center;color:#64748B;font-size:13px}
@media(max-width:950px){.fu-layout{grid-template-columns:1fr}}@media(max-width:520px){.fu-stats{grid-template-columns:1fr}.fu-item{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=acquisition_followup_h($csrf)?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Follow-up Manager</h1><p class="muted topbar-subtitle">Keep track of prospects who need a personal follow-up.</p></div><span class="admin-pill"><?=count($pending)?> pending</span></header>
<?php if($notice):?><div class="notice"><?=acquisition_followup_h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=acquisition_followup_h($error)?></div><?php endif;?>
<div class="fu-stats"><div class="fu-stat"><span>Pending reminders</span><strong><?=count($pending)?></strong></div><div class="fu-stat"><span>Overdue</span><strong><?= $overdue ?></strong></div><div class="fu-stat"><span>Completed</span><strong><?=count($done)?></strong></div></div>
<div class="fu-layout"><section class="fu-form"><p class="eyebrow">CREATE REMINDER</p><h2>Schedule a follow-up</h2>
<?php if(!$leads):?><p class="muted">Add a prospect first.</p><a class="text-link" href="acquisition-leads.php">Open Lead Database</a><?php else:?>
<form method="post"><input type="hidden" name="csrf" value="<?=acquisition_followup_h($csrf)?>"><input type="hidden" name="action" value="add">
<label>Business lead *</label><select name="lead_id" required><option value="">Select a business</option><?php foreach($leads as $lead):?><option value="<?=acquisition_followup_h($lead['id']??'')?>" <?=($selectedLeadId===($lead['id']??''))?'selected':''?>><?=acquisition_followup_h($lead['business_name']??'Unnamed')?> — <?=acquisition_followup_h($lead['niche']??'')?></option><?php endforeach;?></select>
<label>Follow-up stage *</label><select name="stage"><option value="3">Day 3</option><option value="6">Day 6</option><option value="10">Day 10</option><option value="custom">Custom</option></select>
<label>Reminder date *</label><input type="date" name="due_date" min="<?=$today?>" value="<?=$today?>" required>
<label>Context / note</label><textarea name="note" rows="3" maxlength="1500" placeholder="e.g. Opened first email, no reply yet"></textarea>
<button type="submit">Save reminder</button><p class="hint">Reminders are manual only. No email is sent automatically.</p></form><?php endif;?></section>
<section class="fu-list"><p class="eyebrow">ACTION QUEUE</p><h2>Upcoming & overdue follow-ups</h2>
<?php if(!$pending):?><div class="fu-empty">No pending reminders. Add one when a prospect needs follow-up.</div><?php else:foreach($pending as $item):$due=(string)($item['due_date']??'');$isLate=$due!==''&&$due<$today;?><article class="fu-item"><div><strong><?=acquisition_followup_h($names[$item['lead_id']??'']??'Lead no longer available')?></strong><div class="fu-meta"><?=acquisition_followup_h($item['stage']??'custom')?>-day follow-up · Due <?=acquisition_followup_h($due)?></div><?php if(!empty($item['note'])):?><p><?=acquisition_followup_h($item['note'])?></p><?php endif;?><span class="fu-tag <?=$isLate?'overdue':''?>"><?=$isLate?'Overdue':($due===$today?'Due today':'Upcoming')?></span></div><div class="fu-actions"><form method="post"><input type="hidden" name="csrf" value="<?=acquisition_followup_h($csrf)?>"><input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="<?=acquisition_followup_h($item['id']??'')?>"><button type="submit">Mark done</button></form><form method="post" onsubmit="return confirm('Delete this reminder?')"><input type="hidden" name="csrf" value="<?=acquisition_followup_h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=acquisition_followup_h($item['id']??'')?>"><button class="secondary" type="submit">Delete</button></form></div></article><?php endforeach;endif;?>
<?php if($done):?><details style="margin-top:18px"><summary style="cursor:pointer;color:#64748B;font-size:13px;font-weight:700">Completed reminders (<?=count($done)?>)</summary><?php foreach($done as $item):?><article class="fu-item"><div><strong><?=acquisition_followup_h($names[$item['lead_id']??'']??'Lead no longer available')?></strong><div class="fu-meta">Completed · <?=acquisition_followup_h(substr((string)($item['completed_at']??''),0,10))?></div></div><div class="fu-actions"><form method="post"><input type="hidden" name="csrf" value="<?=acquisition_followup_h($csrf)?>"><input type="hidden" name="action" value="reopen"><input type="hidden" name="id" value="<?=acquisition_followup_h($item['id']??'')?>"><button class="secondary" type="submit">Reopen</button></form></div></article><?php endforeach;?></details><?php endif;?></section></div><footer>Grabuild Control Panel · Follow-up Manager</footer></main></div><script src="assets/sidebar.js?v=20261206-nav" defer></script></body></html>