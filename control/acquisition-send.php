<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
require_once __DIR__ . '/includes/smtp_mailer.php';

function send_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400); exit('Invalid request. Return to Email Outreach and try again.');
}
$id = trim((string)($_POST['draft_id'] ?? ''));
$campaigns = read_json('acquisition_campaigns.json', []);
$leads = read_json('acquisition_leads.json', []);
$index = null;
foreach ($campaigns as $i => $item) if (($item['id'] ?? '') === $id) { $index = $i; break; }
if ($index === null || !empty($campaigns[$index]['sent_at'])) {
    header('Location: acquisition-campaigns.php?send_error=not_available'); exit;
}
$draft = $campaigns[$index];
$privateConfig = data_file('mail-config.php');
if (!is_file($privateConfig)) {
    header('Location: acquisition-campaigns.php?send_error=not_configured'); exit;
}
$config = require $privateConfig;
if (!is_array($config)) { header('Location: acquisition-campaigns.php?send_error=not_configured'); exit; }
$leadIndex = null;
foreach ($leads as $i => $lead) if (($lead['id'] ?? '') === ($draft['lead_id'] ?? '')) { $leadIndex = $i; break; }
if ($leadIndex === null || !filter_var((string)($draft['recipient'] ?? ''), FILTER_VALIDATE_EMAIL)) {
    header('Location: acquisition-campaigns.php?send_error=lead_missing'); exit;
}
$recipient = (string)$draft['recipient'];
$subject = trim((string)($draft['subject'] ?? ''));
$body = trim((string)($draft['body'] ?? ''));
if ($subject === '' || $body === '') { header('Location: acquisition-campaigns.php?send_error=empty'); exit; }
$token = bin2hex(random_bytes(24));
$trackUrl = 'https://grabuild.com/control/acquisition-track-open.php?t=' . $token;
$business = (string)($leads[$leadIndex]['business_name'] ?? $draft['business_name'] ?? 'there');
$seoProblem = trim((string)($leads[$leadIndex]['seo_problem'] ?? ''));
$replacements = ['[Business Name]' => $business, '{{business_name}}' => $business, '[SEO Problem]' => ($seoProblem !== '' ? $seoProblem : 'a few areas that may be limiting your website’s search visibility'), '{{seo_problem}}' => ($seoProblem !== '' ? $seoProblem : 'a few areas that may be limiting your website’s search visibility')];
$personalisedBody = strtr($body, $replacements);
$signature = "\n\nShuvro\nSEO Specialist | Grabuild\nhttps://grabuild.com";
$personalisedBody .= $signature;
$plain = $personalisedBody;
$logoUrl = 'https://grabuild.com/img/GRABUILD.COM.png';
$escapedLogo = htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8');
$escapedTrack = htmlspecialchars($trackUrl, ENT_QUOTES, 'UTF-8');
$html = '<!doctype html><html><body style="margin:0;padding:24px;background:#f7f7f4;font-family:Arial,sans-serif;font-size:15px;line-height:1.65;color:#263238">'
    . '<div style="max-width:600px;margin:0 auto;padding:28px;background:#ffffff;border:1px solid #e8e8e2;border-radius:12px">'
    . '<div style="padding-bottom:20px;border-bottom:1px solid #eeeeea">'
    . '<img src="' . $escapedLogo . '" alt="Grabuild" width="160" style="display:block;width:160px;max-width:100%;height:auto;border:0">'
    . '</div>'
    . '<div style="padding:22px 0;white-space:pre-wrap">' . nl2br(htmlspecialchars($personalisedBody, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</div>'
    . '<div style="padding-top:18px;border-top:1px solid #eeeeea;font-size:13px;color:#666666">Grabuild · SEO for Small Businesses<br><a href="https://grabuild.com" style="color:#263238">grabuild.com</a></div>'
    . '</div><img src="' . $escapedTrack . '" width="1" height="1" alt="" style="display:none!important;width:1px;height:1px"></body></html>';
try {
    grabuild_smtp_send($config, $recipient, $subject, $plain, $html);
    $campaigns[$index]['status'] = 'sent';
    $campaigns[$index]['sent_at'] = gmdate('c');
    $campaigns[$index]['open_token'] = $token;
    $campaigns[$index]['opened_at'] = null;
    $campaigns[$index]['open_count'] = 0;
    $campaigns[$index]['send_error'] = null;
    $leads[$leadIndex]['status'] = 'email_sent';
    $leads[$leadIndex]['last_email_sent_at'] = gmdate('c');
    if (!write_json('acquisition_campaigns.json', $campaigns) || !write_json('acquisition_leads.json', $leads)) {
        error_log('Grabuild: email sent but outreach JSON status could not be saved for draft ' . $id);
        header('Location: acquisition-campaigns.php?send_error=save'); exit;
    }
    header('Location: acquisition-campaigns.php?sent=1'); exit;
} catch (Throwable $e) {
    error_log('Grabuild SMTP send failed: ' . $e->getMessage());
    header('Location: acquisition-campaigns.php?send_error=failed'); exit;
}
