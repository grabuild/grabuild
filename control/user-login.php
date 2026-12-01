<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/security.php';
if (!empty($_SESSION['user_id'])) { header('Location: user-dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { grabuild_security_event('Member login rejected: invalid CSRF token', 'high', (string)($_POST['identifier'] ?? ''), 'Login form token validation failed'); $error = 'Your session expired. Please try again.'; }
    else {
        $identifier = trim((string)($_POST['identifier'] ?? ''));
        $identifierEmail = strtolower($identifier);
        $password = (string)($_POST['password'] ?? '');
        $users = read_json('users.json', []);
        $found = null;
        foreach ($users as $user) {
            $matchesEmail = strtolower((string)($user['email'] ?? '')) === $identifierEmail;
            $matchesUsername = strtolower((string)($user['username'] ?? '')) === strtolower($identifier);
            if ($matchesEmail || $matchesUsername) { $found = $user; break; }
        }
        if ($found && ($found['status'] ?? 'active') === 'active' && password_verify($password, (string)($found['password_hash'] ?? ''))) {
            grabuild_security_event('Member login successful', 'low', (string)$found['email'], 'Member authenticated');
            session_regenerate_id(true);
            $_SESSION['user_id'] = (string)$found['id'];
            $_SESSION['user_email'] = (string)$found['email'];
            $_SESSION['user_name'] = (string)$found['name'];
            unset($_SESSION['csrf']);
            header('Location: user-dashboard.php');
            exit;
        }
        grabuild_security_event('Member login failed', 'medium', $identifier, 'Incorrect credentials or unavailable account');
        usleep(350000);
        $error = 'Email or password is incorrect, or the account is unavailable.';
    }
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Member Login | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261201"></head>
<body class="auth-page"><main class="auth-card"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MEMBER ACCOUNT</p><h1>Welcome back</h1><p class="muted">Sign in to your Grabuild account.</p>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><label>Email address or User ID</label><input type="text" name="identifier" required autocomplete="username" value="<?= h((string)($_POST['identifier'] ?? '')) ?>" placeholder="Enter your email or User ID"><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button type="submit">Sign in</button></form>
<p class="small muted"><a class="text-link" href="account-recovery.php">Forgot User ID or password?</a></p><p class="small muted">New here? <a class="text-link" href="register.php">Create an account</a></p></main></body></html>
