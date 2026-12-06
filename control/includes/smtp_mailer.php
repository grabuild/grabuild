<?php
declare(strict_types=1);

/**
 * Minimal authenticated SMTP client for cPanel SSL/TLS on port 465.
 * Credentials are loaded only from the private config outside public_html.
 */
function grabuild_smtp_send(array $config, string $to, string $subject, string $textBody, string $htmlBody): void {
    $host = (string)($config['host'] ?? '');
    $port = (int)($config['port'] ?? 465);
    $user = (string)($config['username'] ?? '');
    $pass = (string)($config['password'] ?? '');
    $from = (string)($config['from_email'] ?? '');
    $fromName = (string)($config['from_name'] ?? 'Grabuild');
    if ($host === '' || $port !== 465 || $user === '' || $pass === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('SMTP settings are incomplete. Check the private mail configuration.');
    }
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Recipient email address is invalid.');
    $errno = 0; $errstr = '';
    $socket = @stream_socket_client('ssl://' . $host . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException('Could not connect to the mail server. Check host, port and SSL availability.');
    stream_set_timeout($socket, 20);
    $read = static function(array $expected) use ($socket): string {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) throw new RuntimeException('SMTP server closed the connection unexpectedly.');
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');
        $code = (int)substr($line, 0, 3);
        if (!in_array($code, $expected, true)) throw new RuntimeException('SMTP server rejected a command (' . $code . ').');
        return $response;
    };
    $write = static function(string $command) use ($socket): void {
        if (fwrite($socket, $command . "\r\n") === false) throw new RuntimeException('Could not write to the SMTP server.');
    };
    try {
        $read([220]);
        $write('EHLO grabuild.com'); $read([250]);
        $write('AUTH LOGIN'); $read([334]);
        $write(base64_encode($user)); $read([334]);
        $write(base64_encode($pass)); $read([235]);
        $write('MAIL FROM:<' . $from . '>'); $read([250]);
        $write('RCPT TO:<' . $to . '>'); $read([250, 251]);
        $write('DATA'); $read([354]);
        $boundary = 'gb_' . bin2hex(random_bytes(12));
        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $safeName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $safeName . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            'X-Mailer: Grabuild Client Outreach'
        ];
        $message = implode("\r\n", $headers) . "\r\n\r\n";
        $message .= '--' . $boundary . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode($textBody));
        $message .= '--' . $boundary . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode($htmlBody));
        $message .= '--' . $boundary . "--\r\n";
        $message = preg_replace('/(?m)^\./', '..', $message);
        if (fwrite($socket, $message . "\r\n.\r\n") === false) throw new RuntimeException('Could not submit the email message.');
        $read([250]);
        $write('QUIT'); $read([221]);
    } finally {
        fclose($socket);
    }
}
