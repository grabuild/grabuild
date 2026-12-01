<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$id = (string)($_GET['id'] ?? '');
$messages = read_json('messages.json', []);
$selected = null;
foreach ($messages as $m) if (($m['id'] ?? '') === $id) { $selected = $m; break; }
if (!$selected || empty($selected['attachment']['stored'])) { http_response_code(404); exit('File not found.'); }
$allowed = is_admin_logged_in();
if (!$allowed && !empty($_SESSION['user_id']) && ($_SESSION['user_id'] === ($selected['user_id'] ?? null))) $allowed = true;
if (!$allowed) { http_response_code(403); exit('Access denied.'); }
$stored = basename((string)$selected['attachment']['stored']);
$path = $PRIVATE_DIR . '/uploads/' . $stored;
if (!is_file($path)) { http_response_code(404); exit('File not found.'); }
$name = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string)($selected['attachment']['name'] ?? 'download'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private, max-age=0');
header('Referrer-Policy: no-referrer');
$allowedMimes = ['application/pdf','image/png','image/jpeg','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
$mime = (string)($selected['attachment']['mime'] ?? 'application/octet-stream');
if (!in_array($mime, $allowedMimes, true)) $mime = 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . ($name ?: 'download') . '"');
readfile($path);
exit;
