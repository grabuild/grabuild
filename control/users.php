<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$users = read_json('users.json', []);
$audits = read_json('audits.json', []);
$messages = read_json('messages.json', []);
$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please reload and try again.';
    } else {
        $id = trim((string)($_POST['user_id'] ?? ''));
        $action = (string)($_POST['action'] ?? '');
        $index = null;
        foreach ($users as $i => $u) {
            if (hash_equals((string)($u['id'] ?? ''), $id)) { $index = $i; break; }
        }

        if ($index === null) {
            $error = 'The selected account could not be found.';
        } elseif ($action === 'save_account') {
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $role = (string)($_POST['role'] ?? 'user');
            $status = (string)($_POST['status'] ?? 'active');
            $newPassword = (string)($_POST['new_password'] ?? '');
            if ($name === '' || strlen($name) > 100) $error = 'Enter a valid name (up to 100 characters).';
            elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $error = 'Enter a valid email address.';
            elseif (!in_array($role, ['user','client'], true)) $error = 'Invalid account type.';
            elseif (!in_array($status, ['active','suspended'], true)) $error = 'Invalid account status.';
            elseif ($newPassword !== '' && strlen($newPassword) < 12) $error = 'New password must contain at least 12 characters.';
            else {
                foreach ($users as $j => $other) {
                    if ($j !== $index && strtolower((string)($other['email'] ?? '')) === $email) {
                        $error = 'That email address is already used by another account.';
                        break;
                    }
                }
            }
            if ($error === '') {
                $users[$index]['name'] = $name;
                $previousEmail = strtolower((string)($users[$index]['email'] ?? ''));
                if ($previousEmail !== '' && $previousEmail !== $email) {
                    $history = is_array($users[$index]['email_history'] ?? null) ? $users[$index]['email_history'] : [];
                    if (!in_array($previousEmail, $history, true)) $history[] = $previousEmail;
                    $users[$index]['email_history'] = $history;
                }
                $users[$index]['email'] = $email;
                $users[$index]['role'] = $role;
                $users[$index]['status'] = $status;
                $users[$index]['website_approved'] = (($_POST['website_approved'] ?? '0') === '1');
                if ($newPassword !== '') $users[$index]['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
                if (write_json('users.json', $users)) {
                    $notice = $newPassword !== '' ? 'Account updated and password reset successfully.' : 'Account updated successfully.';
                } else $error = 'Could not save the account changes.';
            }
        } else {
            $error = 'Unknown account action.';
        }
    }
}

$csrf = csrf_token();
$searchableUsers = array_reverse($users);
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Users & Clients | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261206-nav">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
<a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p>
<nav aria-label="Admin navigation">
<a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a>
<a class="active" href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a>
<a href="research.php">Website Research</a>
  </nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">SUPER ADMIN · ACCOUNT CONTROL</p><h1>Users & Clients</h1><p class="muted topbar-subtitle">Manage account details, access, roles and password resets.</p></div><span class="admin-pill"><?= count($users) ?> registered</span></header>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>

<div class="user-control-stats">
<div class="user-control-stat stat-blue"><span>Total accounts</span><strong><?= count($users) ?></strong></div>
<div class="user-control-stat stat-green"><span>Active accounts</span><strong><?= count(array_filter($users, fn($u) => ($u['status'] ?? 'active') === 'active')) ?></strong></div>
<div class="user-control-stat stat-orange"><span>Suspended accounts</span><strong><?= count(array_filter($users, fn($u) => ($u['status'] ?? 'active') === 'suspended')) ?></strong></div>
<div class="user-control-stat stat-purple"><span>Client accounts</span><strong><?= count(array_filter($users, fn($u) => ($u['role'] ?? 'user') === 'client')) ?></strong></div>
</div>

