<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

function nova_check_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function nova_limit_label(string $key): string {
    $value = trim((string) ini_get($key));
    return $value === '' ? 'Not reported' : $value;
}
function nova_status(bool $ok, string $yes = 'Available', string $no = 'Not available'): string {
    return $ok ? $yes : $no;
}

$checks = [
    'cURL' => extension_loaded('curl'),
    'JSON' => extension_loaded('json'),
    'Multibyte string' => extension_loaded('mbstring'),
    'File information' => extension_loaded('fileinfo'),
    'SQLite3' => extension_loaded('sqlite3'),
    'PDO SQLite' => extension_loaded('pdo_sqlite'),
    'OpenSSL' => extension_loaded('openssl'),
];
$disabledRaw = (string) ini_get('disable_functions');
$disabled = array_filter(array_map('trim', explode(',', $disabledRaw)));
$privateWritable = is_dir($PRIVATE_DIR) && is_writable($PRIVATE_DIR);
$freeBytes = @disk_free_space($PRIVATE_DIR);
$freeLabel = is_float($freeBytes) || is_int($freeBytes)
    ? number_format($freeBytes / 1024 / 1024 / 1024, 2) . ' GB'
    : 'Not reported';

function nova_read_first(string $path): string {
    if (!is_readable($path)) return '';
    $value = @file_get_contents($path);
    return is_string($value) ? trim($value) : '';
}
function nova_mem_value(string $key): ?float {
    $raw = nova_read_first('/proc/meminfo');
    if ($raw === '') return null;
    if (preg_match('/^' . preg_quote($key, '/') . ':\\s+(\\d+)\\s+kB$/mi', $raw, $m)) return ((float)$m[1]) / 1024;
    return null;
}
function nova_cgroup_limit(): ?float {
    $paths = ['/sys/fs/cgroup/memory.max', '/sys/fs/cgroup/memory/memory.limit_in_bytes'];
    foreach ($paths as $path) {
        $v = nova_read_first($path);
        if ($v !== '' && $v !== 'max' && is_numeric($v)) {
            $n = (float)$v;
            if ($n > 0 && $n < 9.0e18) return $n / 1024 / 1024;
        }
    }
    return null;
}
$memTotal = nova_mem_value('MemTotal');
$memAvailable = nova_mem_value('MemAvailable');
$cgroupMem = nova_cgroup_limit();
$cpuCount = 0;
$cpuInfo = nova_read_first('/proc/cpuinfo');
if ($cpuInfo !== '' && preg_match_all('/^processor\\s*:/mi', $cpuInfo, $cpuMatches)) $cpuCount = count($cpuMatches[0]);
$arch = php_uname('m');
$cpuQuota = nova_read_first('/sys/fs/cgroup/cpu.max');
$cpuQuotaLabel = 'Not exposed';
if ($cpuQuota !== '') {
    $parts = preg_split('/\\s+/', $cpuQuota);
    if (count($parts) >= 2) $cpuQuotaLabel = $parts[0] === 'max' ? 'No cgroup quota reported' : number_format((float)$parts[0] / max(1.0, (float)$parts[1]), 2) . ' CPU cores quota';
}

