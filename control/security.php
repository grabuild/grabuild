<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$path = $PRIVATE_DIR . '/security_events.json';
$events = [];
if (is_file($path)) {
    $raw = @file_get_contents($path);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (is_array($decoded)) $events = $decoded;
}
$events = array_reverse($events);
$filter = (string)($_GET['level'] ?? 'all');
if (!in_array($filter, ['all','high','medium','low'], true)) $filter = 'all';
if ($filter !== 'all') {
    $events = array_values(array_filter($events, static fn($e) => ($e['severity'] ?? '') === $filter));
}
$allCount = count($events);
$highCount = count(array_filter($events, static fn($e) => ($e['severity'] ?? '') === 'high'));
$failedCount = count(array_filter($events, static fn($e) => stripos((string)($e['event'] ?? ''), 'failed') !== false || stripos((string)($e['event'] ?? ''), 'rejected') !== false));
function sec_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Security Monitor | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.security-note{padding:16px 18px;background:#FFF7E8;border:1px solid #F0D9A8;border-radius:12px;color:#765516;margin-bottom:20px;line-height:1.6}
.security-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:18px 0 22px}
.security-stat{background:#fff;border:1px solid #E8E9EE;border-radius:13px;padding:17px}
.security-stat small{display:block;color:#777;font-size:12px}.security-stat strong{display:block;font-size:26px;margin-top:5px;color:#29283A}
.security-filters{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0}
.security-filters a{display:inline-block;padding:8px 13px;border:1px solid #E1E2E8;border-radius:20px;text-decoration:none;color:#454553;font-size:13px}
.security-filters a.active{background:#29283A;color:#fff;border-color:#29283A}
.security-table-wrap{overflow-x:auto;background:#fff;border:1px solid #E8E9EE;border-radius:13px}
.security-table{width:100%;border-collapse:collapse;min-width:850px;font-size:13px}
.security-table th,.security-table td{padding:12px 13px;text-align:left;border-bottom:1px solid #ECEEF2;vertical-align:top}
.security-table th{background:#F7F7F9;color:#646474;font-size:11px;text-transform:uppercase;letter-spacing:.05em}
.severity{display:inline-block;padding:5px 9px;border-radius:20px;font-size:11px;font-weight:700;text-transform:uppercase}
.severity.high{background:#FCE8E8;color:#A32626}.severity.medium{background:#FFF2D9;color:#8A5B00}.severity.low{background:#E8F5EC;color:#246B3C}
.security-empty{padding:30px;text-align:center;color:#777}
@media(max-width:700px){.security-stats{grid-template-columns:1fr}.security-stat{padding:13px}}
</style>
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">CONTROL PANEL</p>
  <nav>
    <a href="dashboard.php">Overview</a>
    <a href="blog.php">Blog Management</a>
    <a href="users.php">Users & Clients</a>
    <a href="audits.php">Website Audits</a>
    <a href="messages.php">Messages & Files</a>
    <a class="active" href="security.php">Security Monitor</a>
  <a href="research.php">Website Research</a>
  </nav>
  <form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">GRABUILD CONTROL</p><h1>Security Monitor</h1></div><span class="admin-pill"><?= h((string)($_SESSION['admin_email'] ?? 'Administrator')) ?></span></header>
<div class="security-note"><strong>Important:</strong> This page records selected security events, including failed and successful admin/member logins. It can help identify suspicious patterns, but it cannot confirm that someone is specifically targeting you or detect every attack.</div>
<section class="security-stats">
 <article class="security-stat"><small>Events shown</small><strong><?= $allCount ?></strong></article>
 <article class="security-stat"><small>High priority events shown</small><strong><?= $highCount ?></strong></article>
 <article class="security-stat"><small>Failed / rejected attempts shown</small><strong><?= $failedCount ?></strong></article>
</section>
<div class="security-filters">
 <a class="<?= $filter==='all'?'active':'' ?>" href="security.php">All events</a>
 <a class="<?= $filter==='high'?'active':'' ?>" href="security.php?level=high">High</a>
 <a class="<?= $filter==='medium'?'active':'' ?>" href="security.php?level=medium">Medium</a>
 <a class="<?= $filter==='low'?'active':'' ?>" href="security.php?level=low">Low</a>
</div>
<div class="security-table-wrap">
<table class="security-table">
<thead><tr><th>Date / Time (UTC)</th><th>Severity</th><th>Event</th><th>Account / Identifier</th><th>IP Address</th><th>Country</th><th>Details / Browser</th></tr></thead>
<tbody>
<?php if (!$events): ?><tr><td colspan="7" class="security-empty">No security events recorded yet. New login activity will appear here.</td></tr>
<?php else: foreach (array_slice($events,0,300) as $event): $sev=(string)($event['severity']??'medium'); ?>
<tr>
<td><?= sec_h($event['time']??'') ?></td>
<td><span class="severity <?= sec_h($sev) ?>"><?= sec_h($sev) ?></span></td>
<td><strong><?= sec_h($event['event']??'Unknown event') ?></strong></td>
<td><?= sec_h($event['account']??'—') ?></td>
<td><?= sec_h($event['ip']??'Unknown') ?></td>
<td><?= sec_h($event['country']??'Unknown') ?></td>
<td><?= sec_h($event['detail']??'') ?><br><span style="color:#777"><?= sec_h($event['user_agent']??'') ?></span></td>
</tr>
<?php endforeach; endif; ?>
</tbody></table></div>
<p class="muted" style="margin-top:14px;font-size:12px">Logs are stored privately outside the public website directory. Up to the latest 1,000 events are retained. Times are shown in UTC.</p>
<footer>Grabuild Control Panel · Security monitoring</footer>
</main></div><script src="assets/sidebar.js?v=20261209-icons" defer></script></body></html>
