<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

if (admin_record()) {
    header('Location: login.php');
    exit;
}
$configPath = data_file('config.php');
$setupConfig = is_file($configPath) ? require $configPath : null;
$setupKey = is_array($setupConfig) ? (string)($setupConfig['setup_key'] ?? '') : '';
$error = '';
$ready = $setupKey !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$ready) {
        $error = 'The private setup key has not been configured yet.';
    } elseif (!csrf_valid()) {
        $error = 'Your session expired. Please reload this page.';
    } else {
        $provided = (string)($_POST['setup_key'] ?? '');
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        if (!hash_equals($setupKey, $provided)) {
            $error = 'Setup key is incorrect.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } elseif (strlen($password) < 12) {
            $error = 'Use a password with at least 12 characters.';
        } else {
            $saved = write_json('admin.json', [
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'created_at' => gmdate('c')
            ]);
            if ($saved) {
                @unlink($configPath);
                session_regenerate_id(true);
                $_SESSION['admin_id'] = 'primary-admin';
                $_SESSION['admin_email'] = $email;
                unset($_SESSION['csrf']);
                header('Location: dashboard.php');
                exit;
            }
            $error = 'Could not save the admin account. Please check hosting permissions.';
        }
    }
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Initial Setup | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261201">
</head>
<body class="auth-page"><main class="auth-card">
<a class="brand" href="../">GRABUILD<span>.</span></a>
<p class="eyebrow">ONE-TIME SETUP</p><h1>Create Admin Account</h1>
<p class="muted">This setup page is available only before the first admin account is created.</p>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$ready): ?><div class="notice">Private setup configuration is not installed yet. We will configure this before deployment.</div><?php else: ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<label>Private setup key</label><input type="password" name="setup_key" required>
<label>Admin email</label><input type="email" name="email" required>
<label>New password (12+ characters)</label><input type="password" name="password" minlength="12" required autocomplete="new-password">
<button type="submit">Create admin account</button>
</form>
<?php endif; ?>
</main></body></html>
