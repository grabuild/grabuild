<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$posts = read_json('posts.json', []);
$users = read_json('users.json', []);
$audits = read_json('audits.json', []);
$messages = read_json('messages.json', []);

$publishedPosts = count(array_filter($posts, fn($post) => !empty($post['published'])));
$pendingAudits = count(array_filter($audits, fn($audit) => ($audit['status'] ?? '') !== 'report_ready'));
$threads = [];
foreach ($messages as $message) {
    $threads[(string)($message['thread_id'] ?? '')] = true;
}
$adminEmail = (string)($_SESSION['admin_email'] ?? 'Administrator');
$draftPosts = count($posts) - $publishedPosts;
$receivedAudits = count(array_filter($audits, fn($audit) => ($audit['status'] ?? '') === 'received'));
$inReviewAudits = count(array_filter($audits, fn($audit) => ($audit['status'] ?? '') === 'in_review'));
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Dashboard | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261206-nav">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">CONTROL PANEL</p>
  <nav>
    <a class="active" href="dashboard.php">Overview</a>
    <a href="blog.php">Blog Management</a>
    <a href="users.php">Users & Clients</a>
    <a href="audits.php">Website Audits</a>
    <a href="messages.php">Messages & Files</a>
    <a href="security.php">Security Monitor</a>
    <a href="acquisition.php">Client Acquisition</a>
    <a href="research.php">Website Research</a>
  </nav>
  <form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <button class="logout" type="submit">Log out</button>
  </form>
</aside>
<main class="main-content">
  <header class="topbar">
    <div><p class="eyebrow">GRABUILD CONTROL</p><h1>Dashboard</h1></div>
    <span class="admin-pill"><?= h($adminEmail) ?></span>
  </header>

  <section class="dashboard-summary"><div><p class="eyebrow">WORKSPACE OVERVIEW</p><h2>Everything at a glance</h2><p class="muted">A quick view of your content, members and incoming audit work.</p></div><a class="primary-link" href="blog.php">Write an article <span>↗</span></a></section>
  <section class="dashboard-stats" aria-label="Website statistics">
    <article class="dashboard-stat"><span class="stat-icon">✎</span><div><small>Articles</small><strong><?= count($posts) ?></strong><em><?= $publishedPosts ?> published · <?= $draftPosts ?> drafts</em></div></article>
    <article class="dashboard-stat"><span class="stat-icon">◎</span><div><small>Members</small><strong><?= count($users) ?></strong><em>Registered accounts</em></div></article>
    <article class="dashboard-stat"><span class="stat-icon">⌕</span><div><small>Audit requests</small><strong><?= count($audits) ?></strong><em><?= $receivedAudits ?> new · <?= $inReviewAudits ?> in review</em></div></article>
    <article class="dashboard-stat"><span class="stat-icon">✉</span><div><small>Conversations</small><strong><?= count($threads) ?></strong><em>Member message threads</em></div></article>
  </section>
  <section class="welcome">
    <p class="eyebrow">QUICK ACCESS</p>
    <h2>Manage your website with clarity.</h2>
    <p class="muted">Choose a workspace below to manage content, members, audit requests or client conversations.</p>
  </section>

  <section class="module-grid" aria-label="Control panel overview">
    <a class="module module-link" href="blog.php">
      <span class="module-icon">B</span><h3>Blog Management</h3>
      <p>Create, edit, optimise and publish website articles.</p>
      <span class="status">Open article editor →</span>
    </a>
    <a class="module module-link" href="users.php">
      <span class="module-icon">U</span><h3>Users & Clients</h3>
      <p>Review registrations, client roles and account access.</p>
      <span class="status">Manage member access →</span>
    </a>
    <a class="module module-link" href="audits.php">
      <span class="module-icon">A</span><h3>Website Audits</h3>
      <p>Review audit requests, update progress and deliver PDF reports.</p>
      <span class="status">Review audit submissions →</span>
    </a>
    <a class="module module-link" href="messages.php">
      <span class="module-icon">M</span><h3>Messages & Files</h3>
      <p>Read member messages, reply and access shared documents.</p>
      <span class="status">Open conversations →</span>
    </a>
  </section>

  <section class="module-grid" aria-label="NOVA infrastructure"><a class="module module-link" href="nova-system-check.php"><span class="module-icon">N</span><h3>NOVA Server Check</h3><p>Check PHP limits, available extensions and hosting indicators before installing a local AI model.</p><span class="status">Check server capability →</span></a><a class="module module-link" href="nova-engine-status.php"><span class="module-icon">AI</span><h3>NOVA Engine Status</h3><p>Check whether the private local AI runtime and model are available.</p><span class="status">Check local AI engine →</span></a></section>

  <section class="module-grid" aria-label="Security monitoring"><a class="module module-link" href="security.php"><span class="module-icon">S</span><h3>Security Monitor</h3><p>Review unusual login attempts and other recorded security events.</p><span class="status">Open security monitor →</span></a></section>
  <section class="module-grid" aria-label="Client acquisition and research"><a class="module module-link" href="acquisition.php"><span class="module-icon">C</span><h3>Client Acquisition</h3><p>Manage business leads, outreach emails, follow-ups, replies and free SEO audits.</p><span class="status">Open client acquisition →</span></a><a class="module module-link" href="research.php"><span class="module-icon">R</span><h3>Website Research</h3><p>Collect website, SEO, technology, business, content and performance information.</p><span class="status">Open research workspace →</span></a></section>
  <footer>Grabuild Control Panel · Secure administration</footer>
</main>
</div>
<script src="assets/sidebar.js?v=20261209-icons" defer></script></body>
</html>
