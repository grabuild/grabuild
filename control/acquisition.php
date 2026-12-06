<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('acquisition_leads.json', []);
$campaigns = read_json('acquisition_campaigns.json', []);
$followups = read_json('acquisition_followups.json', []);
$audits = read_json('audits.json', []);
$replies = read_json('acquisition_replies.json', []);
$sent = count(array_filter($campaigns, static fn($c) => !empty($c['sent_at'])));
$opened = count(array_filter($campaigns, static fn($c) => !empty($c['opened_at'])));
$interested = count(array_filter($leads, static fn($l) => in_array(($l['status'] ?? ''), ['interested','audit_requested','audit_in_progress','audit_sent','converted'], true)));
$pending = count(array_filter($followups, static fn($f) => empty($f['completed_at']) && empty($f['cancelled_at'])));
function acq_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en-GB"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Client Acquisition | Grabuild Control</title>
<link rel="stylesheet" href="assets/style.css?v=20261206">
<style>
.acq-intro{padding:25px 28px;margin:24px 0 18px;background:linear-gradient(115deg,#FFF0F3,#fff 75%);border:1px solid #F7DDE2;border-radius:17px}
.acq-intro .eyebrow{margin:0 0 8px}.acq-intro h2{font-size:25px;margin-bottom:5px}.acq-intro p{margin:0;color:#64748B;font-size:13px}
.acq-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:18px 0 24px}
.acq-stat{background:#fff;border:1px solid #E6EAF0;border-radius:13px;padding:17px;box-shadow:0 8px 28px rgba(31,45,61,.05)}
.acq-stat small{display:block;color:#64748B;font-size:12px}.acq-stat strong{display:block;font:700 26px 'Bricolage Grotesque',sans-serif;margin-top:5px}
.acq-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.acq-card{display:block;padding:21px;background:#fff;border:1px solid #E6EAF0;border-radius:15px;box-shadow:0 8px 28px rgba(31,45,61,.05);transition:.18s}
.acq-card:hover{border-color:#FFB7C3;transform:translateY(-2px)}
.acq-card .module-icon{margin-bottom:12px}.acq-card h3{margin-bottom:6px}.acq-card p{margin:0 0 13px;color:#64748B;font-size:13px}
.acq-card span:last-child{color:#B83F59;font-size:12px;font-weight:700}
.acq-note{margin:18px 0;padding:14px 16px;background:#F8FAFC;border:1px solid #E6EAF0;border-radius:12px;color:#64748B;font-size:12px;line-height:1.6}
@media(max-width:900px){.acq-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.acq-grid{grid-template-columns:1fr}.acq-intro{padding:21px}.acq-stats{gap:8px}.acq-stat{padding:13px}}
</style></head><body><div class="app-shell">
<aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p>
<nav aria-label="Admin navigation">
<a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a>
</nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">GRABUILD CONTROL · GROWTH WORKSPACE</p><h1>Client Acquisition</h1><p class="muted topbar-subtitle">Manage prospects, outreach, follow-ups and free SEO audits in one place.</p></div><span class="admin-pill"><?= acq_h($_SESSION['admin_email'] ?? 'Administrator') ?></span></header>
<section class="acq-intro"><p class="eyebrow">CLIENT HUNTING WORKSPACE</p><h2>Turn prospects into SEO clients.</h2><p>Keep your UK business leads organised, manage personal email outreach and move interested prospects towards a free SEO audit.</p></section>
<section class="acq-stats">
<article class="acq-stat"><small>Total leads</small><strong><?= count($leads) ?></strong></article>
<article class="acq-stat"><small>Emails sent</small><strong><?= $sent ?></strong></article>
<article class="acq-stat"><small>Interested leads</small><strong><?= $interested ?></strong></article>
<article class="acq-stat"><small>Pending follow-ups</small><strong><?= $pending ?></strong></article>
</section>
<section class="acq-grid">
<a class="acq-card" href="acquisition-leads.php"><span class="module-icon">L</span><h3>Lead Database</h3><p>Add and organise UK business prospects, check duplicates and manage lead status.</p><span>Open lead database →</span></a>
<a class="acq-card" href="acquisition-campaigns.php"><span class="module-icon">E</span><h3>Email Campaigns</h3><p>Prepare and save individual outreach email drafts. Sending and tracking are not connected yet.</p><span>Campaign workspace →</span></a>
<a class="acq-card" href="acquisition-followups.php"><span class="module-icon">F</span><h3>Follow-up Manager</h3><p>Organise manual follow-up reminders; no messages are sent automatically.</p><span>View follow-up reminders →</span></a>
<a class="acq-card" href="acquisition-replies.php"><span class="module-icon">R</span><h3>Replies & Interest</h3><p>Record replies, client interest and the next action for each prospect.</p><span>Manage replies →</span></a>
<a class="acq-card" href="acquisition-audits.php"><span class="module-icon">A</span><h3>Free Audit Manager</h3><p>Track audit requests, upload completed reports and record when reports are sent.</p><span>Manage free audits →</span></a>
<a class="acq-card" href="acquisition-reports.php"><span class="module-icon">↗</span><h3>Performance Reports</h3><p>Review outreach activity, opens, audit requests and client conversions.</p><span>View reports →</span></a>
</section>
<p class="acq-note"><strong>Sending policy:</strong> Emails and follow-ups will remain manual. The system will provide tracking and reminders, but it will not automatically send follow-up messages. Email opens are estimates and may be affected by privacy features or image blocking.</p>
<footer>Grabuild Control Panel · Client Acquisition</footer></main></div></body></html>