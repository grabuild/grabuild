<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

function nova_engine_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Read-only probe against the local Ollama service.
 * This endpoint is fixed to loopback; no user-supplied URL is accepted.
 * No prompts, customer data or external AI requests are sent.
 */
function nova_local_get(string $path): array {
    if (!extension_loaded('curl')) {
        return ['ok' => false, 'error' => 'PHP cURL is not available.'];
    }

    $url = 'http://127.0.0.1:11434' . $path;
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'error' => 'Could not initialise the local connection.'];
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_TIMEOUT => 2,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS => 0,
        CURLOPT_PROXY => '',
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'Grabuild-NOVA-Local-Health-Check/1.0',
    ]);

    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!is_string($body)) {
        return ['ok' => false, 'error' => $error !== '' ? $error : 'Local service did not respond.'];
    }
    if ($status < 200 || $status >= 300) {
        return ['ok' => false, 'error' => 'Local service returned HTTP ' . $status . '.'];
    }

    $data = json_decode($body, true);
    if (!is_array($data)) {
        return ['ok' => false, 'error' => 'Local service returned an unreadable response.'];
    }

    return ['ok' => true, 'data' => $data];
}

$versionResult = nova_local_get('/api/version');
$tagsResult = $versionResult['ok'] ? nova_local_get('/api/tags') : ['ok' => false, 'error' => 'Skipped because the local service did not respond.'];
$engineAvailable = $versionResult['ok'] && $tagsResult['ok'];
$version = $engineAvailable ? (string)($versionResult['data']['version'] ?? 'Responding') : '';
$models = [];
if ($engineAvailable && isset($tagsResult['data']['models']) && is_array($tagsResult['data']['models'])) {
    foreach ($tagsResult['data']['models'] as $model) {
        if (is_array($model) && isset($model['name']) && is_string($model['name'])) {
            $models[] = $model['name'];
        }
    }
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>NOVA Engine Status | Grabuild Control</title>
<link rel="stylesheet" href="assets/style.css?v=20261206-nav">
<style>
.nova-engine-wrap{max-width:920px;margin:24px auto}
.nova-engine-intro{padding:24px;background:#FFF0F3;border:1px solid #F7DDE2;border-radius:16px;margin-bottom:18px}
.nova-engine-card{background:#fff;border:1px solid #E6EAF0;border-radius:14px;padding:20px;margin-bottom:14px}
.nova-engine-card h2{font-size:17px;margin:0 0 12px}
.nova-engine-status{display:flex;align-items:center;gap:10px;font-weight:700;margin:8px 0 12px}
.nova-engine-dot{width:10px;height:10px;border-radius:50%;background:#D97706;display:inline-block}
.nova-engine-dot.ok{background:#16845B}
.nova-engine-list{margin:10px 0 0;padding-left:20px;line-height:1.8;overflow-wrap:anywhere}
.nova-engine-muted{color:#64748B;font-size:13px;line-height:1.65}
.nova-engine-action{display:inline-block;margin-top:14px;padding:10px 15px;border-radius:9px;background:#111;color:#fff;text-decoration:none;font-weight:650}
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
<a class="active" href="nova-engine-status.php">NOVA Engine Status</a>
</nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= nova_engine_h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">NOVA · LOCAL AI</p><h1>AI Engine Status</h1></div><span class="admin-pill"><?= nova_engine_h((string)($_SESSION['admin_email'] ?? 'Administrator')) ?></span></header>
<div class="nova-engine-wrap">
<section class="nova-engine-intro">
<h2>Private local engine check</h2>
<p class="nova-engine-muted">This page checks only the Ollama service at 127.0.0.1:11434 from the PHP hosting environment. It does not download models, execute shell commands, send prompts, or contact an external AI provider.</p>
</section>
<section class="nova-engine-card">
<h2>Local inference service</h2>
<div class="nova-engine-status"><span class="nova-engine-dot<?= $engineAvailable ? ' ok' : '' ?>"></span><?= $engineAvailable ? 'Local Ollama service is responding' : 'Local Ollama service was not detected' ?></div>
<?php if ($engineAvailable): ?>
<div class="nova-engine-muted">Ollama version: <strong><?= nova_engine_h($version) ?></strong></div>
<?php else: ?>
<p class="nova-engine-muted">The PHP process could not confirm a local Ollama service. This may mean it is not installed, is not running, or the hosting environment isolates PHP from local background services.</p>
<?php endif; ?>
</section>
<section class="nova-engine-card">
<h2>Installed local models</h2>
<?php if (!$engineAvailable): ?>
<p class="nova-engine-muted">Model listing unavailable until the local service responds.</p>
<?php elseif ($models === []): ?>
<p class="nova-engine-muted">Ollama is responding, but no local model is currently installed.</p>
<?php else: ?>
<ul class="nova-engine-list"><?php foreach ($models as $modelName): ?><li><?= nova_engine_h($modelName) ?></li><?php endforeach; ?></ul>
<?php endif; ?>
</section>
<section class="nova-engine-card">
<h2>Next requirement</h2>
<p class="nova-engine-muted">A responding service is not enough for launch. The hosting provider must explicitly permit a persistent local AI workload, and the chosen model must pass Bengali, British English, privacy and performance tests. Keep this engine private; do not expose port 11434 publicly.</p>
<a class="nova-engine-action" href="nova-system-check.php">View server capability report</a>
</section>
<p class="nova-engine-muted">Grabuild Control · NOVA local engine diagnostics</p>
</div>
</main>
</div>
<script src="assets/sidebar.js?v=20261209-icons" defer></script>
</body>
</html>
