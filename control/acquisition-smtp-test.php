<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
require_once __DIR__ . '/includes/smtp_mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    exit('Invalid request. Return to Email Campaigns and try again.');
}

$configPath = dirname(__DIR__, 2) . '/private_data/control-cms/mail-config.php';
if (!is_file($configPath)) {
    header('Location: acquisition-campaigns.php?smtp_test_error=1');
    exit;
}

$config = require $configPath;
$recipient = (string)($_SESSION['admin_email'] ?? '');
if (!is_array($config) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    header('Location: acquisition-campaigns.php?smtp_test_error=1');
    exit;
}

try {
    $subject = 'Grabuild SMTP connection test';
    $body = "Hello,\n\nThis is a test email from the Grabuild Control Panel. Your SMTP connection accepted the message.\n\nGrabuild";
    $html = '<!doctype html><html><body style="font-family:Arial,sans-serif;line-height:1.6;color:#263238"><h2>SMTP test successful</h2><p>This test email was sent from the Grabuild Control Panel.</p><p>Your SMTP server accepted the message.</p><p>Grabuild</p></body></html>';
    grabuild_smtp_send($config, $recipient, $subject, $body, $html);
    header('Location: acquisition-campaigns.php?smtp_test=1');
    exit;
} catch (Throwable $e) {
    error_log('Grabuild SMTP test failed: ' . $e->getMessage());
    header('Location: acquisition-campaigns.php?smtp_test_error=1');
    exit;
}
