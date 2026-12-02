<?php
declare(strict_types=1);
require_once __DIR__ . '/../control/includes/bootstrap.php';

header('Cache-Control: no-store, private, max-age=0');
header('Pragma: no-cache');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$tokenHash = preg_match('/^[a-f0-9]{64}$/', $token) ? hash('sha256', $token) : '';
$tokens = read_json('audit_portal_tokens.json', []);
$entry = $tokenHash !== '' ? ($tokens[$tokenHash] ?? null) : null;
$tokenValid = is_array($entry)
    && filter_var((string)($entry['email'] ?? ''), FILTER_VALIDATE_EMAIL)
    && (int)($entry['expires_at'] ?? 0) >= time();

$error = '';
$justVerified = false;
$confirmed = !empty($_SESSION['audit_verified_email'])
    && (int)($_SESSION['audit_verified_until'] ?? 0) >= time();
if (!$confirmed && isset($_SESSION['audit_verified_email'])) {
    unset($_SESSION['audit_verified_email'], $_SESSION['audit_verified_audit_id'], $_SESSION['audit_verified_until']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_access'])) {
    if (!csrf_valid()) {
        $error = 'Your session expired. Open the email link again.';
    } elseif ($tokenHash === '') {
        $error = 'This access link has expired or has already been used. Request a new link.';
    } else {
        $lockPath = $PRIVATE_DIR . '/audit_portal_tokens.lock';
        $lock = @fopen($lockPath, 'c');
        if (!$lock || !flock($lock, LOCK_EX)) {
            if ($lock) fclose($lock);
            $error = 'Secure access is temporarily unavailable. Please try again.';
        } else {
            // Re-read under the same lock used when recovery links are created.
            $tokens = read_json('audit_portal_tokens.json', []);
            $entry = $tokens[$tokenHash] ?? null;
            $tokenValid = is_array($entry)
                && filter_var((string)($entry['email'] ?? ''), FILTER_VALIDATE_EMAIL)
                && (int)($entry['expires_at'] ?? 0) >= time();
            if (!$tokenValid) {
                $error = 'This access link has expired or has already been used. Request a new link.';
            } else {
                unset($tokens[$tokenHash]);
                if (!write_json('audit_portal_tokens.json', $tokens)) {
                    $error = 'We could not complete secure access. Please request a new link.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['audit_verified_email'] = strtolower((string)$entry['email']);
                    $_SESSION['audit_verified_audit_id'] = preg_match('/^[0-9]{1,12}$/', (string)($entry['audit_id'] ?? '')) ? (string)$entry['audit_id'] : '';
                    $_SESSION['audit_verified_until'] = time() + 43200;
                    $confirmed = true;
                    $justVerified = true;
                }
            }
            flock($lock, LOCK_UN);
            fclose($lock);
            @chmod($lockPath, 0600);
        }
    }
}

if ($justVerified) {
    header('Location: ./#recover', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout_history'])) {
    if (csrf_valid()) {
        unset($_SESSION['audit_verified_email'], $_SESSION['audit_verified_until']);
        $confirmed = false;
        session_regenerate_id(true);
    } else {
        $error = 'Your session expired. Please try again.';
    }
}

$email = $confirmed ? strtolower((string)$_SESSION['audit_verified_email']) : '';
$records = [];
if ($confirmed && $email !== '') {
    $auditReadLockPath = $PRIVATE_DIR . '/audits.lock';
    $auditReadLock = @fopen($auditReadLockPath, 'c');
    if ($auditReadLock && flock($auditReadLock, LOCK_SH)) {
        foreach (read_json('audits.json', []) as $audit) {
            if (strtolower((string)($audit['email'] ?? '')) === $email) {
                $filterId = (string)($_SESSION['audit_verified_audit_id'] ?? '');
                if ($filterId === '' || (string)($audit['id'] ?? '') === $filterId) $records[] = $audit;
            }
        }
        flock($auditReadLock, LOCK_UN);
        fclose($auditReadLock);
    } else {
        if ($auditReadLock) fclose($auditReadLock);
        $error = 'Your audit records are temporarily unavailable. Please reload this page.';
    }
    usort($records, static fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
}
function history_h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function history_status(string $status): string {
    return [
        'received' => 'Request Received',
        'in_review' => 'Under Review',
        'report_ready' => 'Report Ready',
        'completed' => 'Completed'
    ][$status] ?? ucwords(str_replace('_', ' ', $status));
}
function history_date(string $value): string {
    $time = strtotime($value);
    return $time ? gmdate('d M Y, H:i', $time) . ' UTC' : '—';
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>My Audit History | Grabuild</title>
<link rel="stylesheet" href="../control/assets/style.css?v=20261203">
<style>
.history-page{min-height:100vh;background:#F5F7FA;padding:32px 18px;color:#202938}
.history-wrap{width:min(100%,980px);margin:0 auto}
.history-top{display:flex;justify-content:space-between;align-items:center;gap:15px;margin-bottom:28px}
.history-card{background:#fff;border:1px solid #E6EAF0;border-radius:18px;padding:clamp(20px,4vw,34px);box-shadow:0 8px 28px rgba(31,45,61,.06)}
.history-card h1{font-size:clamp(26px,4vw,34px);margin:8px 0}
.history-muted{color:#64748B;font-size:14px;line-height:1.7}
.history-list{display:grid;gap:13px;margin-top:22px}
.history-item{border:1px solid #E6EAF0;border-radius:13px;padding:17px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:14px;align-items:center}
.history-item h2{font-size:17px;margin:0 0 7px}
.history-meta{display:flex;flex-wrap:wrap;gap:8px 16px;color:#64748B;font-size:12px}
.history-status{display:inline-block;margin-top:11px;padding:6px 10px;border-radius:30px;background:#FFF0F2;color:#A33E55;font-size:11px;font-weight:700}
.history-download{display:inline-block;padding:11px 15px;border-radius:9px;background:#FF788D;color:#24151A;font-size:12px;font-weight:700}
.history-empty{margin-top:20px;padding:18px;background:#F8FAFC;border:1px dashed #CBD5E1;border-radius:12px;color:#64748B;font-size:14px}
.history-button{max-width:250px}
.history-footer{text-align:center;color:#98A2B3;font-size:12px;margin:22px 0}
@media(max-width:620px){.history-top{align-items:flex-start;flex-direction:column}.history-item{grid-template-columns:1fr}.history-download{justify-self:start}}
</style>
</head>
<body class="history-page">
<div class="history-wrap">
<div class="history-top"><a class="brand" href="../">GRABUILD<span>.</span></a><a class="text-link" href="./">Audit page</a></div>
<?php if ($confirmed): ?>
<section class="history-card">
<p class="eyebrow" style="margin:0 0 8px">PRIVATE AUDIT PORTAL</p>
<h1>Your Audit History</h1>
<p class="history-muted">Verified email: <?=history_h($email)?>. All audit requests for this verified email are listed below. If you searched by Audit ID, only that request is shown.</p>
<form method="post" style="text-align:right"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><button class="history-button" type="submit" name="logout_history" value="1">Sign out of history</button></form>
<?php if (!$records): ?>
<div class="history-empty">No audit requests were found for this email address.</div>
<?php else: ?>
<div class="history-list">
<?php foreach ($records as $audit): ?>
<article class="history-item">
<div>
<h2>Audit #<?=history_h((string)($audit['id'] ?? ''))?></h2>
<div class="history-meta">
<span><?=history_h((string)($audit['website_url'] ?? ''))?></span>
<span><?=history_h(ucwords(str_replace('-', ' ', (string)($audit['audit_type'] ?? 'SEO'))))?></span>
<span>Submitted <?=history_h(history_date((string)($audit['created_at'] ?? '')))?></span>
</div>
<span class="history-status"><?=history_h(history_status((string)($audit['status'] ?? 'received')))?></span>
</div>
<div>
<?php if (!empty($audit['report_file'])): ?>
<a class="history-download" href="download.php?id=<?=rawurlencode((string)$audit['id'])?>">↓ Download PDF report</a>
<p class="history-muted" style="margin:8px 0 0">Your PDF report is ready.</p>
<?php else: ?>
<span class="history-muted">Report not ready yet</span>
<?php endif; ?>
</div>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
</section>
<?php elseif ($tokenValid): ?>
<section class="history-card">
<p class="eyebrow" style="margin:0 0 8px">SECURE EMAIL VERIFICATION</p>
<h1>Open Your Audit History</h1>
<p class="history-muted">This one-time link verifies access for <strong><?=history_h(strtolower((string)$entry['email']))?></strong>. Confirm below to view every audit request and available report associated with this email address. The link expires after 30 minutes.</p>
<?php if ($error): ?><div class="notice error"><?=history_h($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>"><input type="hidden" name="token" value="<?=history_h($token)?>"><button type="submit" name="confirm_access" value="1">Verify Email &amp; View Audit History</button></form>
</section>
<?php else: ?>
<section class="history-card">
<p class="eyebrow" style="margin:0 0 8px">SECURE AUDIT PORTAL</p>
<h1>Access link expired or unavailable</h1>
<p class="history-muted">For your privacy, audit history is only available after email verification. Return to the audit page and request a new secure history link.</p>
<a class="history-download" href="./">Return to Audit Page</a>
<?php if ($error): ?><div class="notice error"><?=history_h($error)?></div><?php endif; ?>
</section>
<?php endif; ?>
<p class="history-footer">© Grabuild · Private audit information</p>
</div>
</body>
</html>
