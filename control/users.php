<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$users = read_json('users.json', []);
$error = '';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Please reload and try again.';
    else {
        $id = (string)($_POST['user_id'] ?? '');
        $action = (string)($_POST['action'] ?? '');
        $changed = false;
        foreach ($users as &$user) {
            if (($user['id'] ?? '') !== $id) continue;
            if ($action === 'role') {
                $role = (string)($_POST['role'] ?? 'user');
                if (in_array($role, ['user','client'], true)) { $user['role'] = $role; $changed = true; }
            } elseif ($action === 'status') {
                $status = (string)($_POST['status'] ?? 'active');
                if (in_array($status, ['active','suspended'], true)) { $user['status'] = $status; $changed = true; }
            }
            break;
        }
        unset($user);
        if ($changed && write_json('users.json', $users)) $notice = 'User account updated.';
        elseif (!$changed) $error = 'No valid account change was selected.';
        else $error = 'Could not save the account update.';
    }
}
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Users & Clients | Grabuild</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">ADMIN PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a class="active" href="users.php">Users & Clients</a><a href="dashboard.php#audits">Website Audits</a><a href="dashboard.php#messages">Messages & Files</a><a href="dashboard.php#settings">Settings</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">ACCOUNT MANAGEMENT</p><h1>Users & Clients</h1></div><span class="admin-pill"><?= count($users) ?> registered</span></header>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<section class="posts-panel user-list-panel"><p class="eyebrow">REGISTERED ACCOUNTS</p><h2>Manage access</h2><p class="muted">Promote a member to Client to enable client portal features when that module is released.</p>
<?php if (!$users): ?><p class="muted">No users have registered yet.</p><?php else: ?><div class="user-admin-list"><?php foreach (array_reverse($users) as $u): ?><article class="user-admin-item"><div class="user-admin-info"><strong><?= h((string)($u['name'] ?? '')) ?></strong><span><?= h((string)($u['email'] ?? '')) ?></span><small>Joined <?= h(substr((string)($u['created_at'] ?? ''),0,10)) ?></small></div><div class="user-admin-actions"><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= h((string)$u['id']) ?>"><input type="hidden" name="action" value="role"><select name="role"><option value="user" <?= ($u['role'] ?? 'user') === 'user' ? 'selected' : '' ?>>User</option><option value="client" <?= ($u['role'] ?? '') === 'client' ? 'selected' : '' ?>>Client</option></select><button type="submit">Save role</button></form><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="user_id" value="<?= h((string)$u['id']) ?>"><input type="hidden" name="action" value="status"><select name="status"><option value="active" <?= ($u['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option><option value="suspended" <?= ($u['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option></select><button type="submit">Update</button></form></div></article><?php endforeach; ?></div><?php endif; ?></section><footer>Grabuild Admin · User management</footer></main></div></body></html>
