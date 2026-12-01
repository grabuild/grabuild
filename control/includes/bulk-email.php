<?php
declare(strict_types=1);

/** Shared storage and safe helpers for the member bulk-email tool. */
function bulk_email_state(): array {
    $state = read_json('bulk_email.json', []);
    if (!isset($state['balances']) || !is_array($state['balances'])) $state['balances'] = [];
    if (!isset($state['campaigns']) || !is_array($state['campaigns'])) $state['campaigns'] = [];
    if (!isset($state['suppressions']) || !is_array($state['suppressions'])) $state['suppressions'] = [];
    return $state;
}
function bulk_email_save(array $state): bool {
    return write_json('bulk_email.json', $state);
}
function bulk_email_lock(callable $callback) {
    $path = data_file('bulk_email.json');
    $fp = @fopen($path, 'c+');
    if (!$fp) return null;
    if (!flock($fp, LOCK_EX)) { fclose($fp); return null; }
    rewind($fp);
    $raw = stream_get_contents($fp);
    $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : [];
    if (!is_array($state)) $state = [];
    if (!isset($state['balances']) || !is_array($state['balances'])) $state['balances'] = [];
    if (!isset($state['campaigns']) || !is_array($state['campaigns'])) $state['campaigns'] = [];
    if (!isset($state['suppressions']) || !is_array($state['suppressions'])) $state['suppressions'] = [];
    $result = $callback($state);
    $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $ok = $json !== false;
    if ($ok) {
        rewind($fp); ftruncate($fp, 0);
        $ok = fwrite($fp, $json) !== false;
        fflush($fp); @chmod($path, 0600);
    }
    flock($fp, LOCK_UN); fclose($fp);
    return $ok ? $result : null;
}
function bulk_email_user_balance(array $state, string $userId): int {
    return max(0, (int)($state['balances'][$userId] ?? 5));
}
function bulk_email_send_one(string $to, string $subject, string $body, string $replyTo, string $unsubscribeUrl): bool {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($replyTo, FILTER_VALIDATE_EMAIL)) return false;
    $subject = trim(str_replace(["\r", "\n"], '', $subject));
    if ($subject === '') return false;
    $safeBody = nl2br(htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    $html = '<!doctype html><html><body style="margin:0;background:#f5f5f7;padding:24px;font-family:Arial,sans-serif;color:#29283a"><div style="max-width:620px;margin:auto;background:#fff;border:1px solid #e7e7eb;border-radius:12px;padding:28px"><p style="font-weight:800;font-size:20px">GRABUILD.</p><div style="font-size:15px;line-height:1.8;white-space:normal">'.$safeBody.'</div><hr style="border:0;border-top:1px solid #eee;margin:28px 0 14px"><p style="font-size:12px;color:#777">You are receiving this email because you agreed to receive messages from the sender. <a href="'.htmlspecialchars($unsubscribeUrl, ENT_QUOTES, 'UTF-8').'">Unsubscribe</a>.</p></div></body></html>';
    $boundary = 'gbmail_' . bin2hex(random_bytes(12));
    $plain = $body . "\n\nYou are receiving this email because you agreed to receive messages from the sender. Unsubscribe: ".$unsubscribeUrl;
    $headers = "From: Grabuild <support@grabuild.com>\r\n"
        . "Reply-To: ".$replyTo."\r\n"
        . "MIME-Version: 1.0\r\n"
        . "List-Unsubscribe: <".$unsubscribeUrl.">\r\n"
        . "List-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n"
        . "Content-Type: multipart/alternative; boundary=\"".$boundary."\"";
    $message = "--".$boundary."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".$plain."\r\n"
        ."--".$boundary."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n".$html."\r\n"
        ."--".$boundary."--";
    return @mail($to, '=?UTF-8?B?'.base64_encode($subject).'?=', $message, $headers);
}
