<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (empty($_SESSION['user_id'])) { header('Location: user-login.php'); exit; }
$users = read_json('users.json', []);
$me = null;
foreach ($users as $u) if (($u['id'] ?? '') === $_SESSION['user_id']) { $me = $u; break; }
if (!$me || ($me['status'] ?? 'active') !== 'active') { unset($_SESSION['user_id']); header('Location: user-login.php'); exit; }
$messages = read_json('messages.json', []);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Please try again.';
    else {
        $body = trim((string)($_POST['body'] ?? ''));
        $attachment = null;
        if (!empty($_FILES['attachment']['name'])) {
            $file = $_FILES['attachment'];
            $allowed = ['pdf'=>'application/pdf','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','doc'=>'application/msword','docx'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) $error = 'The file could not be uploaded.';
            elseif (($file['size'] ?? 0) > 5 * 1024 * 1024) $error = 'Maximum file size is 5 MB.';
            elseif (!isset($allowed[$ext])) $error = 'Allowed files: PDF, JPG, PNG, DOC and DOCX.';
            else {
                $mime = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : $allowed[$ext];
                if ($mime !== $allowed[$ext]) $error = 'The file type could not be verified.';
                else {
                    $uploadDir = $PRIVATE_DIR . '/uploads';
                    if (!is_dir($uploadDir)) @mkdir($uploadDir, 0700, true);
                    $stored = bin2hex(random_bytes(20)) . '.' . $ext;
                    if (!is_dir($uploadDir) || !move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $stored)) $error = 'Could not securely save the uploaded file.';
                    else { @chmod($uploadDir . '/' . $stored, 0600); $attachment = ['stored'=>$stored,'name'=>basename((string)$file['name']),'mime'=>$mime,'size'=>(int)$file['size']]; }
                }
            }
        }
        if (!$error && $body === '' && !$attachment) $error = 'Write a message or attach a file.';
        if (!$error && strlen($body) > 5000) $error = 'Message must be 5,000 characters or fewer.';
        if (!$error) {
            $messages[] = ['id'=>bin2hex(random_bytes(16)),'thread_id'=>(string)($_POST['thread_id'] ?? bin2hex(random_bytes(12))),'user_id'=>(string)$me['id'],'sender'=>'user','body'=>$body,'attachment'=>$attachment,'created_at'=>gmdate('c')];
            if (write_json('messages.json', $messages)) { header('Location: member-messages.php'); exit; }
            $error = 'Could not save your message.';
        }
    }
}
$myMessages = array_values(array_filter($messages, fn($m) => ($m['user_id'] ?? '') === $me['id']));
usort($myMessages, fn($a,$b) => strcmp((string)($a['created_at']??''),(string)($b['created_at']??'')));
$threadId = $myMessages ? (string)$myMessages[0]['thread_id'] : '';
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Messages | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261201"></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MY ACCOUNT</p><nav><a href="user-dashboard.php">Overview</a><a class="active" href="member-messages.php">Messages</a><a href="user-dashboard.php#audits">My Audits</a><a href="user-dashboard.php#profile">Account Details</a></nav><form method="post" action="user-logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside><main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT SUPPORT</p><h1>Messages</h1></div><span class="admin-pill"><?= h(ucfirst((string)($me['role'] ?? 'user'))) ?></span></header>
<section class="posts-panel message-panel"><p class="eyebrow">YOUR CONVERSATION</p><h2>Contact Shuvro</h2><p class="muted">Send a message or attach a document. Maximum attachment size: 5 MB.</p><?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<div class="conversation"><?php if (!$myMessages): ?><p class="muted">No messages yet. Send your first message below.</p><?php else: foreach ($myMessages as $m): ?><article class="message-bubble <?= ($m['sender']??'') === 'admin' ? 'from-admin' : 'from-user' ?>"><small><?= ($m['sender']??'') === 'admin' ? 'Grabuild' : 'You' ?> · <?= h(substr((string)($m['created_at']??''),0,16)) ?></small><?php if (!empty($m['body'])): ?><p><?= nl2br(h((string)$m['body'])) ?></p><?php endif; ?><?php if (!empty($m['attachment']['stored'])): ?><a class="text-link" href="message-download.php?id=<?= rawurlencode((string)$m['id']) ?>">Attachment: <?= h((string)$m['attachment']['name']) ?></a><?php endif; ?></article><?php endforeach; endif; ?></div>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="thread_id" value="<?= h($threadId ?: bin2hex(random_bytes(12))) ?>"><label>Your message</label><textarea name="body" maxlength="5000" placeholder="How can I help?" rows="5"></textarea><label>Attach a file (optional)</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"><button type="submit">Send message</button></form></section><footer>Grabuild Member Area</footer></main></div></body></html>
