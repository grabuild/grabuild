<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) { header('Location: user-dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Please try again.';
    else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $users = read_json('users.json', []);
        $found = null;
        foreach ($users as $user) if (strtolower((string)($user['email'] ?? '')) === $email) { $found = $user; break; }
        if ($found && ($found['status'] ?? 'active') === 'active' && password_verify($password, (string)($found['password_hash'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (string)$found['id'];
            $_SESSION['user_email'] = (string)$found['email'];
            $_SESSION['user_name'] = (string)$found['name'];
            unset($_SESSION['csrf']);
            header('Location: user-dashboard.php');
            exit;
        }
        usleep(350000);
        $error = 'Email or password is incorrect, or the account is unavailable.';
    }
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Member Login | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261201"></head>
<body class="auth-page"><main class="auth-card"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MEMBER ACCOUNT</p><h1>Welcome back</h1><p class="muted">Sign in to your Grabuild account.</p>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><label>Email address</label><input type="email" name="email" required autocomplete="username" value="<?= h((string)($_POST['email'] ?? '')) ?>"><label>Password</label><input type="password" name="password" required autocomplete="current-password"><button type="submit">Sign in</button></form>
<p class="small muted">New here? <a class="text-link" href="register.php">Create an account</a></p></main></body></html>
