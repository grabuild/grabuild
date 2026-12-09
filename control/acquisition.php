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
<link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.acq-intro{padding:25px 28px;margin:24px 0 18px;background:linear-gradient(115deg,#FFF0F3,#fff 75%);border:1px solid #F7DDE2;border-radius:17px}
.acq-intro .eyebrow{margin:0 0 8px}.acq-intro h2{font-size:25px;margin-bottom:5px}.acq-intro p{margin:0;color:#64748B;font-size:13px}
.acq-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:18px 0 24px}
.acq-stat{background:#fff;border:1px solid #E6EAF0;border-radius:13px;padding:17px;box-shadow:0 8px 28px rgba(31,45,61,.05)}
.acq-stat small{display:block;color:#64748B;font-size:12px}.acq-stat strong{display:block;font:700 26px 'Bricolage Grotesque',sans-serif;margin-top:5px}
.acq-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.acq-card{display:block;padding:21px;background:#fff;border:1px solid #E6EAF0;border-radius:15px;box-shadow:0 8px 28px rgba(31,45,61,.05);transition:.18s}
.acq-card:hover{border-color:#FFB7C3;transform:translateY(-2px)}
.acq-card .module-icon{display:flex;align-items:center;justify-content:center;width:44px;height:44px;margin-bottom:12px;border-radius:12px;background:#FFF0F3;color:#C34E68}
.acq-card .module-icon svg{display:block;width:22px;height:22px;flex:none}
.acq-card:nth-child(2) .module-icon{background:#EEF5FF;color:#3769AE}
.acq-card:nth-child(3) .module-icon{background:#FFF5E9;color:#A85B12}.acq-card h3{margin-bottom:6px}.acq-card p{margin:0 0 13px;color:#64748B;font-size:13px}
.acq-card span:last-child{color:#B83F59;font-size:12px;font-weight:700}
.acq-note{margin:18px 0;padding:14px 16px;background:#F8FAFC;border:1px solid #E6EAF0;border-radius:12px;color:#64748B;font-size:12px;line-height:1.6}
@media(max-width:900px){.acq-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.acq-grid{grid-template-columns:1fr}.acq-intro{padding:21px}.acq-stats{gap:8px}.acq-stat{padding:13px}}
</style></head><body><div class="app-shell">
<aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p>
<nav aria-label="Admin navigation">
<a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a><a href="research.php">Website Research</a>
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
<a class="acq-card" href="acquisition-new-lead.php"><span class="module-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 2.8-5.5 6.5-5.5 1.7 0 3 .4 4 1.2M19 8v8m-4-4h8"/></svg></span><h3>Add Business Lead</h3><p>Enter a new business, contact details, target keyword and SEO opportunity.</p><span>Add a prospect →</span></a>

<a class="acq-card" href="acquisition-leads.php"><span class="module-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.5-3.5 2.8-5.5 6.5-5.5s6 2 6.5 5.5M17 8h5m-2.5-2.5v5"/></svg></span><h3>Lead Database</h3><p>Collect prospects, keep contact details and see each lead's current stage.</p><span>Manage leads →</span></a>
<a class="acq-card" href="acquisition-campaigns.php"><span class="module-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="4.5" width="19" height="15" rx="2.5"/><path d="m3.5 6 8.5 7 8.5-7"/></svg></span><h3>Email Outreach</h3><p>Prepare personal offers and outreach emails for each business lead.</p><span>Prepare emails →</span></a>
<a class="acq-card" href="acquisition-followups.php"><span class="module-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2M19 4l2 2"/></svg></span><h3>Follow-up</h3><p>See who needs another contact and organise your next action.</p><span>Manage follow-ups →</span></a>
</section>
<p class="acq-note"><strong>Sending policy:</strong> Email sending and open tracking still need a secure email connection and tracking setup. Until that is connected, this panel only prepares drafts and manual follow-up reminders.</p>
<footer>Grabuild Control Panel · Client Acquisition</footer></main></div><script src="assets/sidebar.js?v=20261209-icons" defer></script></body></html>