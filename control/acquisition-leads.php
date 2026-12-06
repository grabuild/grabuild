<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('acquisition_leads.json', []);
$error = '';
$notice = '';
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="grabuild-leads-' . gmdate('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\\xEF\\xBB\\xBF");
    fputcsv($out, ['Business name','Niche','City / Area','Website','Email','Phone','Google Maps','Main keyword','SEO problem','Status','Notes','Created']);
    foreach ($leads as $lead) fputcsv($out, [$lead['business_name']??'', $lead['niche']??'', $lead['city']??'', $lead['website']??'', $lead['email']??'', $lead['phone']??'', $lead['google_maps']??'', $lead['main_keyword']??'', $lead['seo_problem']??'', $lead['status']??'', $lead['notes']??'', $lead['created_at']??'']);
    fclose($out);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && csrf_valid()) {
    $deleteId = trim((string)($_POST['lead_id'] ?? ''));
    $before = count($leads);
    $leads = array_values(array_filter($leads, static fn($lead) => ($lead['id'] ?? '') !== $deleteId));
    if (count($leads) < $before && write_json('acquisition_leads.json', $leads)) {
        header('Location: acquisition-leads.php?deleted=1'); exit;
    }
    $error = 'Lead not found or could not be deleted.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $error = 'Your session expired. Reload the page and try again.';
}
function lead_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? 'add') !== 'delete')) {
    if (!csrf_valid()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        $name = trim((string)($_POST['business_name'] ?? ''));
        $niche = trim((string)($_POST['niche'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $website = trim((string)($_POST['website'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $maps = trim((string)($_POST['google_maps'] ?? ''));
        $keyword = trim((string)($_POST['main_keyword'] ?? ''));
        $problem = trim((string)($_POST['seo_problem'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($name === '' || strlen($name) > 180) $error = 'Enter a business name (up to 180 characters).';
        elseif ($niche === '' || strlen($niche) > 80) $error = 'Enter a business niche.';
        elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address or leave it blank.';
        elseif ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) $error = 'Enter a valid website URL including https://.';
        elseif ($maps !== '' && !filter_var($maps, FILTER_VALIDATE_URL)) $error = 'Enter a valid Google Maps URL.';
        else {
            $duplicate = false;
            foreach ($leads as $lead) {
                $sameNiche = strtolower(trim((string)($lead['niche'] ?? ''))) === strtolower($niche);
                $sameWebsite = $website !== '' && strtolower(rtrim((string)($lead['website'] ?? ''), '/')) === strtolower(rtrim($website, '/'));
                $sameEmail = $email !== '' && strtolower((string)($lead['email'] ?? '')) === $email;
                if ($sameNiche && ($sameWebsite || $sameEmail || strtolower(trim((string)($lead['business_name'] ?? ''))) === strtolower($name))) { $duplicate = true; break; }
            }
            if ($duplicate) $error = 'A matching business already exists in this niche.';
            else {
                $leads[] = [
                    'id' => 'LD-' . gmdate('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
                    'business_name' => $name, 'niche' => $niche, 'city' => $city,
                    'website' => $website, 'email' => $email, 'phone' => $phone,
                    'google_maps' => $maps, 'main_keyword' => $keyword, 'seo_problem' => $problem,
                    'status' => 'new', 'notes' => $notes,
                    'created_at' => gmdate('c'), 'updated_at' => gmdate('c')
                ];
                if (write_json('acquisition_leads.json', $leads)) {
                    header('Location: acquisition-leads.php?saved=1'); exit;
                }
                array_pop($leads);
                $error = 'Could not save this lead. Check private storage permissions.';
            }
        }
    }
}
if (isset($_GET['saved'])) $notice = 'Lead added successfully.';
elseif (isset($_GET['deleted'])) $notice = 'Lead deleted successfully.';
$q = trim((string)($_GET['q'] ?? ''));
$nicheFilter = trim((string)($_GET['niche'] ?? ''));
$filtered = array_reverse($leads);
if ($q !== '') $filtered = array_values(array_filter($filtered, static function($l) use ($q) {
    $hay = implode(' ', [(string)($l['business_name']??''),(string)($l['email']??''),(string)($l['website']??''),(string)($l['city']??''),(string)($l['main_keyword']??'')]);
    return stripos($hay, $q) !== false;
}));
if ($nicheFilter !== '') $filtered = array_values(array_filter($filtered, static fn($l) => (string)($l['niche']??'') === $nicheFilter));
$niches = array_values(array_unique(array_filter(array_map(static fn($l) => (string)($l['niche']??''), $leads))));
$csrf = csrf_token();
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Lead Database | Grabuild Control</title><link rel="stylesheet" href="assets/style.css?v=20261206">
<style>
.lead-layout{display:grid;grid-template-columns:minmax(280px,.8fr) minmax(0,1.5fr);gap:17px;margin-top:22px;align-items:start}
.lead-form,.lead-list{background:#fff;border:1px solid #E6EAF0;border-radius:15px;padding:21px;box-shadow:0 8px 28px rgba(31,45,61,.05);min-width:0}
.lead-form .eyebrow,.lead-list .eyebrow{margin:0 0 7px}.lead-form h2,.lead-list h2{font-size:21px}
.lead-form label{margin-top:13px}.lead-form input,.lead-form textarea,.lead-form select{font-size:13px;padding:11px 12px}
.lead-form button{margin-top:16px}.lead-form .hint{margin-bottom:0}
.lead-toolbar{display:flex;gap:8px;flex-wrap:wrap;margin:15px 0}.lead-toolbar input{flex:1;min-width:140px}.lead-toolbar select{width:auto;min-width:125px}
.lead-table-wrap{overflow:auto;border:1px solid #E6EAF0;border-radius:11px}
.lead-table{border-collapse:collapse;width:100%;min-width:680px;font-size:12px}
.lead-table th,.lead-table td{padding:11px 12px;border-bottom:1px solid #ECEEF2;text-align:left;vertical-align:top}
.lead-table th{background:#F8FAFC;color:#64748B;font-size:10px;text-transform:uppercase;letter-spacing:.05em}
.lead-table td strong{display:block;font-size:13px}.lead-table td small{display:block;color:#64748B;margin-top:3px}
.lead-empty{text-align:center;padding:28px;color:#64748B}
.lead-badge{display:inline-block;padding:4px 8px;border-radius:20px;background:#FFF0F2;color:#A33E55;font-size:10px;font-weight:700}
@media(max-width:1000px){.lead-layout{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Lead Database</h1><p class="muted topbar-subtitle">Add and organise business prospects for your SEO outreach.</p></div><span class="admin-pill"><?= count($leads) ?> leads</span></header>
<?php if($notice):?><div class="notice"><?=lead_h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=lead_h($error)?></div><?php endif;?>
<div class="lead-layout"><section class="lead-form"><p class="eyebrow">NEW PROSPECT</p><h2>Add a business lead</h2><form method="post"><input type="hidden" name="csrf" value="<?=lead_h($csrf)?>">
<label>Business name *</label><input name="business_name" maxlength="180" required placeholder="e.g. ABC Electrical Services">
<label>Niche *</label><input name="niche" maxlength="80" required list="niche-options" placeholder="Electricians"><datalist id="niche-options"><option>Electricians</option><option>Roofers</option><option>Tree Surgeons</option><option>Dentists</option></datalist>
<label>City / Area</label><input name="city" maxlength="120" placeholder="e.g. Manchester">
<label>Website</label><input type="url" name="website" maxlength="500" placeholder="https://example.co.uk">
<label>Email address</label><input type="email" name="email" maxlength="190" placeholder="hello@example.co.uk">
<label>Phone</label><input name="phone" maxlength="60">
<label>Google Maps URL</label><input type="url" name="google_maps" maxlength="1000">
<label>Main keyword</label><input name="main_keyword" maxlength="180" placeholder="electrician in Manchester">
<label>SEO problem noticed</label><textarea name="seo_problem" maxlength="2000" rows="3" placeholder="Briefly note the opportunity..."></textarea>
<label>Notes</label><textarea name="notes" maxlength="3000" rows="3"></textarea>
<button type="submit">Save lead</button><p class="hint">Duplicate checking is performed within the same niche.</p></form></section>
<section class="lead-list"><p class="eyebrow">PROSPECT DIRECTORY</p><h2>Saved leads</h2><form class="lead-toolbar" method="get"><input type="search" name="q" value="<?=lead_h($q)?>" placeholder="Search business, email, website or city"><select name="niche"><option value="">All niches</option><?php foreach($niches as $n):?><option value="<?=lead_h($n)?>" <?=$nicheFilter===$n?'selected':''?>><?=lead_h($n)?></option><?php endforeach;?></select><button type="submit" style="width:auto;margin:0;padding:10px 14px">Search</button><a class="text-link" style="padding:10px 8px" href="acquisition-leads.php?export=csv">Export CSV ↓</a></form>
<div class="lead-table-wrap"><table class="lead-table"><thead><tr><th>Business</th><th>Contact</th><th>Niche / Area</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if(!$filtered):?><tr><td colspan="5" class="lead-empty">No leads found. Add your first prospect using the form.</td></tr><?php else: foreach($filtered as $l):?><tr><td><strong><?=lead_h($l['business_name']??'')?></strong><small><?=lead_h($l['website']??'')?></small></td><td><?=lead_h($l['email']??'—')?><small><?=lead_h($l['phone']??'')?></small></td><td><?=lead_h($l['niche']??'')?> <small><?=lead_h($l['city']??'')?></small></td><td><span class="lead-badge"><?=lead_h(str_replace('_',' ',(string)($l['status']??'new')))?></span></td><td><form method="post" onsubmit="return confirm('Delete this lead? Related email and follow-up records may remain.')"><input type="hidden" name="csrf" value="<?=lead_h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="lead_id" value="<?=lead_h($l['id']??'')?>"><button type="submit" style="width:auto;margin:0;padding:6px 9px;background:#fff;color:#B83F59;border:1px solid #FFD5DD;font-size:11px">Delete</button></form></td></tr><?php endforeach;endif;?>
</tbody></table></div></section></div><footer>Grabuild Control Panel · Lead Database</footer></main></div></body></html>