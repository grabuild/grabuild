<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

// CRM records use their own private JSON files inside the existing CMS storage.
// Existing CMS data files and member/audit workflows are not modified.
$leads = read_json('crm_leads.json', []);
$campaigns = read_json('crm_campaigns.json', []);
$emails = read_json('crm_emails.json', []);
$followups = read_json('crm_followups.json', []);
$crmAudits = read_json('crm_audits.json', []);
$replies = read_json('crm_replies.json', []);

$today = gmdate('Y-m-d');
$dueFollowups = count(array_filter($followups, static fn($f) => ($f['status'] ?? 'pending') === 'pending' && substr((string)($f['due_at'] ?? ''), 0, 10) <= $today));
$opened = count(array_filter($emails, static fn($e) => !empty($e['opened_at']) || (int)($e['open_count'] ?? 0) > 0));
$sent = count(array_filter($emails, static fn($e) => in_array(($e['delivery_status'] ?? ''), ['sent','delivered'], true)));
$interested = count(array_filter($leads, static fn($l) => in_array(($l['status'] ?? ''), ['Interested','Audit Requested','Audit In Progress','Audit Sent','Client Follow-up','Converted'], true)));
$adminEmail = (string)($_SESSION['admin_email'] ?? 'Administrator');
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Client Acquisition | Grabuild Control</title>
<link rel="stylesheet" href="assets/style.css?v=20261206">
<style>
.crm-intro{padding:26px 28px;background:linear-gradient(115deg,#FFF0F3,#fff 76%);border:1px solid #F7DDE2;border-radius:17px;margin:24px 0 20px}
.crm-intro .eyebrow{margin:0 0 8px}.crm-intro h2{font-size:clamp(23px,3vw,32px);margin-bottom:7px}.crm-intro p{margin:0;color:#64748B;max-width:720px}
.crm-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px;margin:18px 0 24px}
.crm-stat{background:#fff;border:1px solid #E6EAF0;border-radius:13px;padding:17px;box-shadow:0 8px 28px rgba(31,45,61,.04)}
.crm-stat small{display:block;color:#64748B;font-size:12px}.crm-stat strong{display:block;font:800 27px 'Bricolage Grotesque',sans-serif;margin-top:7px}
.crm-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.crm-card{background:#fff;border:1px solid #E6EAF0;border-radius:14px;padding:19px;box-shadow:0 8px 28px rgba(31,45,61,.04)}
.crm-card h3{font-size:17px;margin:0 0 7px}.crm-card p{font-size:13px;color:#64748B;margin:0;line-height:1.6}
.crm-card .crm-tag{display:inline-block;margin-top:14px;padding:5px 9px;border-radius:20px;background:#FFF0F2;color:#B83F59;font-size:10px;font-weight:800}
.crm-note{margin-top:20px;padding:14px 16px;border:1px solid #E6EAF0;border-radius:12px;background:#fff;color:#64748B;font-size:12px;line-height:1.6}
@media(max-width:900px){.crm-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.crm-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.crm-grid{grid-template-columns:1fr}.crm-intro{padding:21px}}
</style>
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">CONTROL PANEL</p>
  <nav>
    <a href="dashboard.php">Overview</a>
    <a class="active" href="crm.php">Client Acquisition</a>
    <a href="crm-leads.php">Lead Database</a>
    <a href="blog.php">Blog Management</a>
    <a href="users.php">Users & Clients</a>
    <a href="audits.php">Website Audits</a>
    <a href="messages.php">Messages & Files</a>
    <a href="security.php">Security Monitor</a>
  </nav>
  <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">GRABUILD CONTROL · CRM</p><h1>Client Acquisition</h1></div><span class="admin-pill"><?= h($adminEmail) ?></span></header>
<section class="crm-intro"><p class="eyebrow">PROSPECT TO CLIENT WORKSPACE</p><h2>Find prospects. Start conversations. Win clients.</h2><p>Manage business leads, manual outreach, email engagement, follow-up reminders and free SEO audit delivery from this Control Panel.</p></section>
<section class="crm-stats" aria-label="CRM overview">
 <article class="crm-stat"><small>Total leads</small><strong><?= count($leads) ?></strong></article>
 <article class="crm-stat"><small>Emails sent</small><strong><?= $sent ?></strong></article>
 <article class="crm-stat"><small>Emails opened</small><strong><?= $opened ?></strong></article>
 <article class="crm-stat"><small>Follow-ups due</small><strong><?= $dueFollowups ?></strong></article>
 <article class="crm-stat"><small>Interested leads</small><strong><?= $interested ?></strong></article>
 <article class="crm-stat"><small>Campaigns</small><strong><?= count($campaigns) ?></strong></article>
 <article class="crm-stat"><small>Free audits</small><strong><?= count($crmAudits) ?></strong></article>
 <article class="crm-stat"><small>Replies logged</small><strong><?= count($replies) ?></strong></article>
</section>
<section class="crm-grid" aria-label="Client acquisition modules">
 <a class="crm-card" href="crm-leads.php" style="display:block;text-decoration:none"><h3>Lead Database</h3><p>Store prospects by niche, add businesses and search the private lead list.</p><span class="crm-tag">Open lead database →</span></a>
 <article class="crm-card"><h3>Campaigns & Email Tracking</h3><p>Prepare outreach messages and manually send individual emails with open and click tracking.</p><span class="crm-tag">Manual sending only</span></article>
 <article class="crm-card"><h3>Follow-up Manager</h3><p>See reminders for opened emails with no reply. Follow-ups are reminders, never automatic emails.</p><span class="crm-tag">Day 3 · Day 6 · Day 10</span></article>
 <article class="crm-card"><h3>Free Audit Manager</h3><p>Manage Technical, On-Page and Local SEO audit requests, private report files and delivery status.</p><span class="crm-tag">Private report storage</span></article>
 <article class="crm-card"><h3>Replies & Client Pipeline</h3><p>Record replies manually, mark interest and stop pending follow-up reminders when a prospect responds.</p><span class="crm-tag">Manual reply logging</span></article>
 <article class="crm-card"><h3>Reports & Settings</h3><p>Review outreach performance and configure niches, campaign defaults and team access.</p><span class="crm-tag">Workspace controls</span></article>
</section>
<div class="crm-note"><strong>Data separation:</strong> CRM records are stored in dedicated private files. Existing blog posts, member accounts, website audit requests, messages and security logs are not reused or overwritten. Email sending and tracking will remain disabled until their settings and delivery tests are completed.</div>
<footer>Grabuild Control Panel · Client acquisition workspace</footer>
</main></div></body></html>
