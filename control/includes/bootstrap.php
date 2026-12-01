<?php
declare(strict_types=1);

// Authentication pages and private control-panel pages must never be cached.
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Vary: Cookie');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Support HTTPS behind Cloudflare/reverse proxies as well as direct HTTPS.
    $forwardedProto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $secure = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        $forwardedProto === 'https' ||
        (($_SERVER['REQUEST_SCHEME'] ?? '') === 'https')
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_cache_limiter('nocache');
    session_name('grabuild_control_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$PRIVATE_DIR = dirname(__DIR__, 3) . '/private_data/control-cms';
if (!is_dir($PRIVATE_DIR)) {
    @mkdir($PRIVATE_DIR, 0700, true);
}
if (is_dir($PRIVATE_DIR)) {
    @chmod($PRIVATE_DIR, 0700);
}

function data_file(string $name): string {
    global $PRIVATE_DIR;
    return $PRIVATE_DIR . '/' . $name;
}

function read_json(string $name, array $fallback = []): array {
    $path = data_file($name);
    if (!is_file($path)) return $fallback;
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') return $fallback;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $fallback;
}

function write_json(string $name, array $data): bool {
    $path = data_file($name);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    $ok = file_put_contents($path, $json, LOCK_EX) !== false;
    if ($ok) @chmod($path, 0600);
    return $ok;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return (string) $_SESSION['csrf'];
}

function csrf_valid(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) &&
        is_string($_POST['csrf']) &&
        hash_equals((string) $_SESSION['csrf'], $_POST['csrf']);
}

function is_admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_email']);
}

function require_admin(): void {
    if (!is_admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_record(): array {
    return read_json('admin.json');
}
