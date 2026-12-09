<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$messages = read_json('messages.json', []);
$users = read_json('users.json', []);
$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Reload and try again.';
    } else {
        $thread = (string)($_POST['thread_id'] ?? '');
        $body = trim((string)($_POST['body'] ?? ''));
        $owner = '';
        foreach ($messages as $m) {
            if (($m['thread_id'] ?? '') === $thread) {
                $owner = (string)($m['user_id'] ?? '');
                break;
            }
        }

        if ($thread === '' || $owner === '') {
            $error = 'Conversation not found.';
        } elseif (strlen($body) > 5000) {
            $error = 'Message must be 5,000 characters or fewer.';
        } else {
            $attachment = null;
            if (isset($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['attachment'];
                $allowed = [
                    'pdf' => 'application/pdf',
                    'png' => 'image/png',
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'doc' => 'application/msword',
                    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
                ];
                $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));

                if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    $error = 'The file could not be uploaded.';
                } elseif (($file['size'] ?? 0) > 5 * 1024 * 1024) {
                    $error = 'Maximum attachment size is 5 MB.';
                } elseif (!isset($allowed[$ext])) {
                    $error = 'Allowed files: PDF, JPG, PNG, DOC and DOCX.';
                } else {
                    $mime = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : $allowed[$ext];
                    if ($mime !== $allowed[$ext]) {
                        $error = 'The file type could not be verified.';
                    } else {
                        $uploadDir = $PRIVATE_DIR . '/uploads';
                        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0700, true);
                        $stored = bin2hex(random_bytes(20)) . '.' . $ext;
                        if (!is_dir($uploadDir) || !move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $stored)) {
                            $error = 'Could not securely save the attachment.';
                        } else {
                            @chmod($uploadDir . '/' . $stored, 0600);
                            $attachment = [
                                'stored' => $stored,
                                'name' => basename((string)$file['name']),
                                'mime' => $mime,
                                'size' => (int)$file['size']
                            ];
                        }
                    }
                }
            }

            if (!$error && $body === '' && !$attachment) {
                $error = 'Write a reply or attach a file.';
            }

            if (!$error) {
                $messages[] = [
                    'id' => bin2hex(random_bytes(16)),
                    'thread_id' => $thread,
                    'user_id' => $owner,
                    'sender' => 'admin',
                    'body' => $body,
                    'attachment' => $attachment,
                    'created_at' => gmdate('c')
                ];
                if (write_json('messages.json', $messages)) {
                    $member = null;
                    foreach ($users as $u) {
                        if ((string)($u['id'] ?? '') === $owner) { $member = $u; break; }
                    }
                    if ($member && filter_var((string)($member['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
                        $subject = 'New message in your Grabuild account';
                        $bodyText = "Hello " . (string)($member['name'] ?? 'Member') . ",\n\nYou have received a new message from Grabuild. Sign in to your dashboard to read the message";
                        if ($attachment) $bodyText .= " and access the attached file";
                        $bodyText .= ".\n\nhttps://grabuild.com/control/user-dashboard.php\n\nGrabuild";
                        $headers = "From: Grabuild <support@grabuild.com>\r\nReply-To: support@grabuild.com\\r\\nContent-Type: text/plain; charset=UTF-8";
                        @mail((string)$member['email'], $subject, $bodyText, $headers);
                    }
                    header('Location: messages.php?sent=1');
                    exit;
                }
                $error = 'Could not save the reply.';
            }
        }
    }
}
if (isset($_GET['sent'])) $notice = 'Reply sent to the member dashboard.';

$threads = [];
foreach ($messages as $m) {
    $threads[(string)($m['thread_id'] ?? '')][] = $m;
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Messages & Files | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261206-nav">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">CONTROL PANEL</p>
  <nav>
    <a href="dashboard.php">Overview</a>
    <a href="blog.php">Blog Management</a>
    <a href="users.php">Users & Clients</a>
    <a href="audits.php">Website Audits</a>
    <a class="active" href="messages.php">Messages & Files</a>
  <a href="research.php">Website Research</a>
  </nav>
  <form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <button class="logout" type="submit">Log out</button>
  </form>
</aside>
<main class="main-content">
<header class="topbar">
  <div><p class="eyebrow">CLIENT COMMUNICATION</p><h1>Messages & Files</h1></div>
  <span class="admin-pill"><?= count($threads) ?> conversations</span>
</header>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>

<?php if (!$threads): ?>
<section class="posts-panel"><p class="muted">No member messages yet.</p></section>
<?php else: ?>
<?php foreach (array_reverse($threads, true) as $tid => $items):
    $first = $items[0];
    $member = null;
    foreach ($users as $u) {
        if (($u['id'] ?? '') === ($first['user_id'] ?? '')) { $member = $u; break; }
    }
?>
<section class="posts-panel message-panel">
  <p class="eyebrow">CONVERSATION</p>
  <h2><?= h((string)($member['name'] ?? 'Member')) ?></h2>
  <p class="muted"><?= h((string)($member['email'] ?? 'Account unavailable')) ?> · <?= h(ucfirst((string)($member['role'] ?? 'user'))) ?></p>
  <div class="conversation">
  <?php foreach ($items as $m): ?>
    <article class="message-bubble <?= ($m['sender'] ?? '') === 'admin' ? 'from-admin' : 'from-user' ?>">
      <small><?= ($m['sender'] ?? '') === 'admin' ? 'You (Admin)' : 'Member' ?> · <?= h(substr((string)($m['created_at'] ?? ''), 0, 16)) ?></small>
      <?php if (!empty($m['body'])): ?><p><?= nl2br(h((string)$m['body'])) ?></p><?php endif; ?>
      <?php if (!empty($m['attachment']['stored'])): ?>
        <a class="text-link" href="message-download.php?id=<?= rawurlencode((string)$m['id']) ?>">Download: <?= h((string)$m['attachment']['name']) ?></a>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="thread_id" value="<?= h((string)$tid) ?>">
    <label>Reply</label>
    <textarea name="body" rows="3" maxlength="5000" placeholder="Write your reply..."></textarea>
    <label>Attach a file (optional)</label>
    <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
    <p class="hint">PDF, JPG, PNG, DOC or DOCX · Maximum 5 MB</p>
    <button type="submit">Send reply</button>
  </form>
</section>
<?php endforeach; ?>
<?php endif; ?>
<footer>Grabuild Control Panel · Messages & Files</footer>
</main>
</div>
<script src="assets/sidebar.js?v=20261209-icons" defer></script></body>
</html>
