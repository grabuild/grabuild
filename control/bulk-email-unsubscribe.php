<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/bulk-email.php';
$token = trim((string)($_GET['t'] ?? ''));
$changed = false;
if (preg_match('/^[a-f0-9]{48}$/', $token)) {
    $changed = bulk_email_lock(function (&$s) use ($token) {
        foreach ($s['campaigns'] as $campaign) foreach (($campaign['recipients'] ?? []) as $r) {
            if (hash_equals((string)($r['token'] ?? ''), $token)) {
                $email = strtolower((string)($r['email'] ?? ''));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) $s['suppressions'][$email] = gmdate('c');
                return true;
            }
        }
        return false;
    }) === true;
}
header('X-Robots-Tag: noindex, nofollow, noarchive');
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Email preferences | Grabuild</title></head><body style="font-family:Arial,sans-serif;background:#f5f5f7;padding:40px 16px;color:#29283a"><main style="max-width:560px;margin:auto;background:#fff;border:1px solid #e7e7eb;border-radius:14px;padding:28px"><h1>Grabuild email preferences</h1><p><?= $changed ? 'This email address has been unsubscribed from future campaigns sent through this tool.' : 'This unsubscribe link is invalid or has already been used.' ?></p><a href="https://grabuild.com/">Return to Grabuild</a></main></body></html>
