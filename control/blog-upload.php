<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(403); echo json_encode(['error'=>'Your session expired. Reload the page.']); exit;
}
if (!isset($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400); echo json_encode(['error'=>'Choose an image to upload.']); exit;
}
$file = $_FILES['image'];
if (($file['size'] ?? 0) > 8 * 1024 * 1024) {
    http_response_code(413); echo json_encode(['error'=>'Image must be 8 MB or smaller.']); exit;
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
if (!isset($types[$mime]) || @getimagesize($file['tmp_name']) === false) {
    http_response_code(415); echo json_encode(['error'=>'Only valid JPG, PNG, WEBP or GIF images are accepted.']); exit;
}
$root = dirname(__DIR__) . '/uploads/blog';
if (!is_dir($root) && !@mkdir($root,0755,true)) {
    http_response_code(500); echo json_encode(['error'=>'Could not create the image folder.']); exit;
}
$guard = $root . '/.htaccess';
if (!is_file($guard)) {
    @file_put_contents($guard, "Options -Indexes\n<FilesMatch \"\\.(php[0-9]?|phtml|phar|cgi|pl)$\">\nRequire all denied\n</FilesMatch>\n");
}
$name = gmdate('Ymd') . '-' . bin2hex(random_bytes(12)) . '.' . $types[$mime];
if (!move_uploaded_file($file['tmp_name'], $root . '/' . $name)) {
    http_response_code(500); echo json_encode(['error'=>'Could not save the image.']); exit;
}
@chmod($root . '/' . $name,0644);
echo json_encode(['url'=>'https://'.($_SERVER['HTTP_HOST'] ?? 'grabuild.com').'/uploads/blog/'.$name]);
