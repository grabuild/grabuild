<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (empty($_SESSION['user_id'])) { header('Location: user-login.php'); exit; }
$users = read_json('users.json', []);
$current = null;
foreach ($users as $user) if (($user['id'] ?? '') === $_SESSION['user_id']) { $current = $user; break; }
if (!$current || ($current['status'] ?? 'active') !== 'active') {
    unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name']);
    header('Location: user-login.php');
    exit;
}
$_SESSION['user_name'] = (string)$current['name'];
$_SESSION['user_email'] = (string)$current['email'];
$role = (string)($current['role'] ?? 'user');
$myAudits = array_values(array_filter(read_json('audits.json', []), static fn($a) => strtolower((string)($a['email'] ?? '')) === strtolower((string)$current['email'])));
$myMessages = array_values(array_filter(read_json('messages.json', []), static fn($m) => ($m['user_id'] ?? '') === $current['id']));
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>My Dashboard | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261201">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">MY ACCOUNT</p>
  <nav>
    <a class="active" href="user-dashboard.php">Overview</a>
    <a href="my-audits.php">My Audits</a>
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
<header class="topbar"><div><p class="eyebrow">MEMBER AREA</p><h1>My Dashboard</h1></div><span class="admin-pill"><?= h(ucfirst($role)) ?> Account</span></header>
<section class="welcome">
  <p class="eyebrow">WELCOME</p>
  <h2>Hello, <?= h((string)$current['name']) ?>.</h2>
  <p class="muted">Your Grabuild account, audit history and support messages are available here.</p>
</section>
<div class="module-grid">
  <a class="module module-link" href="my-audits.php"><span class="module-icon">A</span><h3>My Audits</h3><p>View your website audit requests and their progress.</p><span class="status"><?= count($myAudits) ?> audit requests</span></a>
  <a class="module module-link" href="member-messages.php"><span class="module-icon">M</span><h3>Messages</h3><p>Contact Grabuild and exchange documents securely.</p><span class="status"><?= count($myMessages) ?> messages</span></a>
  <a class="module module-link" href="../audit/"><span class="module-icon">+</span><h3>Request Free Audit</h3><p>Request a technical, on-page or local SEO review.</p><span class="status">Open audit form</span></a>
  <a class="module module-link" href="account.php"><span class="module-icon">P</span><h3>Account Details</h3><p>Update your name, email address and password.</p><span class="status">Manage account</span></a>
</div>
<footer>Grabuild Member Dashboard</footer>
</main>
</div>
</body>
</html>