$load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
$loadLabel = is_array($load) ? implode(' · ', array_map(static fn($v) => number_format((float)$v, 2), $load)) : 'Not exposed by host';
$functions = ['proc_open', 'shell_exec', 'exec', 'popen'];
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>NOVA Server Check | Grabuild Control</title>
<link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.nova-check-intro{padding:24px 26px;margin:22px 0;background:#FFF0F3;border:1px solid #F7DDE2;border-radius:16px}
.nova-check-intro h2{margin:0 0 8px;font-size:22px}.nova-check-intro p{margin:0;color:#5D6675;line-height:1.65}
.nova-check-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.nova-check-card{background:#fff;border:1px solid #E6EAF0;border-radius:14px;padding:18px}
.nova-check-card h3{margin:0 0 12px;font-size:15px}
.nova-check-row{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-top:1px solid #EEF0F3;font-size:13px}
.nova-check-row span:first-child{color:#64748B}.nova-check-row strong{font-weight:650;text-align:right;overflow-wrap:anywhere}
.nova-check-note{margin-top:18px;padding:16px;background:#F8FAFC;border:1px solid #E6EAF0;border-radius:12px;color:#596579;font-size:13px;line-height:1.65}
.nova-check-warn{color:#A34B17}
@media(max-width:700px){.nova-check-grid{grid-template-columns:1fr}.nova-check-intro{padding:19px}}
</style>
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
<a class="brand" href="../">GRABUILD<span>.</span></a>
<p class="eyebrow">CONTROL PANEL</p>
<nav>
<a href="dashboard.php">Overview</a>
<a href="blog.php">Blog Management</a>
<a href="users.php">Users & Clients</a>
<a href="audits.php">Website Audits</a>
<a href="messages.php">Messages & Files</a>
<a href="security.php">Security Monitor</a>
<a href="acquisition.php">Client Acquisition</a>
<a href="research.php">Website Research</a>
<a href="nova-system-check.php">NOVA Server Check</a>
<a href="nova-engine-status.php">NOVA Engine Status</a>
</nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">NOVA · INFRASTRUCTURE</p><h1>Server Capability Check</h1></div><span class="admin-pill"><?= h((string)($_SESSION['admin_email'] ?? 'Administrator')) ?></span></header>
<section class="nova-check-intro">
<h2>Checking whether this hosting can run a local AI model</h2>
<p>This page reads basic PHP and hosting limits only. It does not install software, run shell commands, download model files or send data to an external AI provider. A green result does not by itself prove that the host permits AI inference.</p>
</section>
<div class="nova-check-grid">
<section class="nova-check-card"><h3>Runtime</h3>
<div class="nova-check-row"><span>PHP version</span><strong><?= nova_check_h(PHP_VERSION) ?></strong></div>
<div class="nova-check-row"><span>Server API</span><strong><?= nova_check_h(PHP_SAPI) ?></strong></div>
<div class="nova-check-row"><span>Operating system</span><strong><?= nova_check_h(PHP_OS_FAMILY . ' · ' . PHP_OS) ?></strong></div>
<div class="nova-check-row"><span>Web server</span><strong><?= nova_check_h((string)($_SERVER['SERVER_SOFTWARE'] ?? 'Not reported')) ?></strong></div>
<div class="nova-check-row"><span>PHP memory limit</span><strong><?= nova_check_h(nova_limit_label('memory_limit')) ?></strong></div>
<div class="nova-check-row"><span>Execution time limit</span><strong><?= nova_check_h(nova_limit_label('max_execution_time')) ?></strong></div>
<div class="nova-check-row"><span>Upload / POST limit</span><strong><?= nova_check_h(nova_limit_label('upload_max_filesize') . ' / ' . nova_limit_label('post_max_size')) ?></strong></div>
</section>
<section class="nova-check-card"><h3>PHP extensions</h3>
<?php foreach ($checks as $name => $available): ?>
<div class="nova-check-row"><span><?= nova_check_h($name) ?></span><strong><?= nova_check_h(nova_status($available)) ?></strong></div>
<?php endforeach; ?>
</section>
<section class="nova-check-card"><h3>Process and storage indicators</h3>
<?php foreach ($functions as $fn): $available = function_exists($fn) && !in_array($fn, $disabled, true); ?>
<div class="nova-check-row"><span><?= nova_check_h($fn) ?></span><strong><?= nova_check_h(nova_status($available, 'Enabled by PHP', 'Unavailable or disabled')) ?></strong></div>
<?php endforeach; ?>
<div class="nova-check-row"><span>Private data directory writable</span><strong><?= nova_check_h(nova_status($privateWritable)) ?></strong></div>
<div class="nova-check-row"><span>Free disk space at private data path</span><strong><?= nova_check_h($freeLabel) ?></strong></div>
<div class="nova-check-row"><span>System load average</span><strong><?= nova_check_h($loadLabel) ?></strong></div>
<div class="nova-check-row"><span>Detected architecture</span><strong><?= nova_check_h($arch) ?></strong></div>
<div class="nova-check-row"><span>Visible CPU threads</span><strong><?= $cpuCount > 0 ? nova_check_h((string)$cpuCount) : 'Not exposed' ?></strong></div>
<div class="nova-check-row"><span>Visible system RAM</span><strong><?= $memTotal !== null ? nova_check_h(number_format($memTotal / 1024, 2) . ' GB') : 'Not exposed' ?></strong></div>
<div class="nova-check-row"><span>Currently available system RAM</span><strong><?= $memAvailable !== null ? nova_check_h(number_format($memAvailable / 1024, 2) . ' GB') : 'Not exposed' ?></strong></div>
<div class="nova-check-row"><span>Container memory limit</span><strong><?= $cgroupMem !== null ? nova_check_h(number_format($cgroupMem / 1024, 2) . ' GB') : 'Not exposed' ?></strong></div>
<div class="nova-check-row"><span>Container CPU quota</span><strong><?= nova_check_h($cpuQuotaLabel) ?></strong></div>
</section>
<section class="nova-check-card"><h3>What this page cannot verify</h3>
<div class="nova-check-row"><span>Physical CPU model / core allocation</span><strong>Not exposed</strong></div>
<div class="nova-check-row"><span>Total and available server RAM</span><strong>Not reliably exposed</strong></div>
<div class="nova-check-row"><span>Persistent background process permission</span><strong>Host confirmation required</strong></div>
<div class="nova-check-row"><span>Ollama / llama.cpp installation support</span><strong>Not tested</strong></div>
<div class="nova-check-row"><span>Commercial AI workload policy</span><strong>Host confirmation required</strong></div>
</section>
</div>
<section class="nova-check-note">
<strong>Next step:</strong> Save or share the values shown on this page with the hosting provider and ask whether the account permits a persistent local inference service (such as Ollama or llama.cpp), how much RAM/CPU is allocated, and whether loopback access and background processes are allowed. Do not install model weights until those points are confirmed.
<br><br><span class="nova-check-warn">Security note:</span> This diagnostic intentionally does not display environment variables, database credentials, filesystem configuration paths or phpinfo output.
</section>
<footer>Grabuild Control Panel · NOVA Infrastructure Check</footer>
</main>
</div>
<script src="assets/sidebar.js?v=20261209-icons" defer></script>
</body>
</html>
