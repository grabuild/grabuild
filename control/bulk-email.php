<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/bulk-email.php';
if (empty($_SESSION['user_id'])) { header('Location: user-login.php'); exit; }
$users = read_json('users.json', []);
$current = null;
foreach ($users as $u) if (($u['id'] ?? '') === $_SESSION['user_id']) { $current = $u; break; }
if (!$current || ($current['status'] ?? 'active') !== 'active') { unset($_SESSION['user_id']); header('Location: user-login.php'); exit; }
$userId = (string)$current['id'];
$state = bulk_email_state();
$balance = bulk_email_user_balance($state, $userId);
$mine = array_values(array_filter($state['campaigns'], static fn($c) => (string)($c['user_id'] ?? '') === $userId));
$message = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Please refresh and try again.';
    elseif (empty($_POST['consent_confirm'])) $error = 'Please confirm that every recipient agreed to receive your emails.';
    else {
        $subject = trim((string)($_POST['subject'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $raw = (string)($_POST['recipients'] ?? '');
        $parts = preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $emails = [];
        foreach ($parts as $candidate) {
            $candidate = strtolower(trim($candidate));
            if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) $emails[$candidate] = true;
        }
        $emails = array_keys($emails);
        $blocked = array_values(array_intersect($emails, array_keys($state['suppressions'])));
        if ($blocked) $error = 'One or more recipients have unsubscribed and cannot be contacted through this tool.';
        elseif ($subject === '' || strlen($subject) > 180 || $body === '' || count($emails) < 1) $error = 'Enter a subject, message and at least one valid email address.';
        elseif (count($emails) > 50) $error = 'For safety, each campaign is limited to 50 recipients.';
        else {
            $id = bin2hex(random_bytes(8));
            $prepared = [];
            foreach ($emails as $email) $prepared[] = ['email'=>$email,'status'=>'queued','token'=>bin2hex(random_bytes(24))];
            $reserved = bulk_email_lock(function (&$s) use ($userId,$id,$subject,$body,$prepared) {
                $available = bulk_email_user_balance($s,$userId);
                if (count($prepared) > $available) return false;
                $s['balances'][$userId] = $available - count($prepared);
                $s['campaigns'][] = ['id'=>$id,'user_id'=>$userId,'user_name'=>(string)($GLOBALS['current']['name'] ?? ''),'user_email'=>(string)($GLOBALS['current']['email'] ?? ''),'subject'=>$subject,'body'=>$body,'created_at'=>gmdate('c'),'recipients'=>$prepared];
                return true;
            });
            if ($reserved !== true) $error = 'Not enough email credits. You have '.$balance.' remaining.';
            else {
                $sent = 0; $failed = 0;
                foreach ($prepared as $r) {
                    $url = 'https://grabuild.com/control/bulk-email-unsubscribe.php?t='.$r['token'];
                    $ok = bulk_email_send_one($r['email'],$subject,$body,(string)$current['email'],$url);
                    if ($ok) $sent++; else $failed++;
                    bulk_email_lock(function (&$s) use ($id,$r,$ok) {
                        foreach ($s['campaigns'] as &$campaign) if (($campaign['id'] ?? '') === $id) {
                            foreach ($campaign['recipients'] as &$recipient) if (($recipient['email'] ?? '') === $r['email']) $recipient['status'] = $ok ? 'accepted_by_server' : 'failed';
                            unset($recipient);
                            $campaign['sent_count'] = (int)($campaign['sent_count'] ?? 0) + ($ok ? 1 : 0);
                            $campaign['failed_count'] = (int)($campaign['failed_count'] ?? 0) + ($ok ? 0 : 1);
                            break;
                        }
                        unset($campaign);
                        if (!$ok) $s['balances'][$GLOBALS['userId']] = bulk_email_user_balance($s,$GLOBALS['userId']) + 1;
                        return true;
                    });
                }
                $state = bulk_email_state(); $balance = bulk_email_user_balance($state,$userId);
                $mine = array_values(array_filter($state['campaigns'], static fn($c) => (string)($c['user_id'] ?? '') === $userId));
                $message = $sent.' email(s) accepted by the hosting mail server; '.$failed.' failed. Delivery is not guaranteed.';
            }
        }
    }
}
$state = bulk_email_state(); $balance = bulk_email_user_balance($state,$userId);
$mine = array_values(array_filter($state['campaigns'], static fn($c) => (string)($c['user_id'] ?? '') === $userId));
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title>Bulk Email | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261203"><style>
.be-wrap{max-width:1100px}.be-card{background:#fff;border:1px solid #e9e7ee;border-radius:17px;padding:22px;margin:18px 0;box-shadow:0 5px 20px #302a4a08}.be-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.be-card label{display:block;font-size:13px;font-weight:700;margin:12px 0 6px}.be-card input,.be-card textarea{width:100%;border:1px solid #ddd9e5;border-radius:10px;padding:12px;font:inherit}.be-card textarea{min-height:120px;resize:vertical}.be-credit{background:linear-gradient(110deg,#e9e3fa,#fce9ec);border-radius:16px;padding:20px;display:flex;justify-content:space-between;align-items:center}.be-credit strong{font-size:30px}.be-note{font-size:12px;color:#77798b;line-height:1.6}.be-alert{padding:12px 15px;border-radius:10px;background:#e8f6ed;color:#226b43;margin:12px 0}.be-error{background:#fff0ef;color:#a23d38}.be-table{width:100%;border-collapse:collapse;font-size:13px}.be-table th,.be-table td{text-align:left;padding:11px;border-bottom:1px solid #eee}.be-table th{color:#77798b}.be-tag{padding:5px 8px;border-radius:20px;background:#edf2fb;font-size:11px}@media(max-width:700px){.be-grid{grid-template-columns:1fr}.be-card{padding:16px}.be-table{min-width:650px}.be-overflow{overflow:auto}}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">MEMBER WORKSPACE</p><nav><a href="user-dashboard.php">Overview</a><a class="active" href="bulk-email.php">Bulk Email</a><a href="my-audits.php">My Audits</a><a href="member-messages.php">Messages</a><a href="account.php">My Profile</a></nav><form method="post" action="user-logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside><main class="main-content be-wrap"><header class="topbar"><div><p class="eyebrow">EMAIL CAMPAIGNS</p><h1>Bulk Email</h1></div></header>
<?php if ($message): ?><div class="be-alert"><?= h($message) ?></div><?php endif; ?><?php if ($error): ?><div class="be-alert be-error"><?= h($error) ?></div><?php endif; ?>
<div class="be-credit"><div><span class="be-note">YOUR AVAILABLE EMAIL CREDITS</span><br><strong><?= $balance ?></strong><div class="be-note">5 free emails are included with each account initially.</div></div><span class="be-tag">FREE STARTER</span></div>
<form class="be-card" method="post"><h2>Create a campaign</h2><p class="be-note">You can paste or manually type email addresses, separated by commas, spaces or new lines. One recipient uses one credit.</p><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
<label for="recipients">Recipient email addresses</label><textarea id="recipients" name="recipients" placeholder="person@example.com&#10;another@example.com" required></textarea>
<div class="be-grid"><div><label for="subject">Email subject</label><input id="subject" name="subject" maxlength="180" required></div><div><label for="body">Message</label><textarea id="body" name="body" placeholder="Write your email message here..." required></textarea></div></div>
<label style="display:flex;gap:9px;align-items:flex-start;font-weight:500"><input type="checkbox" name="consent_confirm" value="1" required style="width:auto;margin-top:3px"> I confirm that all recipients have given permission to receive these emails, and I will honour unsubscribe requests.</label>
<p class="be-note">Limit: 50 recipients per campaign. Only valid, non-duplicate addresses are counted. The hosting mail server may impose additional sending limits. Do not send unsolicited or purchased-list email.</p>
<button class="primary-link" type="submit" <?= $balance < 1 ? 'disabled' : '' ?>>Send campaign</button></form>
<section class="be-card"><h2>Your campaign reports</h2><div class="be-overflow"><table class="be-table"><thead><tr><th>Date</th><th>Subject</th><th>Recipients</th><th>Accepted</th><th>Failed</th></tr></thead><tbody>
<?php foreach (array_reverse($mine) as $c): $rs=$c['recipients'] ?? []; ?><tr><td><?= h(substr((string)($c['created_at'] ?? ''),0,16)) ?></td><td><?= h((string)($c['subject'] ?? '')) ?></td><td><?= count($rs) ?></td><td><?= (int)($c['sent_count'] ?? 0) ?></td><td><?= (int)($c['failed_count'] ?? 0) ?></td></tr><?php endforeach; ?>
<?php if (!$mine): ?><tr><td colspan="5">No campaigns yet.</td></tr><?php endif; ?></tbody></table></div><p class="be-note">“Accepted” means the hosting server accepted the message for processing; it does not confirm inbox delivery.</p></section>
</main></div></body></html>
