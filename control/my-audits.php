<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    header('Location: user-login.php');
    exit;
}

$users = read_json('users.json', []);
$current = null;
foreach ($users as $user) {
    if (($user['id'] ?? '') === $_SESSION['user_id']) { $current = $user; break; }
}
if (!$current || ($current['status'] ?? 'active') !== 'active') {
    unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name']);
    header('Location: user-login.php');
    exit;
}

$auditReadLockPath = $PRIVATE_DIR . '/audits.lock';
$auditReadLock = @fopen($auditReadLockPath, 'c');
if (!$auditReadLock || !flock($auditReadLock, LOCK_SH)) {
    if ($auditReadLock) fclose($auditReadLock);
    http_response_code(503);
    exit('Your audit records are temporarily unavailable. Please try again.');
}
$allAudits = read_json('audits.json', []);
flock($auditReadLock, LOCK_UN);
fclose($auditReadLock);
$myAudits = array_values(array_filter($allAudits, static function ($audit) use ($current) {
    return strtolower((string)($audit['email'] ?? '')) === strtolower((string)$current['email']);
}));
usort($myAudits, static fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
function audit_status_label(string $status): string {
    return match ($status) {
        'received' => 'Received',
        'in_review' => 'In review',
        'report_ready' => 'Report ready',
        default => ucfirst(str_replace('_', ' ', $status))
    };
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>My Audits | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261201"><style>
.member-ready{display:inline-flex;align-items:center;gap:6px;background:#E5F6EA;color:#187A3D;border:1px solid #B9E6C6;border-radius:999px;padding:5px 10px;font-size:11px;font-weight:800}
.member-ready .tick{display:inline-grid;place-items:center;width:17px;height:17px;border-radius:50%;background:#239B55;color:white}
.audit-download-link{display:inline-block;margin-top:8px;padding:9px 13px;background:#29283A;color:#fff;border-radius:9px;font-size:12px;font-weight:700}
.audit-download-link:hover{background:#49465F;color:#fff}
</style>
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">MY ACCOUNT</p>
  <nav>
    <a href="user-dashboard.php">Overview</a>
    <a class="active" href="my-audits.php">My Audits</a>
    <a href="member-messages.php">Messages</a>
    <a href="../audit/">Request Free Audit</a>
    <a href="account.php">Account Details</a>
  </nav>
  <form method="post" action="user-logout.php">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <button class="logout" type="submit">Log out</button>
  </form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">YOUR WEBSITE REVIEWS</p><h1>My Audits</h1></div><span class="admin-pill"><?= count($myAudits) ?> requests</span></header>
<section class="welcome">
  <p class="eyebrow">AUDIT HISTORY</p>
  <h2>Your website audit requests.</h2>
  <p class="muted">Audit requests submitted with <?= h((string)$current['email']) ?> appear here.</p>
</section>
<?php if (!$myAudits): ?>
<section class="posts-panel">
  <h2>No audits yet</h2>
  <p class="muted">When you request an SEO audit using this account email, its status will appear here.</p>
  <a class="btn" href="../audit/">Request a free audit</a>
</section>
<?php else: ?>
<div class="post-admin-list">
<?php foreach ($myAudits as $audit): ?>
  <article class="post-admin-item">
    <div>
      <strong>Audit #<?= h((string)($audit['id'] ?? '')) ?> · <?= h((string)($audit['website_url'] ?? 'Website')) ?></strong>
      <p><?= h(ucwords(str_replace('-', ' ', (string)($audit['audit_type'] ?? 'SEO')))) ?> · Submitted <?= h(substr((string)($audit['created_at'] ?? ''), 0, 10)) ?></p>
      <p><?php if(($audit['status']??'')==='report_ready'&&!empty($audit['report_file'])): ?><span class="member-ready"><span class="tick">✓</span> Report ready</span><?php else: ?><span><?= h(audit_status_label((string)($audit['status'] ?? 'received'))) ?></span><?php endif; ?></p>
<?php if(($audit['status']??'')==='report_ready'&&!empty($audit['report_file'])): ?><a class="audit-download-link" href="../audit/download.php?id=<?=rawurlencode((string)$audit['id'])?>">Download PDF report</a><?php endif; ?>
    </div>
    <span class="muted">Downloads: <?= (int)($audit['download_count']??0) ?><?php if(!empty($audit['last_downloaded_at'])): ?> · Last download: <?=h(date('d M Y, H:i',strtotime((string)$audit['last_downloaded_at'])))?><?php endif; ?></span>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<footer>Grabuild Member Area · Audit History</footer>
</main>
</div>
</body>
</html>
