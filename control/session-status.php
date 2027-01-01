<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive');

// Admin sessions must also be recognised by the public-site header.
if (is_admin_logged_in()) {
    echo json_encode([
        'logged_in' => true,
        'name' => 'Dashboard',
        'dashboard' => '/control/dashboard.php',
        'account_type' => 'admin'
    ]);
    exit;
}

// Check an authenticated member account.
if (empty($_SESSION['user_id'])) {
    echo json_encode(['logged_in' => false]);
    exit;
}

foreach (read_json('users.json', []) as $u) {
    if ((string)($u['id'] ?? '') === (string)$_SESSION['user_id'] && ($u['status'] ?? 'active') === 'active') {
        echo json_encode([
            'logged_in' => true,
            'name' => 'Dashboard',
            'dashboard' => '/control/user-dashboard.php',
            'account_type' => 'member'
        ]);
        exit;
    }
}

unset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['user_name']);
echo json_encode(['logged_in' => false]);
