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
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>My Dashboard | Grabuild</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MY ACCOUNT</p><nav><a class="active" href="user-dashboard.php">Overview</a><a href="#tools">SEO Tools</a><a href="member-messages.php">Messages</a><a href="../audit/">Request Free Audit</a><a href="#audits">My Audits</a><a href="#profile">Account Details</a></nav><form method="post" action="user-logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">MEMBER AREA</p><h1>My Dashboard</h1></div><span class="admin-pill"><?= h(ucfirst($role)) ?> Account</span></header>
<section class="welcome"><p class="eyebrow">WELCOME</p><h2>Hello, <?= h((string)$current['name']) ?>.</h2><p class="muted">Your Grabuild account is ready. Your account tools and activity will appear here.</p></section>
<div class="module-grid"><article class="module" id="tools"><span class="module-icon">T</span><h3>SEO Tools</h3><p>Access member tools as they become available.</p><span class="status">Coming next</span></article><a class="module module-link" id="audits" href="../audit/"><span class="module-icon">A</span><h3>Free Website Audit</h3><p>Request a technical, on-page or local SEO review.</p><span class="status">Open audit page</span></a><article class="module" id="profile"><span class="module-icon">P</span><h3>Account Details</h3><p><?= h((string)$current['email']) ?></p><span class="status">Active</span></article></div>
<footer>Grabuild Member Dashboard</footer></main></div></body></html>
