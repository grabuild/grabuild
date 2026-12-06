<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$leads = read_json('acquisition_leads.json', []);
$campaigns = read_json('acquisition_campaigns.json', []);
$replies = read_json('acquisition_replies.json', []);
$followups = read_json('acquisition_followups.json', []);
$error = '';
$notice = '';
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="grabuild-leads-' . gmdate('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Business name','Niche','City / Area','Website','Email','Phone','Google Maps','Main keyword','SEO problem','Status','Notes','Created']);
    $csvSafe = static function($value): string { $value = (string)$value; return preg_match('/^[\\s]*[=+@\\-]/u', $value) ? "'" . $value : $value; };
    foreach ($leads as $lead) fputcsv($out, array_map($csvSafe, [$lead['business_name']??'', $lead['niche']??'', $lead['city']??'', $lead['website']??'', $lead['email']??'', $lead['phone']??'', $lead['google_maps']??'', $lead['main_keyword']??'', $lead['seo_problem']??'', $lead['status']??'', $lead['notes']??'', $lead['created_at']??'']));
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? 'add'), ['add','edit'], true)) {
    if (!csrf_valid()) {
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        $action = (string)($_POST['action'] ?? 'add');
        $editId = trim((string)($_POST['lead_id'] ?? ''));
        $name = trim((string)($_POST['business_name'] ?? ''));
        $niche = trim((string)($_POST['niche'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $website = trim((string)($_POST['website'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $status = trim((string)($_POST['status'] ?? 'new'));
        $validStatuses = ['new','contacted','email_sent','email_opened','followup_due','interested','not_interested','audit_requested','audit_in_progress','audit_sent','converted'];
        $maps = trim((string)($_POST['google_maps'] ?? ''));
        $keyword = trim((string)($_POST['main_keyword'] ?? ''));
        $problem = trim((string)($_POST['seo_problem'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        if ($name === '' || strlen($name) > 180) $error = 'Enter a business name (up to 180 characters).';
        elseif ($niche === '' || strlen($niche) > 80) $error = 'Enter a business niche.';
        elseif (!in_array($status, $validStatuses, true)) $error = 'Choose a valid lead status.';
        elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Enter a valid email address or leave it blank.';
        elseif ($website !== '' && (!filter_var($website, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($website, PHP_URL_SCHEME)), ['http','https'], true))) $error = 'Enter a valid website URL including https://.';
        elseif ($maps !== '' && (!filter_var($maps, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($maps, PHP_URL_SCHEME)), ['http','https'], true))) $error = 'Enter a valid Google Maps URL.';
        else {
            $duplicate = false;
            foreach ($leads as $lead) {
                if ($action === 'edit' && ($lead['id'] ?? '') === $editId) continue;
                $sameNiche = strtolower(trim((string)($lead['niche'] ?? ''))) === strtolower($niche);
                $sameWebsite = $website !== '' && strtolower(rtrim((string)($lead['website'] ?? ''), '/')) === strtolower(rtrim($website, '/'));
                $sameEmail = $email !== '' && strtolower((string)($lead['email'] ?? '')) === $email;
                if ($sameNiche && ($sameWebsite || $sameEmail || strtolower(trim((string)($lead['business_name'] ?? ''))) === strtolower($name))) { $duplicate = true; break; }
            }
            if ($duplicate) $error = 'A matching business already exists in this niche.';
            else {
                $found = false;
                foreach ($leads as &$lead) {
                    if ($action === 'edit' && ($lead['id'] ?? '') === $editId) {
                        $lead = array_merge($lead, ['business_name'=>$name,'niche'=>$niche,'city'=>$city,'website'=>$website,'email'=>$email,'phone'=>$phone,'google_maps'=>$maps,'main_keyword'=>$keyword,'seo_problem'=>$problem,'notes'=>$notes,'status'=>$status,'updated_at'=>gmdate('c')]);
                        $found = true; break;
                    }
                }
                unset($lead);
                if ($action === 'add') {
                    $leads[] = ['id'=>'LD-'.gmdate('ymd').'-'.strtoupper(bin2hex(random_bytes(3))),'business_name'=>$name,'niche'=>$niche,'city'=>$city,'website'=>$website,'email'=>$email,'phone'=>$phone,'google_maps'=>$maps,'main_keyword'=>$keyword,'seo_problem'=>$problem,'status'=>$status,'notes'=>$notes,'created_at'=>gmdate('c'),'updated_at'=>gmdate('c')];
                    $found = true;
                }
                if ($found && write_json('acquisition_leads.json', $leads)) { header('Location: acquisition-leads.php?'.($action==='edit'?'updated=1':'saved=1')); exit; }
                $error = $found ? 'Could not save this lead. Check private storage permissions.' : 'Lead to edit was not found.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import') {
    if (!csrf_valid()) $error = 'Your session expired. Reload the page and try again.';
    elseif (!isset($_FILES['lead_csv']) || ($_FILES['lead_csv']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) $error = 'Choose a valid CSV file to import.';
    elseif ((int)($_FILES['lead_csv']['size'] ?? 0) > 2097152) $error = 'CSV file must be 2 MB or smaller.';
    else {
        $fh = fopen((string)$_FILES['lead_csv']['tmp_name'], 'rb');
        $firstLine = $fh ? (string)fgets($fh) : '';
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',') && substr_count($firstLine, ';') >= substr_count($firstLine, "\\t")) ? ';' : ((substr_count($firstLine, "\\t") > substr_count($firstLine, ',')) ? "\\t" : ',');
        if ($fh) rewind($fh);
        $rawHeader = $fh ? fgetcsv($fh, 0, $delimiter) : false;
        $normaliseHeader = static function($value): string {
            $value = strtolower(trim(preg_replace('/^\\xEF\\xBB\\xBF/', '', (string)$value)));
            $key = preg_replace('/[^a-z0-9]+/', '', $value);
            $aliases = [
                'businessname' => 'business name', 'companyname' => 'business name',
                'business' => 'business name', 'company' => 'business name',
                'niche' => 'niche', 'industry' => 'niche', 'trade' => 'niche',
                'businessniche' => 'niche', 'cityarea' => 'city / area',
                'location' => 'city / area', 'town' => 'city / area',
                'emailaddress' => 'email', 'websiteurl' => 'website',
                'phonenumber' => 'phone', 'googlemapsurl' => 'google maps',
                'primarykeyword' => 'main keyword', 'keyword' => 'main keyword',
                'seoissue' => 'seo problem', 'seoissues' => 'seo problem'
            ];
            return $aliases[$key] ?? strtolower(trim((string)$value));
        };
        $header = is_array($rawHeader) ? array_map($normaliseHeader, $rawHeader) : [];
        $required = ['business name','niche'];
        if (!$fh || count(array_intersect($required, $header)) !== 2) $error = 'We could not identify the required columns. Please include Business name (or Company Name) and Niche (or Industry) in the first row. You can also download an example CSV using Export CSV.';
        else {
            $added = 0; $line = 1;
            while (($row = fgetcsv($fh, 0, $delimiter)) !== false && $added < 500) {
                $line++;
                if (count($row) !== count($header)) continue;
                $data = array_combine($header, array_map(static fn($v)=>trim((string)$v), $row));
                $name = $data['business name'] ?? ''; $niche = $data['niche'] ?? '';
                $email = strtolower($data['email'] ?? ''); $website = $data['website'] ?? '';
                if ($name === '' || $niche === '' || strlen($name)>180 || strlen($niche)>80 ||
                    strlen($data['city / area']??'')>120 || strlen($data['phone']??'')>60 ||
                    strlen($data['main keyword']??'')>180 || strlen($data['seo problem']??'')>2000 ||
                    strlen($data['notes']??'')>3000) continue;
                if ($email !== '' && !filter_var($email,FILTER_VALIDATE_EMAIL)) continue;
                if ($website !== '' && (!filter_var($website,FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($website,PHP_URL_SCHEME)),['http','https'],true))) continue;
                $mapsUrl = $data['google maps']??'';
                if ($mapsUrl !== '' && (!filter_var($mapsUrl,FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($mapsUrl,PHP_URL_SCHEME)),['http','https'],true))) continue;
                $dup = false;
                foreach ($leads as $existing) {
                    if (strtolower(trim((string)($existing['niche']??''))) === strtolower($niche) &&
                        (($website !== '' && strtolower(rtrim((string)($existing['website']??''),'/')) === strtolower(rtrim($website,'/'))) ||
                         ($email !== '' && strtolower((string)($existing['email']??'')) === $email) ||
                         strtolower(trim((string)($existing['business_name']??''))) === strtolower($name))) { $dup=true; break; }
                }
                if ($dup) continue;
                $leads[] = ['id'=>'LD-'.gmdate('ymd').'-'.strtoupper(bin2hex(random_bytes(3))),'business_name'=>$name,'niche'=>$niche,'city'=>$data['city / area']??'','website'=>$website,'email'=>$email,'phone'=>$data['phone']??'','google_maps'=>$mapsUrl,'main_keyword'=>$data['main keyword']??'','seo_problem'=>$data['seo problem']??'','status'=>'new','notes'=>$data['notes']??'','created_at'=>gmdate('c'),'updated_at'=>gmdate('c')];
                $added++;
            }
            fclose($fh);
            if ($added && write_json('acquisition_leads.json',$leads)) { header('Location: acquisition-leads.php?imported='.$added); exit; }
            elseif ($added === 0) $error = 'No new valid leads found. Check the CSV columns and duplicates.';
            else $error = 'Could not save imported leads.';
        }
        if (is_resource($fh)) fclose($fh);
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
$editLead = null;
$editId = trim((string)($_GET['edit'] ?? ''));
if ($editId !== '') foreach ($leads as $candidate) if (($candidate['id'] ?? '') === $editId) { $editLead = $candidate; break; }
if (isset($_GET['updated'])) $notice = 'Lead updated successfully.';
elseif (isset($_GET['imported'])) $notice = (int)$_GET['imported'] . ' leads imported successfully.';
$csrf = csrf_token();
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Lead Database | Grabuild Control</title><link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.lead-layout{display:grid;grid-template-columns:minmax(280px,.8fr) minmax(0,1.5fr);gap:17px;margin-top:22px;align-items:start}
.lead-form,.lead-list{background:#fff;border:1px solid #E6EAF0;border-radius:15px;padding:21px;box-shadow:0 8px 28px rgba(31,45,61,.05);min-width:0}
.lead-form .eyebrow,.lead-list .eyebrow{margin:0 0 7px}.lead-form h2,.lead-list h2{font-size:21px}
.lead-form label{margin-top:13px}.lead-form input,.lead-form textarea,.lead-form select{font-size:13px;padding:11px 12px}
.lead-form button{margin-top:16px}.lead-form .hint{margin-bottom:0}
.lead-toolbar{display:flex;gap:8px;flex-wrap:wrap;margin:15px 0}.lead-toolbar input{flex:1;min-width:140px}.lead-toolbar select{width:auto;min-width:125px}
.lead-table-wrap{overflow:auto;border:1px solid #E6EAF0;border-radius:11px}
.lead-table{border-collapse:separate;border-spacing:0;width:100%;min-width:1120px;font-size:12px}
.lead-table th,.lead-table td{padding:10px 11px;border-bottom:1px solid #E8EDF3;text-align:left;vertical-align:middle;white-space:nowrap}
.lead-table th{background:#F8FAFC;color:#64748B;font-size:10px;text-transform:uppercase;letter-spacing:.05em;position:sticky;top:0;z-index:1}
.lead-table tbody tr{cursor:pointer;transition:filter .15s ease,box-shadow .15s ease}
.lead-table tbody tr:hover{filter:brightness(.975);box-shadow:inset 3px 0 0 #64748B}
.lead-table td strong{display:inline;font-size:12px}.lead-table td small{display:inline;color:#64748B;margin:0 0 0 7px}
.lead-table td:first-child{min-width:190px}.lead-table td:nth-child(2){min-width:190px}.lead-table td:nth-child(3){min-width:135px}
.lead-table tr.status-row-new{background:#F7F8FA}
.lead-table tr.status-row-contacted,.lead-table tr.status-row-email_sent{background:#EEF5FF}
.lead-table tr.status-row-email_opened{background:#ECF9F0}
.lead-table tr.status-row-followup_due{background:#FFF5E9}
.lead-table tr.status-row-interested,.lead-table tr.status-row-audit_requested,.lead-table tr.status-row-audit_in_progress,.lead-table tr.status-row-audit_sent{background:#F5F0FF}
.lead-table tr.status-row-not_interested{background:#FFF0F1}
.lead-table tr.status-row-converted{background:#E8F8EF}
.lead-table tbody tr:last-child td{border-bottom:0}
.lead-table .row-actions{white-space:nowrap}
.lead-table .row-actions a,.lead-table .row-actions button{position:relative;z-index:2}
.lead-metric{font-weight:750;color:#344054}.lead-metric.muted{color:#98A2B3;font-weight:500}
.lead-open-link{color:#B83F59;font-weight:700;text-decoration:none}
.lead-empty{text-align:center;padding:28px;color:#64748B}
.lead-toolbar .tool-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;border-radius:9px;font-weight:650;text-decoration:none;white-space:nowrap}
.lead-toolbar .tool-btn svg,.lead-back svg{width:16px;height:16px;flex:none}
.lead-toolbar .tool-btn.export{padding:9px 12px;background:#F1F5F9;color:#344054;border:1px solid #E2E8F0}
.lead-toolbar .tool-btn.import{padding:10px 14px;background:#263B55;color:#fff;border:1px solid #263B55}
.lead-toolbar .tool-btn.search{padding:10px 14px}
.lead-back{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border:1px solid #E2E8F0;border-radius:9px;background:#fff;color:#344054;text-decoration:none;font-size:13px;font-weight:650}
.lead-back:hover,.lead-toolbar .tool-btn.export:hover{background:#F8FAFC}
.csv-help{display:flex;gap:10px;align-items:flex-start;margin:12px 0 15px;padding:12px 13px;border:1px solid #E2EAF5;border-radius:10px;background:#F7FAFE;color:#526174;font-size:12px;line-height:1.55}
.csv-help svg{width:18px;height:18px;flex:none;color:#4775A8;margin-top:1px}
.csv-help strong{color:#344054}
.lead-import-form{padding:12px;border:1px dashed #CBD5E1;border-radius:11px;background:#FBFCFE}
.lead-import-form input[type=file]{min-width:0;max-width:100%;font-size:12px}
@media(max-width:560px){.lead-toolbar .tool-btn{flex:1}.lead-import-form{align-items:stretch}.lead-import-form input[type=file]{width:100%}}
.lead-badge{display:inline-block;padding:4px 8px;border-radius:20px;background:#F2F4F7;color:#475467;font-size:10px;font-weight:700}.lead-badge.status-email_sent{background:#EAF2FF;color:#2457A6}.lead-badge.status-email_opened{background:#E8F8EF;color:#187044}.lead-badge.status-followup_due{background:#FFF3E5;color:#A85B12}.lead-badge.status-interested,.lead-badge.status-audit_requested,.lead-badge.status-audit_in_progress,.lead-badge.status-audit_sent{background:#F1EAFE;color:#6941A5}.lead-badge.status-converted{background:#DDF7E8;color:#11633C}.lead-badge.status-not_interested{background:#F2F4F7;color:#667085}
@media(max-width:1000px){.lead-layout{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav><a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Lead Database</h1><p class="muted topbar-subtitle">Add and organise business prospects for your SEO outreach.</p></div><span class="admin-pill"><?= count($leads) ?> leads</span></header>
<p style="margin:0 0 14px"><a class="lead-back" href="acquisition.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>Back to Client Acquisition</a></p><?php if($notice):?><div class="notice"><?=lead_h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=lead_h($error)?></div><?php endif;?>
<div class="lead-layout"><section class="lead-form"><p class="eyebrow"><?= $editLead ? 'EDIT PROSPECT' : 'NEW PROSPECT' ?></p><h2><?= $editLead ? 'Update business lead' : 'Add a business lead' ?></h2><form method="post"><input type="hidden" name="csrf" value="<?=lead_h($csrf)?>"><input type="hidden" name="action" value="<?= $editLead ? 'edit' : 'add' ?>"><?php if($editLead):?><input type="hidden" name="lead_id" value="<?=lead_h($editLead['id'])?>"><?php endif;?>
<label>Business name *</label><input name="business_name" maxlength="180" required placeholder="e.g. ABC Electrical Services" value="<?=lead_h($editLead['business_name']??'')?>">
<label>Niche *</label><input name="niche" maxlength="80" required list="niche-options" placeholder="Electricians" value="<?=lead_h($editLead['niche']??'')?>"><datalist id="niche-options"><option>Electricians</option><option>Roofers</option><option>Tree Surgeons</option><option>Dentists</option></datalist>
<label>City / Area</label><input name="city" maxlength="120" placeholder="e.g. Manchester" value="<?=lead_h($editLead['city']??'')?>">
<label>Website</label><input type="url" name="website" maxlength="500" placeholder="https://example.co.uk" value="<?=lead_h($editLead['website']??'')?>">
<label>Email address</label><input type="email" name="email" maxlength="190" placeholder="hello@example.co.uk" value="<?=lead_h($editLead['email']??'')?>">
<label>Phone</label><input name="phone" maxlength="60" value="<?=lead_h($editLead['phone']??'')?>">
<label>Lead status</label><select name="status"><?php foreach(['new'=>'New','contacted'=>'Contacted','email_sent'=>'Email sent','email_opened'=>'Email opened','followup_due'=>'Follow-up due','interested'=>'Interested','not_interested'=>'Not interested','audit_requested'=>'Audit requested','audit_in_progress'=>'Audit in progress','audit_sent'=>'Audit sent','converted'=>'Converted'] as $sv=>$sl):?><option value="<?=lead_h($sv)?>" <?=($editLead['status']??'new')===$sv?'selected':''?>><?=lead_h($sl)?></option><?php endforeach;?></select>
<label>Google Maps URL</label><input type="url" name="google_maps" maxlength="1000" value="<?=lead_h($editLead['google_maps']??'')?>">
<label>Main keyword</label><input name="main_keyword" maxlength="180" placeholder="electrician in Manchester" value="<?=lead_h($editLead['main_keyword']??'')?>">
<label>SEO problem noticed</label><textarea name="seo_problem" maxlength="2000" rows="3" placeholder="Briefly note the opportunity..."><?=lead_h($editLead['seo_problem']??'')?></textarea>
<label>Notes</label><textarea name="notes" maxlength="3000" rows="3"><?=lead_h($editLead['notes']??'')?></textarea>
<div style="display:flex;gap:9px;align-items:center;flex-wrap:wrap"><button type="submit"><?= $editLead ? 'Update lead' : 'Save lead' ?></button><button type="reset" style="width:auto;background:#fff;color:#475467;border:1px solid #DCE2EA">Clear form</button><?php if($editLead):?><a class="text-link" href="acquisition-leads.php">Cancel edit</a><?php endif;?></div><p class="hint">Duplicate checking is performed within the same niche.</p></form></section>
<section class="lead-list"><p class="eyebrow">PROSPECT DIRECTORY</p><h2>Saved leads</h2><form class="lead-toolbar" method="get"><input type="search" name="q" value="<?=lead_h($q)?>" placeholder="Search business, email, website or city"><select name="niche"><option value="">All niches</option><?php foreach($niches as $n):?><option value="<?=lead_h($n)?>" <?=$nicheFilter===$n?'selected':''?>><?=lead_h($n)?></option><?php endforeach;?></select><button class="tool-btn search" type="submit" style="width:auto;margin:0"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>Search</button><a class="tool-btn export" href="acquisition-leads.php?export=csv"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4"/><path d="M5 17v3h14v-3"/></svg>Export CSV</a></form>
<div class="csv-help"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg><div><strong>Import your prospect list</strong><br>Required columns: Business name + Niche. Company Name and Industry are also accepted. Comma, semicolon and tab-separated CSV files are supported.</div></div><form method="post" enctype="multipart/form-data" class="lead-toolbar lead-import-form"><input type="hidden" name="csrf" value="<?=lead_h($csrf)?>"><input type="hidden" name="action" value="import"><input type="file" name="lead_csv" accept=".csv,text/csv" required><button class="tool-btn import" type="submit" style="width:auto;margin:0"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m-4 4 4-4 4 4"/><path d="M5 14v6h14v-6"/></svg>Import CSV</button></form><div class="lead-table-wrap"><table class="lead-table"><thead><tr><th>Business</th><th>Contact</th><th>Niche / Area</th><th>Status</th><th>Email sent</th><th>Opens</th><th>Replies</th><th>Follow-ups</th><th>Action</th></tr></thead><tbody>
<?php if(!$filtered):?><tr><td colspan="9" class="lead-empty">No leads found. Add your first prospect using the form.</td></tr><?php else: foreach($filtered as $l): $lid=(string)($l['id']??''); $rowStatus=(string)($l['status']??'new'); $leadEmails=array_values(array_filter($campaigns,static fn($x)=>($x['lead_id']??'')===$lid && !empty($x['sent_at']))); $leadOpens=array_sum(array_map(static fn($x)=>(int)($x['open_count']??0),$leadEmails)); $leadReplies=count(array_filter($replies,static fn($x)=>($x['lead_id']??'')===$lid && ($x['reply_type']??'')!=='no_reply')); $leadFollowupRows=array_values(array_filter($followups,static fn($x)=>($x['lead_id']??'')===$lid)); $leadFollowups=count($leadFollowupRows); $leadFollowupsDone=count(array_filter($leadFollowupRows,static fn($x)=>($x['status']??'pending')==='done')); ?><tr class="status-row-<?=lead_h($rowStatus)?>" data-lead-url="acquisition-lead-view.php?id=<?=rawurlencode($lid)?>" tabindex="0" role="link" aria-label="View <?=lead_h($l['business_name']??'')?> overview"><td><strong><?=lead_h($l['business_name']??'')?></strong><small><?=lead_h($l['website']??'')?></small></td><td><?=lead_h($l['email']??'—')?><small><?=lead_h($l['phone']??'')?></small></td><td><?=lead_h($l['niche']??'')?> <small><?=lead_h($l['city']??'')?></small></td><td><span class="lead-badge status-<?=lead_h($rowStatus)?>"><?=lead_h(['new'=>'New','contacted'=>'Contacted','email_sent'=>'Email sent','email_opened'=>'Email opened','followup_due'=>'Follow-up due','interested'=>'Interested','not_interested'=>'Not interested','audit_requested'=>'Audit requested','audit_in_progress'=>'Audit in progress','audit_sent'=>'Audit sent','converted'=>'Converted'][$rowStatus] ?? 'New')?></span></td><td><span class="lead-metric"><?=count($leadEmails)?></span> <small><?=count($leadEmails)?'sent':'Not sent'?></small></td><td><span class="lead-metric <?=$leadOpens?'':'muted'?>"><?=$leadOpens?></span> <small>detected</small></td><td><span class="lead-metric <?=$leadReplies?'':'muted'?>"><?=$leadReplies?></span></td><td><span class="lead-metric <?=$leadFollowups?'':'muted'?>"><?=$leadFollowupsDone?>/<?=$leadFollowups?></span> <small>done</small></td><td class="row-actions"><a class="lead-open-link" href="acquisition-lead-view.php?id=<?=rawurlencode($lid)?>">Overview ↗</a><a class="text-link" href="acquisition-leads.php?edit=<?=rawurlencode($lid)?>" style="display:inline-block;margin-left:9px">Edit</a><form method="post" style="display:inline" onsubmit="return confirm('Delete this lead? Related email and follow-up records may remain.')"><input type="hidden" name="csrf" value="<?=lead_h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="lead_id" value="<?=lead_h($lid)?>"><button type="submit" style="width:auto;margin:0 0 0 7px;padding:6px 9px;background:#fff;color:#B83F59;border:1px solid #FFD5DD;font-size:11px">Delete</button></form></td></tr><?php endforeach;endif;?>
</tbody></table></div></section></div><footer>Grabuild Control Panel · Lead Database</footer></main></div><script>document.querySelectorAll(".lead-table tbody tr[data-lead-url]").forEach(function(row){function openLead(){window.location.href=row.getAttribute("data-lead-url");}row.addEventListener("click",function(event){if(event.target.closest("a,button,form,input,select,textarea"))return;openLead();});row.addEventListener("keydown",function(event){if((event.key==="Enter"||event.key===" ")&&event.target===row){event.preventDefault();openLead();}});});</script><script src="assets/sidebar.js?v=20261206-nav" defer></script></body></html>