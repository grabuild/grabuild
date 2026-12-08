<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('acquisition_leads.json', []);
$selectedLeadId = trim((string)($_GET['lead_id'] ?? ''));
$drafts = read_json('acquisition_campaigns.json', []);
$error = '';
$notice = '';
function acquisition_campaign_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'save') {
            $leadId = trim((string)($_POST['lead_id'] ?? ''));
            $subject = trim((string)($_POST['subject'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            $lead = null;
            foreach ($leads as $candidate) if (($candidate['id'] ?? '') === $leadId) { $lead = $candidate; break; }
            if (!$lead || empty($lead['email']) || !filter_var((string)$lead['email'], FILTER_VALIDATE_EMAIL)) $error = 'Choose a lead with a valid email address.';
            elseif ($subject === '' || strlen($subject) > 180) $error = 'Enter an email subject (up to 180 characters).';
            elseif ($body === '' || strlen($body) > 12000) $error = 'Enter an email message (up to 12,000 characters).';
            else {
                $drafts[] = [
                    'id' => 'EM-' . gmdate('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                    'lead_id' => $leadId, 'recipient' => (string)$lead['email'],
                    'business_name' => (string)($lead['business_name'] ?? ''),
                    'subject' => $subject, 'body' => $body,
                    'status' => 'draft', 'created_at' => gmdate('c'),
                    'sent_at' => null, 'opened_at' => null, 'clicked_at' => null
                ];
                if (write_json('acquisition_campaigns.json', $drafts)) {
                    header('Location: acquisition-campaigns.php?saved=1'); exit;
                }
                array_pop($drafts);
                $error = 'Could not save this email draft.';
            }
        } elseif ($action === 'delete') {
            $id = trim((string)($_POST['id'] ?? ''));
            $before = count($drafts);
            $drafts = array_values(array_filter($drafts, static fn($d) => ($d['id'] ?? '') !== $id && !empty($d['sent_at'])));
            if (count($drafts) === $before) $error = 'Draft not found or it has already been sent.';
            elseif (write_json('acquisition_campaigns.json', $drafts)) {
                header('Location: acquisition-campaigns.php?deleted=1'); exit;
            } else $error = 'Could not delete this draft.';
        } else $error = 'Unknown action.';
    }
}
if (isset($_GET['saved'])) $notice = 'Email draft saved.';
elseif (isset($_GET['smtp_test'])) $notice = 'SMTP test email was accepted by the mail server. Check your admin mailbox, including Spam.';
elseif (isset($_GET['smtp_test_error'])) $error = 'SMTP test failed. Check the private mail configuration and the server error log.';
elseif (isset($_GET['deleted'])) $notice = 'Draft deleted.';
elseif (isset($_GET['sent'])) $notice = 'Email submitted to the mail server.';
if (isset($_GET['send_error'])) {
    $sendErrors = ['not_configured'=>'SMTP is not configured yet. Follow the private setup instructions first.','not_available'=>'This draft is missing or has already been sent.','lead_missing'=>'The lead or recipient email is no longer available.','empty'=>'The subject and message cannot be empty.','failed'=>'The SMTP server could not send this email. Check the server error log and SMTP settings.','save'=>'The email may have been sent, but its tracking status could not be saved. Check the mailbox before retrying.'];
    $error = $sendErrors[(string)$_GET['send_error']] ?? 'The email could not be sent.';
}
$leadNames = [];
foreach ($leads as $lead) $leadNames[(string)($lead['id'] ?? '')] = (string)($lead['business_name'] ?? 'Unnamed business');
$draftList = array_reverse($drafts);
$csrf = csrf_token();
// Always resolve the mail configuration through the same private data path
// used by the Control Panel's JSON storage.
$smtpConfigPath = data_file('mail-config.php');
$smtpState = 'missing';
$smtpStateMessage = 'The private mail-config.php file was not found in the Control Panel private data folder.';
$smtpConfigured = false;
if (is_file($smtpConfigPath)) {
    if (!is_readable($smtpConfigPath)) {
        $smtpState = 'unreadable';
        $smtpStateMessage = 'The private mail configuration exists but PHP cannot read it. Check file permissions (typically 600).';
    } else {
        try {
            $smtpCheck = require $smtpConfigPath;
            if (!is_array($smtpCheck)) {
                $smtpState = 'invalid';
                $smtpStateMessage = 'The private mail configuration did not return a PHP array.';
            } elseif (empty($smtpCheck['host']) || empty($smtpCheck['username']) || empty($smtpCheck['password']) || empty($smtpCheck['from_email']) || !filter_var((string)$smtpCheck['from_email'], FILTER_VALIDATE_EMAIL) || (int)($smtpCheck['port'] ?? 465) !== 465) {
                $smtpState = 'incomplete';
                $smtpStateMessage = 'The private mail configuration was loaded, but one or more required settings are missing or invalid.';
            } else {
                $smtpState = 'ready';
                $smtpStateMessage = 'Private SMTP settings loaded successfully. No password is displayed here.';
                $smtpConfigured = true;
            }
            unset($smtpCheck);
        } catch (Throwable $e) {
            $smtpState = 'invalid';
            $smtpStateMessage = 'PHP could not load the private mail configuration. Check its syntax and the server error log.';
            error_log('Grabuild SMTP config load failed: ' . $e->getMessage());
        }
    }
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Email Campaigns | Grabuild Control</title><link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.campaign-back-row{display:flex;align-items:center;justify-content:flex-start;margin:16px 0 0}.campaign-back{display:inline-flex;align-items:center;gap:8px;padding:10px 15px;border:1px solid #E2E8F0;border-radius:10px;background:#fff;color:#334155;text-decoration:none;font-size:13px;font-weight:700;transition:all .18s}.campaign-back:hover{border-color:#FF788D;color:#B83F59;background:#FFF7F8}.campaign-back svg{width:16px;height:16px;flex:none}.campaign-layout{display:grid;grid-template-columns:minmax(280px,.85fr) minmax(0,1.4fr);gap:16px;margin-top:22px;align-items:start}.campaign-form,.campaign-list{background:#fff;border:1px solid #E6EAF0;border-radius:15px;padding:21px;box-shadow:0 8px 28px rgba(31,45,61,.05);min-width:0}.campaign-form .eyebrow,.campaign-list .eyebrow{margin:0 0 7px}.campaign-form label{margin-top:13px}.campaign-form input,.campaign-form textarea,.campaign-form select{font-size:13px;padding:11px 12px}.campaign-form button{margin-top:16px}.campaign-draft{padding:15px 0;border-bottom:1px solid #ECEEF2}.campaign-draft:last-child{border:0}.campaign-draft strong{font-size:14px}.campaign-draft p{margin:6px 0;color:#64748B;font-size:12px;white-space:pre-wrap;overflow-wrap:anywhere}.campaign-draft small{display:block;color:#8490A0;font-size:11px;margin-top:6px}.draft-actions{display:flex;justify-content:flex-end}.draft-actions form{margin:0}.draft-actions button{width:auto;margin:0;padding:7px 10px;font-size:11px;background:#fff;color:#B83F59;border-color:#FFD5DD}.campaign-alert{padding:13px 15px;margin-top:18px;background:#FFF8E8;border:1px solid #F3E0B3;border-radius:11px;color:#805B13;font-size:12px;line-height:1.6}.campaign-empty{text-align:center;padding:25px;color:#64748B;font-size:13px}
.lead-personalisation{display:grid;gap:9px;margin:13px 0 4px;padding:13px;border:1px solid #E3EAF3;border-radius:11px;background:#F8FAFC}
.lead-personalisation .personal-row{display:grid;grid-template-columns:125px minmax(0,1fr);gap:9px;align-items:start;font-size:12px}
.lead-personalisation .personal-label{color:#64748B;font-weight:700}
.lead-personalisation .personal-value{color:#263548;overflow-wrap:anywhere;white-space:pre-wrap}
.lead-personalisation .personal-empty{color:#98A2B3;font-style:italic}
.lead-personalisation .personal-heading{display:flex;align-items:center;gap:7px;color:#344054;font-size:12px;font-weight:750}
.lead-personalisation svg{width:16px;height:16px;flex:none;color:#64748B}
@media(max-width:560px){.lead-personalisation .personal-row{grid-template-columns:1fr;gap:3px}}
@media(max-width:950px){.campaign-layout{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=acquisition_campaign_h($csrf)?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Email Campaigns</h1><p class="muted topbar-subtitle">Write and save individual outreach messages for each prospect.</p></div><span class="admin-pill"><?=count($drafts)?> saved</span></header>
<div class="campaign-back-row"><a class="campaign-back" href="acquisition.php"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M15 18 9 12l6-6M9 12h11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>Back to Client Acquisition</a></div>
<?php if($notice):?><div class="notice"><?=acquisition_campaign_h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=acquisition_campaign_h($error)?></div><?php endif;?>
<div class="campaign-alert"><?php if($smtpConfigured):?><strong>SMTP configuration detected.</strong> <?=$smtpStateMessage?> Send a test email to your administrator mailbox before contacting prospects. <form method="post" action="acquisition-smtp-test.php" style="margin-top:10px"><input type="hidden" name="csrf" value="<?=acquisition_campaign_h($csrf)?>"><button type="submit" style="width:auto;margin:0;background:#fff;color:#805B13;border:1px solid #D8C38F">Send SMTP test email to my admin address</button></form><?php else:?><strong>SMTP setup check: <?=acquisition_campaign_h($smtpState)?>.</strong> <?=acquisition_campaign_h($smtpStateMessage)?> Follow <a href="SMTP-SETUP.txt" target="_blank" rel="noopener">the SMTP setup instructions</a>. Never enter your mailbox password on this page or in GitHub.<?php endif;?> Open tracking is an estimate and can be affected by image blocking, privacy protection and security scanners.</div>
<div class="campaign-layout"><section class="campaign-form"><p class="eyebrow">NEW OUTREACH EMAIL</p><h2>Prepare a personal email</h2>
<?php if(!$leads):?><p class="muted">Add a business prospect before preparing an email.</p><a class="text-link" href="acquisition-leads.php">Open Lead Database</a><?php else:?>
<form method="post"><input type="hidden" name="csrf" value="<?=acquisition_campaign_h($csrf)?>"><input type="hidden" name="action" value="save">
<label>Send to lead *</label><select id="campaign-lead" name="lead_id" required><option value="">Choose a prospect with an email</option><?php foreach($leads as $lead):if(empty($lead['email'])||!filter_var((string)$lead['email'],FILTER_VALIDATE_EMAIL))continue;?><option value="<?=acquisition_campaign_h($lead['id']??'')?>" <?=($selectedLeadId===($lead['id']??''))?'selected':''?> data-business="<?=acquisition_campaign_h($lead['business_name']??'')?>" data-problem="<?=acquisition_campaign_h($lead['seo_problem']??'')?>" data-email="<?=acquisition_campaign_h($lead['email']??'')?>"><?=acquisition_campaign_h($lead['business_name']??'Unnamed')?> — <?=acquisition_campaign_h($lead['email'])?></option><?php endforeach;?></select>
<div class="lead-personalisation" aria-live="polite"><div class="personal-heading"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>Selected prospect details</div><div class="personal-row"><span class="personal-label">Business name</span><span class="personal-value personal-empty" id="selected-business">Select a lead to fill this automatically</span></div><div class="personal-row"><span class="personal-label">SEO problem noticed</span><span class="personal-value personal-empty" id="selected-problem">The saved SEO issue will appear here</span></div></div>
<label>Email subject *</label><input name="subject" maxlength="180" required placeholder="e.g. A quick SEO opportunity for your website">
<label>Email message *</label><textarea id="campaign-body" name="body" rows="10" maxlength="12000" required placeholder="Hello [Business Name],&#10;&#10;I noticed a few opportunities to improve your website's Google visibility:&#10;[SEO Problem]&#10;&#10;Would you be interested in a free SEO review?"></textarea>
<p class="hint">Use [Business Name] and [SEO Problem] in your message. They will be replaced with the selected prospect's saved details when the email is sent.</p>
<button type="submit">Save email draft</button></form><script>
(function(){
  const leadSelect=document.getElementById('campaign-lead');
  const businessBox=document.getElementById('selected-business');
  const problemBox=document.getElementById('selected-problem');
  if(!leadSelect||!businessBox||!problemBox)return;
  function updateLeadPreview(){
    const option=leadSelect.options[leadSelect.selectedIndex];
    const business=option&&option.value?option.dataset.business||'':'';
    const problem=option&&option.value?option.dataset.problem||'':'';
    businessBox.textContent=business||'No business name available';
    businessBox.classList.toggle('personal-empty',!business);
    problemBox.textContent=problem||'No SEO problem has been added for this lead yet. Add it in Lead Database.';
    problemBox.classList.toggle('personal-empty',!problem);
  }
  leadSelect.addEventListener('change',updateLeadPreview);
  updateLeadPreview();
})();
</script><?php endif;?></section>
<section class="campaign-list"><p class="eyebrow">OUTREACH DRAFTS</p><h2>Saved email drafts</h2>
<?php if(!$draftList):?><div class="campaign-empty">No email drafts yet. Prepare your first prospect email using the form.</div><?php else:foreach($draftList as $draft):?><article class="campaign-draft"><strong><?=acquisition_campaign_h($draft['subject']??'Untitled email')?></strong><small><?=acquisition_campaign_h($leadNames[$draft['lead_id']??'']??($draft['business_name']??'Lead'))?> · <?=acquisition_campaign_h($draft['recipient']??'')?></small><p><?=acquisition_campaign_h($draft['body']??'')?></p><small>Saved <?=acquisition_campaign_h(substr((string)($draft['created_at']??''),0,16))?> · <?=acquisition_campaign_h($draft['status']??'draft')?><?php if(!empty($draft['sent_at'])):?> · Sent <?=acquisition_campaign_h(substr((string)$draft['sent_at'],0,16))?><?php endif;?><?php if(!empty($draft['opened_at'])):?> · Opened <?=acquisition_campaign_h(substr((string)$draft['opened_at'],0,16))?> (<?= (int)($draft['open_count']??1) ?> detected)<?php endif;?></small><?php if(empty($draft['sent_at'])):?><div class="draft-actions" style="justify-content:space-between;gap:8px"><form method="post" action="acquisition-send.php" onsubmit="return confirm('Send this email to <?=acquisition_campaign_h($draft['recipient']??'')?> now?')"><input type="hidden" name="csrf" value="<?=acquisition_campaign_h($csrf)?>"><input type="hidden" name="draft_id" value="<?=acquisition_campaign_h($draft['id']??'')?>"><button type="submit" style="background:#FF788D;color:#fff;border-color:#FF788D">Send email</button></form><form method="post" onsubmit="return confirm('Delete this draft?')"><input type="hidden" name="csrf" value="<?=acquisition_campaign_h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=acquisition_campaign_h($draft['id']??'')?>"><button type="submit">Delete draft</button></form></div><?php endif;?></article><?php endforeach;endif;?>
</section></div><footer>Grabuild Control Panel · Email Campaigns</footer></main></div><script src="assets/sidebar.js?v=20261206-nav" defer></script></body></html>