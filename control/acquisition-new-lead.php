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
                if ($found && write_json('acquisition_leads.json', $leads)) { header('Location: acquisition-new-lead.php?'.($action==='edit'?'updated=1':'saved=1')); exit; }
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
<!doctype html><html lang="en-GB"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Add Business Lead | Grabuild Control</title><link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>.new-lead-wrap{max-width:850px;margin:22px auto}.new-lead-wrap .lead-form{width:100%}</style></head><body><div class="app-shell">
<aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p><nav aria-label="Admin navigation">
<a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a class="active" href="acquisition.php">Client Acquisition</a></nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CLIENT ACQUISITION</p><h1>Add Business Lead</h1><p class="muted topbar-subtitle">Save a new prospect before starting email outreach.</p></div><span class="admin-pill"><?= count($leads) ?> leads</span></header>
<p style="margin:0 0 14px"><a class="lead-back" href="acquisition.php">← Back to Client Acquisition</a></p>
<?php if($notice):?><div class="notice"><?=lead_h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=lead_h($error)?></div><?php endif;?>
<div class="new-lead-wrap"><section class="lead-form"><p class="eyebrow"><?= $editLead ? 'EDIT PROSPECT' : 'NEW PROSPECT' ?></p><h2><?= $editLead ? 'Update business lead' : 'Add a business lead' ?></h2><form method="post"><input type="hidden" name="csrf" value="<?=lead_h($csrf)?>"><input type="hidden" name="action" value="<?= $editLead ? 'edit' : 'add' ?>"><?php if($editLead):?><input type="hidden" name="lead_id" value="<?=lead_h($editLead['id'])?>"><?php endif;?>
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
<div style="display:flex;gap:9px;align-items:center;flex-wrap:wrap"><button type="submit"><?= $editLead ? 'Update lead' : 'Save lead' ?></button><button type="reset" style="width:auto;background:#fff;color:#475467;border:1px solid #DCE2EA">Clear form</button><?php if($editLead):?><a class="text-link" href="acquisition-leads.php">Cancel edit</a><?php endif;?></div><p class="hint">Duplicate checking is performed within the same niche.</p></form></section></div>
<footer>Grabuild Control Panel · Add Business Lead</footer></main></div><script src="assets/sidebar.js?v=20261206-nav" defer></script></body></html>