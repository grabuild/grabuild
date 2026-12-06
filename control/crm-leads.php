<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('crm_leads.json', []);
$niches = read_json('crm_niches.json', ['Electricians','Roofers','Tree Surgeons','Dentists']);
$niches = array_values(array_unique(array_filter(array_map('strval', $niches))));
$error = ''; $notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Reload and try again.';
    else {
        $name = trim((string)($_POST['business_name'] ?? ''));
        $niche = trim((string)($_POST['niche'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $website = trim((string)($_POST['website'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $maps = trim((string)($_POST['google_maps'] ?? ''));
        $keyword = trim((string)($_POST['main_keyword'] ?? ''));
        $problem = trim((string)($_POST['seo_problem'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($name === '' || strlen($name) > 190) $error = 'Enter a business name (up to 190 characters).';
        elseif (!in_array($niche, $niches, true)) $error = 'Choose a valid niche.';
        elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address.';
        elseif ($website !== '' && !filter_var($website, FILTER_VALIDATE_URL)) $error = 'Enter a valid website URL including https://.';
        elseif ($maps !== '' && !filter_var($maps, FILTER_VALIDATE_URL)) $error = 'Enter a valid Google Maps URL.';
        else {
            foreach ($leads as $lead) {
                if (($lead['niche'] ?? '') !== $niche) continue;
                $sameEmail = $email !== '' && strtolower((string)($lead['email'] ?? '')) === $email;
                $sameWebsite = $website !== '' && strtolower(rtrim((string)($lead['website'] ?? ''), '/')) === strtolower(rtrim($website, '/'));
                if ($sameEmail || $sameWebsite) { $error = 'This business already exists in the selected niche.'; break; }
            }
        }
        if ($error === '') {
            array_unshift($leads, [
                'id' => 'GBL-' . strtoupper(bin2hex(random_bytes(5))),
                'business_name' => $name, 'niche' => $niche, 'city' => $city,
                'website' => $website, 'google_maps' => $maps, 'email' => $email,
                'phone' => $phone, 'main_keyword' => $keyword, 'seo_problem' => $problem,
                'status' => 'New Lead', 'notes' => $notes,
                'created_at' => gmdate('c'), 'created_by' => (string)($_SESSION['admin_email'] ?? 'admin')
            ]);
            if (write_json('crm_leads.json', $leads)) { header('Location: crm-leads.php?added=1'); exit; }
            $error = 'Could not save the lead. Check private storage permissions.';
        }
    }
}
if (isset($_GET['added'])) $notice = 'Lead added successfully.';
$filter = trim((string)($_GET['niche'] ?? ''));
$search = trim((string)($_GET['q'] ?? ''));
$shown = array_values(array_filter($leads, static function($lead) use ($filter, $search): bool {
    if ($filter !== '' && ($lead['niche'] ?? '') !== $filter) return false;
    if ($search !== '') {
        $haystack = implode(' ', array_map('strval', [$lead['business_name'] ?? '',$lead['email'] ?? '',$lead['website'] ?? '',$lead['city'] ?? '']));
        if (stripos($haystack, $search) === false) return false;
    }
    return true;
}));
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Lead Database | Grabuild</title><link rel="stylesheet" href="assets/style.css?v=20261206">
<style>
.lead-layout{display:grid;grid-template-columns:minmax(280px,.72fr) minmax(0,1.6fr);gap:17px;margin-top:22px;align-items:start}.lead-form,.lead-list{background:#fff;border:1px solid #E6EAF0;border-radius:15px;padding:21px;box-shadow:0 8px 28px rgba(31,45,61,.04);min-width:0}.lead-form .eyebrow,.lead-list .eyebrow{margin:0 0 8px}.lead-form h2,.lead-list h2{font-size:21px}.lead-form label{margin-top:12px}.lead-form input,.lead-form select,.lead-form textarea{font-size:13px;padding:10px 11px}.lead-form button{margin-top:15px}.lead-toolbar{display:flex;gap:9px;flex-wrap:wrap;margin:14px 0}.lead-toolbar input,.lead-toolbar select{max-width:230px;padding:10px}.lead-toolbar button{width:auto;margin:0;padding:10px 15px}.lead-table-wrap{overflow:auto}.lead-table{width:100%;border-collapse:collapse;min-width:680px}.lead-table th,.lead-table td{padding:11px 9px;border-bottom:1px solid #EDF0F3;text-align:left;vertical-align:top;font-size:12px}.lead-table th{color:#87909D;font-size:10px;text-transform:uppercase;letter-spacing:.05em}.lead-table small{display:block;color:#87909D;margin-top:4px;overflow-wrap:anywhere}.lead-pill{display:inline-block;padding:5px 8px;border-radius:20px;background:#FFF0F2;color:#A83E56;font-size:10px;font-weight:700;white-space:nowrap}.lead-count{font-size:12px;color:#64748B}.lead-form .hint{margin:4px 0 8px}@media(max-width:1000px){.lead-layout{grid-template-columns:1fr}}@media(max-width:600px){.lead-form,.lead-list{padding:15px}.lead-toolbar>*{max-width:none!important;width:100%}}
</style></head><body><div class="app-shell">
<aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a class="active" href="crm.php">Client Acquisition</a><a href="crm-leads.php">Lead Database</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Lead Database</h1></div><span class="admin-pill"><?= count($leads) ?> leads</span></header>
<?php if($notice):?><div class="notice"><?=h($notice)?></div><?php endif?><?php if($error):?><div class="notice error"><?=h($error)?></div><?php endif?>
<div class="lead-layout">
<section class="lead-form"><p class="eyebrow">NEW PROSPECT</p><h2>Add a business lead</h2><form method="post"><input type="hidden" name="csrf" value="<?=h(csrf_token())?>">
<label>Business Name *</label><input name="business_name" maxlength="190" required>
<label>Niche *</label><select name="niche" required><option value="">Choose niche</option><?php foreach($niches as $n):?><option value="<?=h($n)?>"><?=h($n)?></option><?php endforeach?></select>
<label>Website</label><input type="url" name="website" placeholder="https://example.co.uk">
<label>Email</label><input type="email" name="email" placeholder="hello@example.co.uk">
<label>Phone</label><input name="phone">
<label>City</label><input name="city">
<label>Google Maps URL</label><input type="url" name="google_maps">
<label>Main Keyword</label><input name="main_keyword">
<label>SEO Problem</label><textarea name="seo_problem" rows="2"></textarea>
<label>Notes</label><textarea name="notes" rows="2"></textarea>
<p class="hint">Duplicate check applies within the selected niche. The same business may be added to a different niche.</p>
<button type="submit">Save Lead</button></form></section>
<section class="lead-list"><p class="eyebrow">PROSPECT LIST</p><h2>All leads</h2><p class="lead-count">Showing <?=count($shown)?> of <?=count($leads)?> saved leads</p>
<form class="lead-toolbar" method="get"><input name="q" value="<?=h($search)?>" placeholder="Search business, email, website or city"><select name="niche"><option value="">All niches</option><?php foreach($niches as $n):?><option value="<?=h($n)?>" <?=$filter===$n?'selected':''?>><?=h($n)?></option><?php endforeach?></select><button type="submit">Filter</button></form>
<div class="lead-table-wrap"><table class="lead-table"><thead><tr><th>Business</th><th>Niche / City</th><th>Contact</th><th>Status</th><th>Added</th></tr></thead><tbody>
<?php if(!$shown):?><tr><td colspan="5" class="muted">No leads found. Add a business or change your search.</td></tr><?php else:foreach($shown as $l):?><tr><td><strong><?=h((string)($l['business_name']??'—'))?></strong><small><?=h((string)($l['website']??''))?></small></td><td><?=h((string)($l['niche']??''))?><small><?=h((string)($l['city']??''))?></small></td><td><?=h((string)($l['email']??'—'))?><small><?=h((string)($l['phone']??''))?></small></td><td><span class="lead-pill"><?=h((string)($l['status']??'New Lead'))?></span></td><td><?=h(substr((string)($l['created_at']??''),0,10))?></td></tr><?php endforeach;endif?>
</tbody></table></div></section></div><footer>Grabuild Control Panel · Private prospect database</footer></main></div></body></html>
