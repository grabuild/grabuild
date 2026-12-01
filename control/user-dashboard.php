<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (empty($_SESSION['user_id'])) { header('Location: user-login.php'); exit; }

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
$_SESSION['user_name'] = (string)($current['name'] ?? '');
$_SESSION['user_email'] = (string)($current['email'] ?? '');
$role = (string)($current['role'] ?? 'user');
$userId = (string)($current['id'] ?? '');
$userEmail = strtolower((string)($current['email'] ?? ''));
$emailHistory = array_merge([$userEmail], is_array($current['email_history'] ?? null) ? $current['email_history'] : []);
$myAudits = array_values(array_filter(read_json('audits.json', []), static fn($a) => in_array(strtolower((string)($a['email'] ?? '')), $emailHistory, true)));
$myMessages = array_values(array_filter(read_json('messages.json', []), static fn($m) => (string)($m['user_id'] ?? '') === $userId));
$pendingAudits = count(array_filter($myAudits, static fn($a) => !in_array(strtolower((string)($a['status'] ?? 'pending')), ['completed','complete','delivered'], true)));
$avatar = trim((string)($current['avatar'] ?? ''));
$firstName = trim(explode(' ', trim((string)($current['name'] ?? 'Member')))[0] ?? 'Member');
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<meta name="googlebot" content="noindex,nofollow,noarchive">
<title>My Dashboard | Welcome &quot;<?= h((string)($current['name'] ?? 'User')) ?>&quot;</title>
<link rel="stylesheet" href="assets/style.css?v=20261203">
<style>
.member-dashboard{--md-ink:#25283A;--md-muted:#77798B;--md-line:#ECEAF0;--md-paper:#FFF;--md-bg:#F7F6F3;--md-pink:#F47F96;--md-purple:#8875D8;--md-blue:#6C9DCE;--md-green:#78AD9B;min-height:100vh;background:var(--md-bg)}
.member-dashboard .sidebar{background:#29283A;border:0;color:#fff;padding:27px 18px;position:sticky;top:0;height:100vh}
.member-dashboard .sidebar .brand{color:#fff;font-size:24px}
.member-dashboard .sidebar .eyebrow{color:#B9B2D6;margin:36px 0 13px}
.member-dashboard .sidebar nav a{color:#D4D1E0;border-radius:11px;padding:12px 13px}
.member-dashboard .sidebar nav a:hover,.member-dashboard .sidebar nav a.active{background:rgba(255,255,255,.12);color:#fff;box-shadow:inset 3px 0 #FF91A5}
.member-dashboard .logout{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);color:#fff}
.member-dashboard .logout:hover{background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.25)}
.member-dashboard .main-content{max-width:1600px;padding:32px clamp(18px,4vw,56px)}
.member-dashboard .topbar{border:0;padding:0 0 22px}
.member-dashboard .topbar .eyebrow{color:#9A79C8}
.member-dashboard .topbar h1{font-size:30px;margin:0}
.md-top-actions{display:flex;align-items:center;gap:12px}
.md-icon-btn{width:42px;height:42px;margin:0;padding:0;display:grid;place-items:center;border:1px solid var(--md-line);background:#fff;color:#68677A;border-radius:13px;box-shadow:none}
.md-icon-btn:hover{background:#fff;transform:translateY(-1px);box-shadow:0 7px 18px rgba(48,42,74,.08)}
.md-profile-chip{display:flex;align-items:center;gap:10px;padding:5px 12px 5px 5px;background:#fff;border:1px solid var(--md-line);border-radius:999px;font-size:12px;font-weight:700;color:var(--md-ink)}
.md-avatar{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;overflow:hidden;background:linear-gradient(135deg,#F8B1B8,#B9A9E8);color:#fff;font-weight:800}
.md-avatar img{width:100%;height:100%;object-fit:cover}
.md-welcome{position:relative;overflow:hidden;padding:30px 32px;margin:10px 0 23px;border:0;border-radius:22px;background:linear-gradient(112deg,#E9E3FA 0%,#FCE9EC 55%,#FBEEDC 100%);box-shadow:0 12px 32px rgba(75,61,112,.07)}
.md-welcome:after{content:"";position:absolute;width:230px;height:230px;right:7%;top:-120px;border-radius:50%;background:rgba(255,255,255,.35)}
.md-welcome .eyebrow{margin:0 0 9px;color:#8069B6}
.md-welcome h2{font-size:clamp(27px,3.2vw,39px);letter-spacing:-1px;margin:0 0 8px;color:#302D46}
.md-welcome p{margin:0;color:#69647D;font-size:14px}
.md-welcome-row{position:relative;z-index:1;display:flex;align-items:center;justify-content:space-between;gap:20px}
.md-welcome-note{padding:11px 15px;background:rgba(255,255,255,.55);border:1px solid rgba(255,255,255,.7);border-radius:13px;color:#615A78;font-size:12px;font-weight:700;white-space:nowrap}
.md-section-head{display:flex;align-items:end;justify-content:space-between;gap:15px;margin:28px 0 14px}
.md-section-head h2{font-size:20px;margin:0 0 3px}
.md-section-head p{font-size:12px;color:var(--md-muted);margin:0}
.md-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}
.md-stat{background:#fff;border:1px solid var(--md-line);border-radius:17px;padding:17px 18px;box-shadow:0 5px 20px rgba(48,42,74,.035);min-width:0}
.md-stat-top{display:flex;justify-content:space-between;align-items:center;gap:8px}
.md-stat-icon{width:37px;height:37px;border-radius:12px;display:grid;place-items:center;font-size:17px;font-weight:800}
.md-stat-icon.pink{background:#FDE9ED;color:#C65F78}.md-stat-icon.purple{background:#EEEAFE;color:#7A68C4}.md-stat-icon.blue{background:#E8F1FB;color:#5486B9}.md-stat-icon.green{background:#E7F3ED;color:#5A967E}
.md-stat strong{display:block;font:700 27px 'Bricolage Grotesque',sans-serif;color:var(--md-ink);margin-top:13px}
.md-stat span{font-size:12px;color:var(--md-muted)}
.md-tools-panel{background:#fff;border:1px solid var(--md-line);border-radius:19px;padding:22px;box-shadow:0 5px 20px rgba(48,42,74,.035)}
.md-tools-head{display:flex;align-items:center;justify-content:space-between;gap:12px}
.md-tools-head h3{font-size:17px;margin:0}
.md-tools-label{font-size:10px;font-weight:800;letter-spacing:1px;color:#A16B9C;background:#F7EFF8;border-radius:99px;padding:7px 10px}
.md-tools-empty{display:flex;align-items:center;gap:17px;padding:21px;margin-top:16px;border:1px dashed #DDD8E9;border-radius:15px;background:linear-gradient(110deg,#FBFAFF,#FFFAFA)}
.md-tools-empty-icon{width:49px;height:49px;flex:0 0 49px;border-radius:15px;background:linear-gradient(135deg,#E9E2FF,#FBE1E8);display:grid;place-items:center;font-size:22px;color:#7967B7}
.md-tools-empty strong{display:block;color:var(--md-ink);font-size:14px;margin-bottom:4px}
.md-tools-empty p{margin:0;color:var(--md-muted);font-size:12px;line-height:1.5}
.md-quick-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
.md-quick{display:flex;align-items:center;gap:13px;padding:16px;background:#fff;border:1px solid var(--md-line);border-radius:15px;transition:transform .18s,border-color .18s,box-shadow .18s}
.md-quick:hover{transform:translateY(-2px);border-color:#E7C5D3;box-shadow:0 9px 22px rgba(48,42,74,.06)}
.md-quick-icon{width:40px;height:40px;flex:0 0 40px;border-radius:13px;display:grid;place-items:center;font-size:17px}
.md-quick:nth-child(1) .md-quick-icon{background:#FDE9ED;color:#C65F78}.md-quick:nth-child(2) .md-quick-icon{background:#E8F1FB;color:#5486B9}.md-quick:nth-child(3) .md-quick-icon{background:#EEEAFE;color:#7A68C4}.md-quick strong{display:block;font-size:13px;color:var(--md-ink)}.md-quick small{display:block;font-size:11px;color:var(--md-muted);margin-top:3px}
.md-activity{background:#fff;border:1px solid var(--md-line);border-radius:17px;padding:18px}
.md-activity-row{display:flex;align-items:center;gap:12px;padding:10px 0}
.md-activity-row+.md-activity-row{border-top:1px solid #F0EEF3}
.md-activity-icon{width:35px;height:35px;flex:0 0 35px;border-radius:11px;background:#F2EFFB;color:#806DBB;display:grid;place-items:center}
.md-activity-row strong{display:block;font-size:12px;color:var(--md-ink)}.md-activity-row small{display:block;color:var(--md-muted);font-size:11px;margin-top:3px}
.md-activity-empty{color:var(--md-muted);font-size:12px;padding:14px 0}
.member-dashboard footer{border:0;margin-top:27px;padding:0;color:#9692A2}
@media(max-width:1050px){.md-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.md-quick-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:850px){.member-dashboard .sidebar{position:relative;height:auto;padding:18px}.member-dashboard .sidebar .eyebrow{margin:18px 0 9px}.member-dashboard .sidebar nav{grid-template-columns:repeat(3,minmax(0,1fr))}.member-dashboard .logout{margin-top:14px}.member-dashboard .main-content{padding:24px 18px}}
@media(max-width:560px){.member-dashboard .sidebar nav{grid-template-columns:repeat(2,minmax(0,1fr))}.member-dashboard .topbar{flex-direction:row;align-items:center}.member-dashboard .topbar h1{font-size:25px}.md-top-actions .md-profile-chip span:last-child{display:none}.md-welcome{padding:23px 20px}.md-welcome-row{align-items:flex-start;flex-direction:column}.md-welcome-note{white-space:normal}.md-stats{gap:9px}.md-stat{padding:13px}.md-stat strong{font-size:23px}.md-stat span{font-size:11px}.md-quick-grid{grid-template-columns:1fr}.md-tools-empty{align-items:flex-start;padding:16px}.md-section-head{align-items:flex-start;flex-direction:column}}
</style>
</head>
<body class="member-dashboard">
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">MEMBER WORKSPACE</p>
  <nav aria-label="Member navigation">
    <a class="active" href="user-dashboard.php">Overview</a>
    <a href="#tools">My Tools</a>
    <a href="bulk-email.php">Bulk Email</a>
    <a href="my-audits.php">My Audits</a>
    <a href="member-messages.php">Messages</a>
    <a href="../audit/">Request Audit</a>
    <a href="account.php">My Profile</a>
  </nav>
  <form method="post" action="user-logout.php">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <button class="logout" type="submit">Log out</button>
  </form>
</aside>
<main class="main-content">
<header class="topbar">
  <div><p class="eyebrow">YOUR PRIVATE WORKSPACE</p><h1>Dashboard</h1></div>
  <div class="md-top-actions">
    <a class="md-icon-btn" href="member-messages.php" aria-label="Messages">✉</a>
    <a class="md-profile-chip" href="account.php"><span class="md-avatar"><?php if ($avatar !== ''): ?><img src="<?= h($avatar) ?>" alt=""><?php else: ?><?= h(strtoupper(substr((string)($current['name'] ?? 'U'),0,1))) ?><?php endif; ?></span><span><?= h((string)($current['name'] ?? 'Member')) ?></span></a>
  </div>
</header>

<section class="md-welcome">
  <div class="md-welcome-row">
    <div><p class="eyebrow">WELCOME BACK</p><h2>Hello, <?= h($firstName) ?>!</h2><p>Your tools, audits and support are gathered in one private place.</p></div>
    <div class="md-welcome-note">✦ &nbsp; Your personal Grabuild space</div>
  </div>
</section>

<section aria-label="Account overview">
  <div class="md-section-head"><div><h2>Your overview</h2><p>A quick look at your account activity.</p></div></div>
  <div class="md-stats">
    <div class="md-stat"><div class="md-stat-top"><span>Audit requests</span><span class="md-stat-icon pink">⌕</span></div><strong><?= count($myAudits) ?></strong><span>All your website reviews</span></div>
    <div class="md-stat"><div class="md-stat-top"><span>In progress</span><span class="md-stat-icon purple">◷</span></div><strong><?= $pendingAudits ?></strong><span>Awaiting completion</span></div>
    <div class="md-stat"><div class="md-stat-top"><span>Messages</span><span class="md-stat-icon blue">✉</span></div><strong><?= count($myMessages) ?></strong><span>Your support conversations</span></div>
    <div class="md-stat"><div class="md-stat-top"><span>Account status</span><span class="md-stat-icon green">✓</span></div><strong style="font-size:20px">Active</strong><span><?= h(ucfirst($role)) ?> account</span></div>
  </div>
</section>

<section id="tools">
  <div class="md-section-head"><div><h2>Your tools</h2><p>Free and premium tools assigned to your account.</p></div><span class="md-tools-label">TOOLS LIBRARY</span></div>
  <div class="md-tools-panel">
    <div class="md-tools-head"><h3>Tools available to you</h3><span class="md-tools-label">PERSONAL ACCESS</span></div>
    <a class="md-quick" href="bulk-email.php"><span class="md-quick-icon">✉</span><span><strong>Bulk Email</strong><small>5 starter email credits included</small></span></a>
  </div>
</section>

<section>
  <div class="md-section-head"><div><h2>Quick access</h2><p>Jump straight to the things you use most.</p></div></div>
  <div class="md-quick-grid">
    <a class="md-quick" href="bulk-email.php"><span class="md-quick-icon">✉</span><span><strong>Bulk Email</strong><small>Create and manage email campaigns</small></span></a>
    <a class="md-quick" href="my-audits.php"><span class="md-quick-icon">⌕</span><span><strong>My Audits</strong><small>Track your website reviews</small></span></a>
    <a class="md-quick" href="member-messages.php"><span class="md-quick-icon">✉</span><span><strong>Messages</strong><small>Contact Grabuild support</small></span></a>
    <a class="md-quick" href="account.php"><span class="md-quick-icon">◉</span><span><strong>My Profile</strong><small>Manage your personal details</small></span></a>
  </div>
</section>

<section>
  <div class="md-section-head"><div><h2>Recent activity</h2><p>Your latest audit requests.</p></div></div>
  <div class="md-activity">
  <?php if (!$myAudits): ?>
    <div class="md-activity-empty">No audit activity yet. When you request an audit, its progress will appear here.</div>
  <?php else: ?>
    <?php foreach (array_slice(array_reverse($myAudits),0,3) as $audit): ?>
      <div class="md-activity-row"><span class="md-activity-icon">⌕</span><span><strong><?= h((string)($audit['website'] ?? 'Website audit')) ?></strong><small><?= h((string)($audit['status'] ?? 'Pending')) ?> · <?= h(substr((string)($audit['created_at'] ?? ''),0,10)) ?></small></span></div>
    <?php endforeach; ?>
  <?php endif; ?>
  </div>
</section>
<footer>Grabuild Member Workspace · Private account area</footer>
</main>
</div>
</body>
</html>
