<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function respond(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(
        ['success' => $status === 200, 'message' => $message],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, 'Method not allowed.');
}

$name    = trim((string)($_POST['name'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$website = trim((string)($_POST['website'] ?? ''));
$service = trim((string)($_POST['service'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '' || $email === '' || $service === '' || $message === '') {
    respond(422, 'Please complete all required fields.');
}

if (
    mb_strlen($name) > 120 ||
    mb_strlen($email) > 254 ||
    mb_strlen($website) > 500 ||
    mb_strlen($service) > 150 ||
    mb_strlen($message) > 5000
) {
    respond(422, 'Some submitted information is too long.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(422, 'Please enter a valid email address.');
}

if ($website !== '') {
    $scheme = strtolower((string)parse_url($website, PHP_URL_SCHEME));
    if (!filter_var($website, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
        respond(422, 'Please enter a valid website URL.');
    }
}

// Keep user-supplied values out of mail headers.
$name = str_replace(["\r", "\n"], ' ', $name);
$email = str_replace(["\r", "\n"], '', $email);
$service = str_replace(["\r", "\n"], ' ', $service);

$to = 'admin@grabuild.com';
$subject = 'New website enquiry - Grabuild';

$body = implode("\n", [
    'NEW WEBSITE ENQUIRY - GRABUILD',
    '',
    'Name: ' . $name,
    'Email: ' . $email,
    'Website: ' . ($website !== '' ? $website : 'Not provided'),
    'SEO service: ' . $service,
    '',
    'Message:',
    $message,
    '',
    'WhatsApp: https://wa.me/8801614730573',
    'Website: https://grabuild.com/',
    ''
]);

$headers = [
    'From: Grabuild Website <admin@grabuild.com>',
    'Reply-To: ' . $email,
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: PHP/' . PHP_VERSION
];

$sent = mail(
    $to,
    '=?UTF-8?B?' . base64_encode($subject) . '?=',
    $body,
    implode("\r\n", $headers)
);

if (!$sent) {
    error_log('Grabuild contact form: PHP mail() returned false.');
    respond(500, 'We could not send your enquiry right now. Please contact us on WhatsApp.');
}

respond(200, 'Thank you. Your enquiry has been sent to Grabuild.');
