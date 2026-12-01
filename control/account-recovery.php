<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$notice = '';
$error = '';
$users = read_json('users.json', []);
$tokenFromUrl = trim((string)($_GET['token'] ?? ''));
$resetUserIndex = null;

if ($tokenFromUrl !== '') {
    $tokenHash = hash('sha256', $tokenFromUrl);
    foreach ($users as $i => $u) {
        if (!empty($u['password_reset_hash']) &&
            hash_equals((string)$u['password_reset_hash'], $tokenHash) &&
            (int)($u['password_reset_expires'] ?? 0) >= time()) {
            $resetUserIndex = $i;
            break;
        }
    }
    if ($resetUserIndex === null) $error = 'This password reset link is invalid or has expired. Request a new link.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please reload and try again.';
    } elseif (($_POST['action'] ?? '') === 'reset_password') {
        $postedToken = trim((string)($_POST['token'] ?? ''));
        $postedHash = hash('sha256', $postedToken);
        $index = null;
        foreach ($users as $i => $u) {
            if (!empty($u['password_reset_hash']) &&
                hash_equals((string)$u['password_reset_hash'], $postedHash) &&
                (int)($u['password_reset_expires'] ?? 0) >= time()) {
                $index = $i;
                break;
            }
        }
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if ($index === null) $error = 'This password reset link is invalid or has expired. Request a new link.';
        elseif (strlen($password) < 8 || strlen($password) > 12) $error = 'Password must be 8–12 characters long.';
        elseif ($password !== $confirm) $error = 'The passwords do not match.';
        else {
            $users[$index]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            unset($users[$index]['password_reset_hash'], $users[$index]['password_reset_expires']);
            if (write_json('users.json', $users)) {
                $notice = 'Your password has been changed. You can now sign in.';
                $resetUserIndex = null;
                $tokenFromUrl = '';
            } else $error = 'Could not update your password. Please try again.';
        }
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $action = (string)($_POST['action'] ?? '');
        $memberIndex = null;
        foreach ($users as $i => $u) {
            if (strtolower((string)($u['email'] ?? '')) === $email) { $memberIndex = $i; break; }
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter the email address registered to your account.';
        } elseif ($memberIndex !== null && $action === 'recover_id') {
            $username = (string)($users[$memberIndex]['username'] ?? '');
            $subject = 'Your Grabuild User ID';
            $body = "Hello " . (string)($users[$memberIndex]['name'] ?? 'Member') . ",\n\nYour Grabuild User ID is: " . $username . "\n\nYou can sign in using this User ID or your registered email address.\n\nGrabuild";
            $headers = "From: Grabuild <support@grabuild.com>\r\nReply-To: support@grabuild.com\r\nContent-Type: text/plain; charset=UTF-8";
            if (@mail($email, $subject, $body, $headers)) $notice = 'If the email belongs to an account, the User ID has been sent.';
            else $error = 'The email could not be sent. Please contact support@grabuild.com.';
        } elseif ($memberIndex !== null && $action === 'request_reset') {
            $token = bin2hex(random_bytes(32));
            $users[$memberIndex]['password_reset_hash'] = hash('sha256', $token);
            $users[$memberIndex]['password_reset_expires'] = time() + 3600;
            if (write_json('users.json', $users)) {
                $link = 'https://grabuild.com/control/account-recovery.php?token=' . rawurlencode($token);
                $subject = 'Reset your Grabuild password';
                $body = "Hello " . (string)($users[$memberIndex]['name'] ?? 'Member') . ",\n\nUse this secure link to reset your password. It expires in 1 hour and can be used once:\n\n" . $link . "\n\nIf you did not request this, you can ignore this email.\n\nGrabuild";
                $headers = "From: Grabuild <support@grabuild.com>\r\nReply-To: support@grabuild.com\r\nContent-Type: text/plain; charset=UTF-8";
                if (@mail($email, $subject, $body, $headers)) $notice = 'If the email belongs to an account, a password reset link has been sent.';
                else $error = 'The email could not be sent. Please contact support@grabuild.com.';
            } else $error = 'Could not create a reset link. Please try again.';
        } else {
            // Use a neutral response to avoid revealing whether an email is registered.
            $notice = 'If the email belongs to an account, the requested instructions will be sent.';
        }
    }
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow,noarchive">
<titleAccountRecovery> </titleAccountRecovery>
<title>Account Recovery | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261201">
</head>
<body class="auth-page">
<main class="auth-card">
<a class="brand" href="../">GRABUILD<span>.</span></a>
<p class="eyebrow">MEMBER ACCOUNT</p>
<h1>Account recovery</h1>
<p class="muted">Recover your User ID or reset your password using your registered email address.</p>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<?php if ($resetUserIndex !== null): ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<input type="hidden" name="action" value="reset_password">
<input type="hidden" name="token" value="<?= h($tokenFromUrl) ?>">
<label>New password (8–12 characters)</label><input type="password" name="password" minlength="8" maxlength="12" required autocomplete="new-password">
<label>Confirm new password</label><input type="password" name="confirm_password" minlength="8" maxlength="12" required autocomplete="new-password">
<button type="submit">Reset password</button>
</form>
<?php elseif ($tokenFromUrl === '' || $notice !== ''): ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<label>Registered email address</label><input type="email" name="email" required autocomplete="email">
<button type="submit" name="action" value="recover_id">Email me my User ID</button>
<button type="submit" name="action" value="request_reset" class="secondary">Send password reset link</button>
</form>
<?php endif; ?>
<p class="small muted"><a class="text-link" href="user-login.php">Back to sign in</a></p>
</main>
</body></html>
