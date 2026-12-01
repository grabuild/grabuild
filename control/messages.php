<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$messages = read_json('messages.json', []);
$users = read_json('users.json', []);
$error = '';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Reload and try again.';
    else {
        $thread = (string)($_POST['thread_id'] ?? '');
        $body = trim((string)($_POST['body'] ?? ''));
        $owner = '';
        foreach ($messages as $m) if (($m['thread_id'] ?? '') === $thread) { $owner = (string)($m['user_id'] ?? ''); break; }
        if ($thread === '' || $owner === '' || $body === '' || strlen($body) > 5000) $error = 'Enter a reply for a valid conversation (maximum 5,000 characters).';
        else {
            $messages[] = ['id'=>bin2hex(random_bytes(16)),'thread_id'=>$thread,'user_id'=>$owner,'sender'=>'admin','body'=>$body,'attachment'=>null,'created_at'=>gmdate('c')];
            if (write_json('messages.json', $messages)) { $notice = 'Reply sent to the member dashboard.'; }
            else $error = 'Could not save the reply.';
        }
    }
}
$threads = [];
foreach ($messages as $m) $threads[(string)$m['thread_id']][] = $m;
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Messages & Files | Grabuild</title><link rel="stylesheet" href="assets/style.css"></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">ADMIN PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a class="active" href="messages.php">Messages & Files</a><a href="dashboard.php#audits">Website Audits</a><a href="dashboard.php#settings">Settings</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside><main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT COMMUNICATION</p><h1>Messages & Files</h1></div><span class="admin-pill"><?= count($threads) ?> conversations</span></header><?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<?php if (!$threads): ?><section class="posts-panel"><p class="muted">No member messages yet.</p></section><?php else: foreach (array_reverse($threads, true) as $tid=>$items): $first=$items[0]; $member=null; foreach($users as $u) if(($u['id']??'')===($first['user_id']??'')){$member=$u;break;} ?><section class="posts-panel message-panel"><p class="eyebrow">CONVERSATION</p><h2><?= h((string)($member['name'] ?? 'Member')) ?></h2><p class="muted"><?= h((string)($member['email'] ?? 'Account unavailable')) ?> · <?= h(ucfirst((string)($member['role'] ?? 'user'))) ?></p><div class="conversation"><?php foreach($items as $m): ?><article class="message-bubble <?= ($m['sender']??'') === 'admin' ? 'from-admin' : 'from-user' ?>"><small><?= ($m['sender']??'') === 'admin' ? 'You (Admin)' : 'Member' ?> · <?= h(substr((string)($m['created_at']??''),0,16)) ?></small><?php if(!empty($m['body'])): ?><p><?= nl2br(h((string)$m['body'])) ?></p><?php endif; ?><?php if(!empty($m['attachment']['stored'])): ?><a class="text-link" href="message-download.php?id=<?= rawurlencode((string)$m['id']) ?>">Download: <?= h((string)$m['attachment']['name']) ?></a><?php endif; ?></article><?php endforeach; ?></div><form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="thread_id" value="<?= h((string)$tid) ?>"><label>Reply</label><textarea name="body" rows="3" maxlength="5000" required placeholder="Write your reply..."></textarea><button type="submit">Send reply</button></form></section><?php endforeach; endif; ?><footer>Grabuild Admin · Messages</footer></main></div></body></html>
