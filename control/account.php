<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    header('Location: user-login.php');
    exit;
}

$users = read_json('users.json', []);
$currentIndex = null;
foreach ($users as $index => $user) {
    if (($user['id'] ?? '') === $_SESSION['user_id']) {
        $currentIndex = $index;
        break;
    }
}
if ($currentIndex === null || ($users[$currentIndex]['status'] ?? 'active') !== 'active') {
    unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name']);
    header('Location: user-login.php');
    exit;
}

$error = '';
$notice = isset($_GET['updated']) ? 'Your account details have been updated.' : '';
$current = $users[$currentIndex];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please reload and try again.';
    } else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPassword, (string)($current['password_hash'] ?? ''))) {
            $error = 'Your current password is incorrect.';
        } elseif ($name === '' || strlen($name) > 100) {
            $error = 'Enter your name (up to 100 characters).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $error = 'Enter a valid email address.';
        } else {
            foreach ($users as $i => $user) {
                if ($i !== $currentIndex && strtolower((string)($user['email'] ?? '')) === $email) {
                    $error = 'That email address is already connected to another account.';
                    break;
                }
            }
            if ($error === '' && $newPassword !== '') {
                if (strlen($newPassword) < 12) $error = 'Your new password must contain at least 12 characters.';
                elseif ($newPassword !== $confirmPassword) $error = 'The new passwords do not match.';
            }
            if ($error === '') {
                $users[$currentIndex]['name'] = $name;
                $users[$currentIndex]['email'] = $email;
                if ($newPassword !== '') {
                    $users[$currentIndex]['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
                }
                if (write_json('users.json', $users)) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (string)$users[$currentIndex]['id'];
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    header('Location: account.php?updated=1');
                    exit;
                }
                $error = 'Could not save your account changes. Please try again.';
            }
        }
    }
    $current = $users[$currentIndex];
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Account Details | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261201">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">MY ACCOUNT</p>
  <nav>
    <a href="user-dashboard.php">Overview</a>
    <a href="my-audits.php">My Audits</a>
    <a href="member-messages.php">Messages</a>
    <a href="../audit/">Request Free Audit</a>
    <a class="active" href="account.php">Account Details</a>
  </nav>
  <form method="post" action="user-logout.php">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <button class="logout" type="submit">Log out</button>
  </form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">PROFILE & SECURITY</p><h1>Account Details</h1></div><span class="admin-pill">Active account</span></header>
<section class="posts-panel" style="max-width:720px;margin-top:24px">
  <h2>Update your details</h2>
  <p class="muted">For security, enter your current password before saving changes. Leave the new password fields empty if you do not want to change it.</p>
  <?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>Your name</label>
    <input name="name" maxlength="100" required autocomplete="name" value="<?= h((string)$current['name']) ?>">
    <label>Email address</label>
    <input type="email" name="email" maxlength="190" required autocomplete="email" value="<?= h((string)$current['email']) ?>">
    <label>Current password</label>
    <input type="password" name="current_password" required autocomplete="current-password">
    <label>New password (optional, at least 12 characters)</label>
    <input type="password" name="new_password" minlength="12" autocomplete="new-password">
    <label>Confirm new password</label>
    <input type="password" name="confirm_password" minlength="12" autocomplete="new-password">
    <button type="submit">Save account details</button>
  </form>
</section>
<footer>Grabuild Member Area · Account Security</footer>
</main>
</div>
</body>
</html>