<section class="posts-panel user-list-panel">
<div class="user-list-heading"><div><p class="eyebrow">ACCOUNT DIRECTORY</p><h2>Every registered account</h2></div><input type="search" id="user-search" placeholder="Search name, User ID or email..." aria-label="Search accounts"></div>
<p class="muted user-admin-intro">Open an account to edit its details. You can reset a password by setting a new one; existing passwords are never displayed. Suspended members cannot sign in.</p>
<?php if (!$searchableUsers): ?>
<div class="empty-state"><span class="empty-icon">♙</span><strong>No accounts yet</strong><p>Registered users and clients will appear here.</p></div>
<?php else: ?>
<div class="user-admin-list user-control-list">
<?php foreach ($searchableUsers as $u):
$uid = (string)($u['id'] ?? '');
$email = strtolower((string)($u['email'] ?? ''));
$emailHistory = array_merge([$email], is_array($u['email_history'] ?? null) ? $u['email_history'] : []);
$userAudits = count(array_filter($audits, static fn($a) => in_array(strtolower((string)($a['email'] ?? '')), $emailHistory, true)));
$userMessages = count(array_filter($messages, static fn($m) => (string)($m['user_id'] ?? '') === $uid));
$role = (string)($u['role'] ?? 'user');
$status = (string)($u['status'] ?? 'active');
?>
<details class="user-control-card" data-search="<?= h(strtolower((string)($u['name'] ?? '').' '.(string)($u['username'] ?? '').' '.$email)) ?>">
<summary>
<span class="user-avatar"><?= h(strtoupper(substr((string)($u['name'] ?? 'U'),0,1))) ?></span>
<span class="user-summary-main"><strong><?= h((string)($u['name'] ?? 'Unnamed account')) ?></strong><small><?= h($email) ?></small></span>
<span class="user-summary-tags"><em class="role-tag role-<?= h($role) ?>"><?= h(ucfirst($role)) ?></em><em class="account-tag account-<?= h($status) ?>"><?= h(ucfirst($status)) ?></em></span>
<span class="user-summary-arrow">⌄</span>
</summary>
<div class="user-control-body">
<div class="user-activity-row">
<div><small>User ID</small><strong><?= h((string)($u['username'] ?? 'Not recorded')) ?></strong></div>
<div><small>Registration country</small><strong><?= h((string)($u['registration_country'] ?? 'Not recorded')) ?><?= !empty($u['registration_country_code']) ? ' (' . h((string)$u['registration_country_code']) . ')' : '' ?></strong></div>
<div><small>Joined</small><strong><?= h(substr((string)($u['created_at'] ?? 'Not recorded'),0,10)) ?></strong></div>
<div><small>Audit requests</small><strong><?= $userAudits ?></strong></div>
<div><small>Messages</small><strong><?= $userMessages ?></strong></div>
</div>
<form method="post" class="user-edit-form">
<input type="hidden" name="csrf" value="<?= h($csrf) ?>">
<input type="hidden" name="action" value="save_account">
<input type="hidden" name="user_id" value="<?= h($uid) ?>">
<div class="user-edit-grid">
<div><label>Name</label><input name="name" maxlength="100" required value="<?= h((string)($u['name'] ?? '')) ?>"></div>
<div><label>Email address</label><input type="email" name="email" maxlength="190" required value="<?= h($email) ?>"></div>
<div><label>Account type</label><select name="role"><option value="user" <?= $role === 'user' ? 'selected' : '' ?>>User</option><option value="client" <?= $role === 'client' ? 'selected' : '' ?>>Client</option></select></div>
<div><label>Account status</label><select name="status"><option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active — can sign in</option><option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended — sign-in blocked</option></select></div>
<div><label>Website backlink</label><select name="website_approved"><option value="0" <?= empty($u['website_approved']) ? 'selected' : '' ?>>Pending approval</option><option value="1" <?= !empty($u['website_approved']) ? 'selected' : '' ?>>Approved</option></select><small><?= h((string)($u['website'] ?? 'No website added')) ?></small></div>
<div class="password-reset-field"><label>Set a new password (optional)</label><input type="password" name="new_password" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current password"><small>At least 12 characters. The password is securely hashed before saving.</small></div>
</div>
<div class="user-edit-actions"><button type="submit">Save account changes</button><a href="audits.php">Manage audits</a><a href="messages.php">Open messages</a></div>
</form>
</div>
</details>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>
<footer>Grabuild Control Panel · Super Admin Account Management</footer>
</main>
</div>
<script>
(function(){
const search=document.getElementById('user-search');
if(!search)return;
const cards=[...document.querySelectorAll('.user-control-card')];
search.addEventListener('input',()=>{
 const q=search.value.trim().toLowerCase();
 cards.forEach(card=>{card.hidden=!card.dataset.search.includes(q);});
});
})();
</script>
<script src="assets/sidebar.js?v=20261209-icons" defer></script></body></html>