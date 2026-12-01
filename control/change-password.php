<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (empty($_SESSION['user_id'])) { header('Location: user-login.php'); exit; }
$users = read_json('users.json', []);
$idx = null;
foreach ($users as $i => $u) {
    if (($u['id'] ?? '') === $_SESSION['user_id']) { $idx = $i; break; }
}
if ($idx === null || ($users[$idx]['status'] ?? 'active') !== 'active') {
    unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name']);
    header('Location: user-login.php'); exit;
}
$error = '';
$notice = isset($_GET['updated']) ? 'Your password has been changed.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please reload and try again.';
    } else {
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        if (!password_verify($currentPassword, (string)($users[$idx]['password_hash'] ?? ''))) {
            $error = 'Your current password is incorrect.';
        } elseif (strlen($newPassword) < 8 || strlen($newPassword) > 12) {
            $error = 'Your new password must be 8–12 characters.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'The new passwords do not match.';
        } else {
            $users[$idx]['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            if (write_json('users.json', $users)) {
                session_regenerate_id(true);
                header('Location: change-password.php?updated=1'); exit;
            }
            $error = 'Could not update your password. Please try again.';
        }
    }
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title>Change Password | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261203">
<style>
.password-wrap{max-width:650px;margin:25px auto;background:#fff;border:1px solid #eceaf0;border-radius:22px;padding:clamp(18px,3vw,32px);box-shadow:0 12px 35px #302a4a0b}
.password-wrap label{display:block;margin:16px 0 7px;font-weight:700;font-size:13px;color:#343348}.password-wrap input{width:100%;min-height:46px;border:1px solid #dedbe5;border-radius:11px;padding:11px 13px;font:inherit}.password-wrap button{margin-top:20px}.password-hint{font-size:12px;color:#77798b;line-height:1.6}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MY ACCOUNT</p><nav><a href="user-dashboard.php">Overview</a><a href="my-audits.php">My Audits</a><a href="member-messages.php">Messages</a><a href="../audit/">Request Free Audit</a><a href="account.php">My Profile</a><a class="active" href="change-password.php">Change Password</a></nav><form method="post" action="user-logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">ACCOUNT SECURITY</p><h1>Change Password</h1></div><a href="user-dashboard.php">Back to dashboard</a></header><section class="password-wrap"><h2>Update your password</h2><p class="password-hint">Enter your current password and choose a new password between 8 and 12 characters.</p>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password">
<label for="new_password">New password</label><input id="new_password" type="password" name="new_password" minlength="8" maxlength="12" required autocomplete="new-password">
<label for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" minlength="8" maxlength="12" required autocomplete="new-password">
<button type="submit">Update password</button></form></section></main></div></body></html>