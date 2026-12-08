<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$adminEmail = (string)($_SESSION['admin_email'] ?? 'Administrator');
$reports = read_json('website_research_reports.json', []);
$reportCount = count($reports);
function research_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Website Research | Grabuild Control</title>
<link rel="stylesheet" href="assets/style.css?v=20261208-research">
<style>
.research-hero{display:flex;justify-content:space-between;align-items:center;gap:24px;padding:26px 28px;margin:22px 0 18px;background:linear-gradient(115deg,#FFF0F3,#fff 75%);border:1px solid #F7DDE2;border-radius:17px}
.research-hero .eyebrow{margin:0 0 8px}.research-hero h2{font-size:25px;margin:0 0 6px}.research-hero p{margin:0;color:#64748B;font-size:13px;max-width:650px}
.research-limit{flex:0 0 auto;padding:13px 17px;background:#fff;border:1px solid #F2D6DC;border-radius:13px;text-align:center}
.research-limit strong{display:block;font:700 28px 'Bricolage Grotesque',sans-serif;color:#B83F59}.research-limit span{font-size:11px;color:#64748B}
.research-panel{background:#fff;border:1px solid #E6EAF0;border-radius:16px;padding:23px;box-shadow:0 8px 28px rgba(31,45,61,.05);margin:16px 0}
.research-panel h2{font-size:19px;margin:0 0 6px}.research-panel>p{font-size:13px;color:#64748B;margin:0 0 18px}
.research-feature-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.research-feature{padding:15px;border:1px solid #E8ECF2;border-radius:12px;background:#FCFCFD;min-height:104px}
.research-feature strong{display:block;font-size:13px;margin:0 0 5px;color:#263247}
.research-feature span{display:block;font-size:11px;line-height:1.55;color:#748094}
.research-history-empty{padding:30px 18px;text-align:center;border:1px dashed #D9DFE8;border-radius:12px;background:#FCFCFD}
.research-history-empty strong{display:block;margin:8px 0 4px;font-size:14px}
.research-history-empty p{font-size:12px;color:#748094;margin:0}
.research-icon{display:grid;place-items:center;width:42px;height:42px;margin:0 auto 10px;border-radius:12px;background:#FFF0F3;color:#B83F59;font-size:20px}
.research-note{margin-top:16px;padding:13px 15px;background:#F8FAFC;border:1px solid #E6EAF0;border-radius:11px;color:#64748B;font-size:12px;line-height:1.6}
@media(max-width:900px){.research-feature-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.research-hero{align-items:flex-start;flex-direction:column;padding:21px}.research-limit{width:100%;text-align:left}.research-feature-grid{grid-template-columns:1fr 1fr}.research-panel{padding:17px}}
@media(max-width:390px){.research-feature-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand" href="../">GRABUILD<span>.</span></a>
  <p class="eyebrow">CONTROL PANEL</p>
  <nav aria-label="Admin navigation">
    <a href="dashboard.php">Overview</a>
    <a href="blog.php">Blog Management</a>
    <a href="users.php">Users & Clients</a>
    <a href="audits.php">Website Audits</a>
    <a href="messages.php">Messages & Files</a>
    <a href="security.php">Security Monitor</a>
    <a href="acquisition.php">Client Acquisition</a>
    <a class="active" href="research.php">Website Research</a>
  </nav>
  <form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= research_h(csrf_token()) ?>">
    <button class="logout" type="submit">Log out</button>
  </form>
</aside>
<main class="main-content">
<header class="topbar">
  <div><p class="eyebrow">GRABUILD CONTROL · RESEARCH WORKSPACE</p><h1>Website Research</h1><p class="muted topbar-subtitle">Collect important public information from a website in one organised report.</p></div>
  <span class="admin-pill"><?= research_h($adminEmail) ?></span>
</header>

<section class="research-hero">
  <div><p class="eyebrow">WEBSITE INTELLIGENCE</p><h2>Research websites with clarity.</h2><p>Analyse website information, SEO, technology, business contacts, content, links and performance from one workspace.</p></div>
  <div class="research-limit"><strong>50</strong><span>Maximum pages per scan</span></div>
</section>

<section class="research-panel">
  <h2>Research workspace</h2>
  <p>The research interface is in place. The website crawler and report generator will be connected in the next build stage.</p>
  <div class="research-history-empty">
    <span class="research-icon" aria-hidden="true">⌕</span>
    <strong>Website scanner is being prepared</strong>
    <p>URL scanning will be enabled after the crawler, safe URL checks and report storage are completed.</p>
  </div>
  <div class="research-note"><strong>Scan limit:</strong> Up to 50 unique public pages per website. The scanner will prioritise the homepage, About, Services, Contact, Blog and other relevant pages. It will respect robots.txt and apply safeguards against private-network or local-server addresses.</div>
</section>

<section class="research-panel">
  <h2>Information collected</h2>
  <p>The report will be organised into the eight agreed research categories.</p>
  <div class="research-feature-grid">
    <article class="research-feature"><strong>01 · Website Information</strong><span>Website name, title, business name and industry</span></article>
    <article class="research-feature"><strong>02 · SEO Information</strong><span>Metadata, headings, canonical, schema, images and links</span></article>
    <article class="research-feature"><strong>03 · Technology</strong><span>CMS, server, DNS, frameworks, analytics and security</span></article>
    <article class="research-feature"><strong>04 · Business & Contact</strong><span>Email, phone, address, contact, about and social profiles</span></article>
    <article class="research-feature"><strong>05 · Content</strong><span>Pages, blogs, services, topics, keywords and quality</span></article>
    <article class="research-feature"><strong>06 · Link Structure</strong><span>Broken links, redirects and possible orphan pages</span></article>
    <article class="research-feature"><strong>07 · Performance & Security</strong><span>HTTP status, loading metrics and image optimisation</span></article>
    <article class="research-feature"><strong>08 · Research Summary</strong><span>Business purpose, SEO weaknesses, issues and opportunities</span></article>
  </div>
</section>

<section class="research-panel">
  <h2>Saved research reports</h2>
  <p><?= $reportCount ?> saved report<?= $reportCount === 1 ? '' : 's' ?> in the research workspace.</p>
  <div class="research-history-empty"><span class="research-icon" aria-hidden="true">▤</span><strong>No saved reports yet</strong><p>Completed website research reports will appear here.</p></div>
</section>
<footer>Grabuild Control Panel · Website Research</footer>
</main>
</div>
<script src="assets/sidebar.js?v=20261206-nav" defer></script>
</body>
</html>
