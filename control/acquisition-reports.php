<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('acquisition_leads.json', []);
$campaigns = read_json('acquisition_campaigns.json', []);
$followups = read_json('acquisition_followups.json', []);
$replies = read_json('acquisition_replies.json', []);
$audits = read_json('audits.json', []);
function acquisition_report_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$total = count($leads);
$byStatus = [];
$byNiche = [];
foreach ($leads as $lead) {
    $status = (string)($lead['status'] ?? 'new');
    $niche = trim((string)($lead['niche'] ?? 'Uncategorised')) ?: 'Uncategorised';
    $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
    $byNiche[$niche] = ($byNiche[$niche] ?? 0) + 1;
}
arsort($byNiche);
$sent = count(array_filter($campaigns, static fn($x) => !empty($x['sent_at'])));
$opened = count(array_filter($campaigns, static fn($x) => !empty($x['opened_at'])));
$clicked = count(array_filter($campaigns, static fn($x) => !empty($x['clicked_at'])));
$pending = count(array_filter($followups, static fn($x) => ($x['status'] ?? 'pending') === 'pending'));
$done = count(array_filter($followups, static fn($x) => ($x['status'] ?? '') === 'done'));
$interested = ($byStatus['interested'] ?? 0) + ($byStatus['audit_requested'] ?? 0) + ($byStatus['audit_in_progress'] ?? 0) + ($byStatus['audit_sent'] ?? 0);
$converted = $byStatus['converted'] ?? 0;
$auditRequested = count($audits);
$replyCount = count($replies);
$openRate = $sent > 0 ? round(($opened / $sent) * 100, 1) : 0;
$clickRate = $sent > 0 ? round(($clicked / $sent) * 100, 1) : 0;
$conversionRate = $total > 0 ? round(($converted / $total) * 100, 1) : 0;
$csrf = csrf_token();
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Performance Reports | Grabuild Control</title><link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.report-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:22px 0}.report-stat,.report-panel{background:#fff;border:1px solid #E6EAF0;border-radius:15px;padding:19px;box-shadow:0 8px 28px rgba(31,45,61,.05)}.report-stat span{display:block;color:#64748B;font-size:12px}.report-stat strong{display:block;font:700 27px 'Bricolage Grotesque',sans-serif;margin-top:5px}.report-layout{display:grid;grid-template-columns:1fr 1fr;gap:15px}.report-panel h2{font-size:20px}.report-panel .eyebrow{margin:0 0 7px}.report-row{display:flex;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px solid #ECEEF2;font-size:13px}.report-row:last-child{border:0}.report-row span{color:#64748B}.report-row strong{font-variant-numeric:tabular-nums}.report-bar{height:7px;border-radius:9px;background:#F1F3F6;overflow:hidden;margin-top:6px}.report-bar i{display:block;height:100%;background:#FF788D;border-radius:9px}.report-note{margin:17px 0;padding:13px 15px;background:#F8FAFC;border:1px solid #E6EAF0;border-radius:11px;color:#64748B;font-size:12px;line-height:1.6}
@media(max-width:950px){.report-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.report-layout{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=acquisition_report_h($csrf)?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Performance Reports</h1><p class="muted topbar-subtitle">A live summary of the activity currently stored in your acquisition workspace.</p></div><span class="admin-pill">Updated <?=gmdate('d M Y')?></span></header>
<section class="report-grid">
<div class="report-stat"><span>Total prospects</span><strong><?=$total?></strong></div>
<div class="report-stat"><span>Emails marked as sent</span><strong><?=$sent?></strong></div>
<div class="report-stat"><span>Replies logged</span><strong><?=$replyCount?></strong></div>
<div class="report-stat"><span>Interested prospects</span><strong><?=$interested?></strong></div>
<div class="report-stat"><span>Audit requests recorded</span><strong><?=$auditRequested?></strong></div>
<div class="report-stat"><span>Pending follow-ups</span><strong><?=$pending?></strong></div>
<div class="report-stat"><span>Completed follow-ups</span><strong><?=$done?></strong></div>
<div class="report-stat"><span>Converted clients</span><strong><?=$converted?></strong></div>
</section>
<div class="report-layout"><section class="report-panel"><p class="eyebrow">LEAD PIPELINE</p><h2>Prospect status</h2>
<?php if(!$byStatus):?><p class="muted">No lead data yet.</p><?php else:foreach($byStatus as $status=>$count):$pct=$total>0?round($count/$total*100):0;?><div class="report-row"><div><strong><?=acquisition_report_h(ucwords(str_replace('_',' ',$status)))?></strong><div class="report-bar"><i style="width:<?=$pct?>%"></i></div></div><strong><?=$count?> <span>(<?=$pct?>%)</span></strong></div><?php endforeach;endif;?>
</section><section class="report-panel"><p class="eyebrow">NICHE BREAKDOWN</p><h2>Prospects by industry</h2>
<?php if(!$byNiche):?><p class="muted">No lead data yet.</p><?php else:foreach($byNiche as $niche=>$count):$pct=$total>0?round($count/$total*100):0;?><div class="report-row"><div><strong><?=acquisition_report_h($niche)?></strong><div class="report-bar"><i style="width:<?=$pct?>%"></i></div></div><strong><?=$count?></strong></div><?php endforeach;endif;?>
</section></div>
<section class="report-panel" style="margin-top:15px"><p class="eyebrow">EMAIL ACTIVITY</p><h2>Tracking summary</h2><div class="report-grid" style="margin:12px 0 0"><div><span class="muted" style="font-size:12px">Estimated open rate</span><strong style="display:block;font:700 24px 'Bricolage Grotesque',sans-serif"><?=$openRate?>%</strong></div><div><span class="muted" style="font-size:12px">Recorded click rate</span><strong style="display:block;font:700 24px 'Bricolage Grotesque',sans-serif"><?=$clickRate?>%</strong></div><div><span class="muted" style="font-size:12px">Client conversion rate</span><strong style="display:block;font:700 24px 'Bricolage Grotesque',sans-serif"><?=$conversionRate?>%</strong></div><div><span class="muted" style="font-size:12px">Tracking records</span><strong style="display:block;font:700 24px 'Bricolage Grotesque',sans-serif"><?=count($campaigns)?></strong></div></div></section>
<p class="report-note"><strong>Data accuracy:</strong> These figures reflect records saved in the workspace. Email sending and live open/click tracking are not connected yet. Drafts are not counted as sent, and the displayed rates will remain zero until a verified sending and tracking service is configured. Open tracking can also be incomplete due to image blocking and privacy features.</p>
<footer>Grabuild Control Panel · Performance Reports</footer></main></div><script src="assets/sidebar.js?v=20261206-nav" defer></script></body></html>