<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/security.php';

if (is_admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}
$admin = admin_record();
if (!$admin) {
    header('Location: setup.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        grabuild_security_event('Admin login rejected: invalid CSRF token', 'high', (string)($_POST['email'] ?? ''), 'Login form token validation failed');
        $error = 'Your session expired. Please try again.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $storedEmail = strtolower((string)($admin['email'] ?? ''));
        $hash = (string)($admin['password_hash'] ?? '');
        if ($email !== '' && hash_equals($storedEmail, $email) && $hash !== '' && password_verify($password, $hash)) {
            grabuild_security_event('Admin login successful', 'low', $storedEmail, 'Administrator authenticated');
            session_regenerate_id(true);
            $_SESSION['admin_id'] = 'primary-admin';
            $_SESSION['admin_email'] = $storedEmail;
            unset($_SESSION['csrf']);
            header('Location: dashboard.php');
            exit;
        }
        grabuild_security_event('Admin login failed', 'high', $email, 'Incorrect admin credentials');
        usleep(350000);
        $error = 'Email or password is incorrect.';
    }
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Admin Login | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261201">
</head>
<body class="auth-page">
<main class="auth-card">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">CONTROL PANEL</p>
  <h1>Admin Login</h1>
  <p class="muted">Sign in to manage your website.</p>
  <?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>Email address</label>
    <input type="email" name="email" required autocomplete="username">
    <label>Password</label>
    <input type="password" name="password" required autocomplete="current-password">
    <button type="submit">Sign in</button>
  </form>
  <p class="small muted">Protected administration area</p>
</main>
</body></html>
