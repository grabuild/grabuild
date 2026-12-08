<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
require_once __DIR__ . '/includes/smtp_mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    exit('Invalid request. Return to Email Campaigns and try again.');
}

$configPath = data_file('mail-config.php');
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
    $body = "Hello,\n\nThis is a test email from the Grabuild Control Panel. Your SMTP connection accepted the message.\n\nShuvro\nSEO Specialist\nGrabuild\nhttps://grabuild.com";
    $logoUrl = 'https://grabuild.com/img/GRABUILD.COM.png';
    $html = '<!doctype html><html><body style="margin:0;padding:24px;background:#f7f7f4;font-family:Arial,sans-serif;line-height:1.6;color:#263238">'
        . '<div style="max-width:600px;margin:0 auto;padding:28px;background:#ffffff;border:1px solid #e8e8e2;border-radius:12px">'
        . '<div style="padding-bottom:20px;border-bottom:1px solid #eeeeea">'
        . '<img src="' . htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') . '" alt="Grabuild" width="160" style="display:block;width:160px;max-width:100%;height:auto;border:0">'
        . '</div><h2 style="margin:24px 0 12px;font-size:21px;color:#111111">SMTP test successful</h2>'
        . '<p>This test email was sent from the Grabuild Control Panel. Your SMTP server accepted the message.</p>'
        . '<p style="margin-top:28px"><strong>Shuvro</strong><br>SEO Specialist<br><a href="https://grabuild.com" style="color:#111111">Grabuild</a></p>'
        . '</div></body></html>';
    grabuild_smtp_send($config, $recipient, $subject, $body, $html);
    header('Location: acquisition-campaigns.php?smtp_test=1');
    exit;
} catch (Throwable $e) {
    error_log('Grabuild SMTP test failed: ' . $e->getMessage());
    header('Location: acquisition-campaigns.php?smtp_test_error=1');
    exit;
}
