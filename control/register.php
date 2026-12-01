<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) { header('Location: user-dashboard.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Please try again.';
    else {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        $honeypot = trim((string)($_POST['website'] ?? ''));
        if ($honeypot !== '') $error = 'Unable to process registration.';
        elseif ($name === '' || strlen($name) > 100) $error = 'Enter your name (up to 100 characters).';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $error = 'Enter a valid email address.';
        elseif (strlen($password) < 12) $error = 'Your password must contain at least 12 characters.';
        elseif ($password !== $confirm) $error = 'The passwords do not match.';
        else {
            $users = read_json('users.json', []);
            $exists = false;
            foreach ($users as $user) if (strtolower((string)($user['email'] ?? '')) === $email) { $exists = true; break; }
            if ($exists) $error = 'An account with this email already exists. Please sign in.';
            else {
                $users[] = [
                    'id' => bin2hex(random_bytes(16)),
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => 'user',
                    'status' => 'active',
                    'created_at' => gmdate('c')
                ];
                if (write_json('users.json', $users)) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = end($users)['id'];
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = $name;
                    unset($_SESSION['csrf']);
                    header('Location: user-dashboard.php');
                    exit;
                }
                $error = 'Could not create your account. Please try again later.';
            }
        }
    }
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Create Account | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261201"></head>
<body class="auth-page"><main class="auth-card"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MEMBER ACCOUNT</p><h1>Create your account</h1><p class="muted">Register to access your Grabuild dashboard and account tools.</p>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<form method="post" autocomplete="on"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><div class="hp-field" aria-hidden="true"><label>Leave this field empty</label><input name="website" tabindex="-1" autocomplete="off"></div>
<label>Your name</label><input name="name" maxlength="100" required autocomplete="name" value="<?= h((string)($_POST['name'] ?? '')) ?>">
<label>Email address</label><input type="email" name="email" maxlength="190" required autocomplete="email" value="<?= h((string)($_POST['email'] ?? '')) ?>">
<label>Password (at least 12 characters)</label><input type="password" name="password" minlength="12" required autocomplete="new-password">
<label>Confirm password</label><input type="password" name="confirm_password" minlength="12" required autocomplete="new-password">
<button type="submit">Create account</button></form><p class="small muted">Already registered? <a class="text-link" href="user-login.php">Sign in</a></p></main></body></html>
