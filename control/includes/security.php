<?php
declare(strict_types=1);

/**
 * Lightweight security event log for the Grabuild control panel.
 * Never record passwords, cookies, session IDs or CSRF tokens.
 */
function grabuild_security_event(string $event, string $severity = 'medium', string $account = '', string $detail = ''): void {
    $allowed = ['low', 'medium', 'high'];
    if (!in_array($severity, $allowed, true)) $severity = 'medium';

    // Cloudflare's connecting-IP header is used when present; otherwise use the direct peer.
    $ip = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) $ip = 'Unknown';

    $ua = substr(trim((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown')), 0, 240);
    $country = strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
    if (!preg_match('/^[A-Z]{2}$/', $country) || in_array($country, ['XX','T1'], true)) $country = 'Unknown';

    $path = dirname(__DIR__, 3) . '/private_data/control-cms/security_events.json';
    $dir = dirname($path);
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    if (!is_dir($dir)) return;

    $fp = @fopen($path, 'c+');
    if (!$fp) return;
    if (!flock($fp, LOCK_EX)) { fclose($fp); return; }

    $raw = stream_get_contents($fp);
    $events = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
    if (!is_array($events)) $events = [];

    $events[] = [
        'time' => gmdate('c'),
        'event' => substr($event, 0, 80),
        'severity' => $severity,
        'account' => substr($account, 0, 190),
        'detail' => substr($detail, 0, 240),
        'ip' => $ip,
        'country' => $country,
        'user_agent' => $ua
    ];
    if (count($events) > 1000) $events = array_slice($events, -1000);

    $json = json_encode($events, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json !== false) {
        rewind($fp);
        ftruncate($fp, 0);
        fwrite($fp, $json);
        fflush($fp);
        @chmod($path, 0600);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
}
