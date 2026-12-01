<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Dashboard | Grabuild</title><link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
<a class="brand" href="../">GRABUILD<span>.</span></a>
<p class="eyebrow">ADMIN PANEL</p>
<nav>
<a class="active" href="dashboard.php">Overview</a>
<a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a>
<a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a>
<a href="#settings">Settings</a>
</nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">GRABUILD CONTROL</p><h1>Dashboard</h1></div><span class="admin-pill"><?= h((string)$_SESSION['admin_email']) ?></span></header>
<section class="welcome"><p class="eyebrow">WELCOME BACK</p><h2>Your website, one place.</h2><p class="muted">The new control panel foundation is ready. Modules will be activated step by step.</p></section>
<div class="module-grid">
<a class="module module-link" id="blog" href="blog.php"><span class="module-icon">B</span><h3>Blog Management</h3><p>Create, edit and optimise posts.</p><span class="status">Open module</span></a>
<a class="module module-link" id="users" href="users.php"><span class="module-icon">U</span><h3>Users & Clients</h3><p>Manage registrations and client access.</p><span class="status">Open module</span></a>
<a class="module module-link" id="audits" href="audits.php"><span class="module-icon">A</span><h3>Website Audits</h3><p>Review requests and deliver PDF reports.</p><span class="status">Open module</span></a>
<a class="module module-link" id="messages" href="messages.php"><span class="module-icon">M</span><h3>Messages & Files</h3><p>Read member messages and exchange documents.</p><span class="status">Open module</span></a>
<article class="module" id="settings"><span class="module-icon">S</span><h3>Settings</h3><p>Manage site and account settings.</p><span class="status">Planned</span></article>
</div>
<footer>Grabuild Admin · New CMS foundation</footer>
</main></div></body></html>
