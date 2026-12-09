<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$adminEmail = (string)($_SESSION['admin_email'] ?? 'Administrator');
$reports = read_json('website_research_reports.json', []);
function research_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Website Research | Grabuild Control</title>
<link rel="stylesheet" href="assets/style.css?v=20261208-research">
<style>
.research-hero{display:flex;justify-content:space-between;align-items:center;gap:24px;padding:26px 28px;margin:22px 0 18px;background:linear-gradient(115deg,#FFF0F3,#fff 75%);border:1px solid #F7DDE2;border-radius:17px}
.research-hero .eyebrow{margin:0 0 8px}.research-hero h2{font-size:25px;margin:0 0 6px}.research-hero p{margin:0;color:#64748B;font-size:13px;max-width:650px}
.research-limit{flex:0 0 auto;padding:13px 17px;background:#fff;border:1px solid #F2D6DC;border-radius:13px;text-align:center}
.research-limit strong{display:block;font:700 28px 'Bricolage Grotesque',sans-serif;color:#B83F59}.research-limit span{font-size:11px;color:#64748B}
.research-panel{background:#fff;border:1px solid #E6EAF0;border-radius:16px;padding:23px;box-shadow:0 8px 28px rgba(31,45,61,.05);margin:16px 0;min-width:0}
.research-panel h2{font-size:19px;margin:0 0 6px}.research-panel>p{font-size:13px;color:#64748B;margin:0 0 18px}
.research-form{display:grid;grid-template-columns:minmax(0,1fr) 170px;gap:12px;align-items:end}
.research-form label{margin:0 0 7px}.research-form button{margin:0;height:47px}
.research-help{font-size:11px;color:#748094;margin-top:9px}
.research-progress{display:none;margin-top:18px;padding:14px;background:#FFF8F9;border:1px solid #F7DDE2;border-radius:11px}
.research-progress strong{display:block;font-size:13px;margin-bottom:8px}.research-progress p{margin:7px 0 0;font-size:12px;color:#64748B}
.research-track{height:8px;background:#F1E5E8;border-radius:99px;overflow:hidden}.research-track span{display:block;height:100%;width:0;background:#FF788D;transition:width .2s}
.research-message{display:none;padding:12px 14px;border-radius:10px;margin-top:14px;font-size:13px}.research-message.error{display:block;background:#FFF1F2;border:1px solid #F4C7CF;color:#B4233C}
.research-feature-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.research-feature{padding:15px;border:1px solid #E8ECF2;border-radius:12px;background:#FCFCFD;min-height:94px}
.research-feature strong{display:block;font-size:13px;margin:0 0 5px;color:#263247}.research-feature span{display:block;font-size:11px;line-height:1.55;color:#748094}
.research-history{display:grid;gap:9px}.research-history button{display:flex;justify-content:space-between;align-items:center;gap:14px;text-align:left;margin:0;padding:13px 15px;background:#fff;border:1px solid #E6EAF0;color:#344054;box-shadow:none}
.research-history button:hover{background:#FCFCFD;border-color:#FFB7C3;transform:none;box-shadow:none}
.research-history small{display:block;color:#748094;font-size:11px;margin-top:4px}.research-history b{font-size:12px;color:#B83F59;white-space:nowrap}
.research-results{display:none}.research-result-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap}.research-result-head h2{overflow-wrap:anywhere}.research-pill{padding:6px 10px;background:#EAF7F0;color:#187A3D;border-radius:99px;font-size:11px;font-weight:800}
.research-result-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px;margin-top:17px}
.research-result-card{border:1px solid #E6EAF0;border-radius:12px;padding:16px;min-width:0;background:#fff}
.research-result-card h3{font-size:14px;margin:0 0 11px}.research-result-card p{font-size:12px;color:#536174;margin:6px 0;overflow-wrap:anywhere}
.research-result-card ul{padding-left:18px;margin:7px 0}.research-result-card li{font-size:12px;color:#536174;margin:5px 0;overflow-wrap:anywhere}
.research-result-card a{color:#B83F59;text-decoration:underline;overflow-wrap:anywhere}
.research-result-wide{grid-column:1/-1}
.research-table-wrap{overflow:auto}.research-table{width:100%;border-collapse:collapse;font-size:11px}.research-table th,.research-table td{text-align:left;padding:9px;border-bottom:1px solid #EDF0F4;vertical-align:top;overflow-wrap:anywhere}.research-table th{color:#748094;font-weight:800;background:#FAFBFC}
.research-note{margin-top:16px;padding:13px 15px;background:#F8FAFC;border:1px solid #E6EAF0;border-radius:11px;color:#64748B;font-size:12px;line-height:1.6}
.research-empty{padding:23px 18px;text-align:center;border:1px dashed #D9DFE8;border-radius:12px;background:#FCFCFD;color:#748094;font-size:12px}
@media(max-width:900px){.research-feature-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.research-hero{align-items:flex-start;flex-direction:column;padding:21px}.research-limit{width:100%;text-align:left}.research-form{grid-template-columns:1fr}.research-feature-grid,.research-result-grid{grid-template-columns:1fr}.research-panel{padding:17px}.research-result-wide{grid-column:auto}}
@media(max-width:390px){.research-feature-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
<a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p>
<nav aria-label="Admin navigation">
<a href="dashboard.php">Overview</a><a href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a><a href="security.php">Security Monitor</a><a href="acquisition.php">Client Acquisition</a><a class="active" href="research.php">Website Research</a>
</nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= research_h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">GRABUILD CONTROL · RESEARCH WORKSPACE</p><h1>Website Research</h1><p class="muted topbar-subtitle">Collect important public information from a website in one organised report.</p></div><span class="admin-pill"><?= research_h($adminEmail) ?></span></header>

<section class="research-hero">
<div><p class="eyebrow">WEBSITE INTELLIGENCE</p><h2>Research websites with clarity.</h2><p>Scan the homepage, sitemap and internal links. The scanner prioritises key pages and stops at 50 unique pages.</p></div>
<div class="research-limit"><strong>50</strong><span>Maximum pages per scan</span></div>
</section>

<section class="research-panel">
<h2>Start a website scan</h2><p>Enter a public website address. You can enter a domain name or a full URL.</p>
<form id="researchForm" class="research-form">
<div><label for="researchUrl">Website URL</label><input id="researchUrl" name="url" type="text" inputmode="url" placeholder="https://example.com" required maxlength="2048" autocomplete="url"></div>
<button id="researchStart" type="submit">Start Research Scan</button>
</form>
<div class="research-help">Fast scan · Up to 50 unique pages · Homepage, sitemap and internal links · Public pages only<br>Requires PHP cURL and DOM extensions on the hosting account.</div>
<div id="researchMessage" class="research-message" role="alert"></div>
<div id="researchProgress" class="research-progress" aria-live="polite"><strong id="researchProgressText">Preparing scan…</strong><div class="research-track"><span id="researchProgressBar"></span></div><p id="researchProgressDetail">The scanner is checking the website.</p></div>
</section>

<section id="researchResults" class="research-panel research-results" aria-live="polite"></section>

<section class="research-panel">
<h2>Information collected</h2><p>Each report is organised into the eight agreed research categories.</p>
<div class="research-feature-grid">
<article class="research-feature"><strong>01 · Website Information</strong><span>Website name, title, business name and industry</span></article>
<article class="research-feature"><strong>02 · SEO Information</strong><span>Metadata, headings, canonical, schema, images and links</span></article>
<article class="research-feature"><strong>03 · Technology</strong><span>CMS clues, server, DNS, frameworks, analytics and security headers</span></article>
<article class="research-feature"><strong>04 · Business & Contact</strong><span>Email, phone, address, contact, about and social profiles</span></article>
<article class="research-feature"><strong>05 · Content</strong><span>Pages, blogs, services, topics, inferred keywords and content indicators</span></article>
<article class="research-feature"><strong>06 · Link Structure</strong><span>Broken links among checked pages, redirects and crawl limitations</span></article>
<article class="research-feature"><strong>07 · Performance & Security</strong><span>HTTP status, server response timing, transfer size and security headers</span></article>
<article class="research-feature"><strong>08 · Research Summary</strong><span>Website purpose, potential services, SEO weaknesses and opportunities</span></article>
</div>
<div class="research-note"><strong>Accuracy note:</strong> The report only uses publicly accessible information. Inferred items are labelled as estimates. JavaScript-only rendered content may not be captured. Browser-based Core Web Vitals, search volume and private hosting account details are not available from this server-side scan. Potential orphan pages require manual confirmation.</div>
</section>

<section class="research-panel">
<h2>Saved research reports</h2><p><?= count($reports) ?> completed report<?= count($reports)===1?'':'s' ?> saved (latest 30).</p>
<div class="research-history" id="researchHistory">
<?php if(!$reports): ?><div class="research-empty">No completed research reports yet.</div><?php else: foreach($reports as $r): ?>
<button type="button" data-report-id="<?= research_h((string)($r['id']??'')) ?>"><span><strong><?= research_h((string)($r['url']??'Website')) ?></strong><small><?= research_h((string)($r['created_at']??'')) ?> · <?= (int)($r['page_count']??0) ?> pages scanned</small></span><b>View report →</b></button>
<?php endforeach; endif; ?>
</div>
</section>
<footer>Grabuild Control Panel · Website Research</footer>
</main>
</div>
<script src="assets/sidebar.js?v=20261209-icons" defer></script>
<script>
(function(){
'use strict';
const csrf=<?= json_encode(csrf_token()) ?>;
const endpoint='research-scan.php';
const form=document.getElementById('researchForm'), input=document.getElementById('researchUrl');
const start=document.getElementById('researchStart'), msg=document.getElementById('researchMessage');
const progress=document.getElementById('researchProgress'), progressText=document.getElementById('researchProgressText');
const progressDetail=document.getElementById('researchProgressDetail'), bar=document.getElementById('researchProgressBar');
const results=document.getElementById('researchResults');
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const list=(items,fn)=>items&&items.length?'<ul>'+items.map(x=>'<li>'+fn(x)+'</li>').join('')+'</ul>':'<p>Not Found</p>';
const link=u=>'<a href="'+esc(u)+'" target="_blank" rel="noopener noreferrer">'+esc(u)+'</a>';
async function api(action,data){
 const body=new URLSearchParams(Object.assign({action,csrf},data||{}));
 const response=await fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8','X-Requested-With':'XMLHttpRequest'},body,credentials:'same-origin'});
 const json=await response.json();if(!response.ok||!json.ok)throw new Error(json.error||'The scan request failed.');return json;
}
function showError(message){msg.textContent=message;msg.className='research-message error';}
function renderReport(r){
 const pages=r.pages||[], home=pages.find(p=>new URL(p.url).pathname==='/')||pages[0]||{};
 const h1=pages.flatMap(p=>p.h1||[]), h2=pages.flatMap(p=>(p.headings||[]).filter(h=>h.tag==='h2').map(h=>h.text));
 const titles=pages.map(p=>p.title).filter(Boolean), allEmails=(r.contacts?.emails||[]), phones=(r.contacts?.phones||[]), socials=(r.contacts?.social||[]);
 const allImages=pages.flatMap(p=>p.images||[]), noAlt=allImages.filter(i=>!i.alt||!i.alt.trim());
 const internalBroken=pages.filter(p=>Number(p.status)>=400);
 const redirects=pages.filter(p=>p.redirected);
 const sitemapPages=r.sitemap_pages||[];
 const discoveredInternal=new Set(Object.keys(r.internal_discovered||{}).map(k=>k.split('?')[0]));
 const orphanCandidates=sitemapPages.filter(u=>{try{const x=new URL(u);const key=x.hostname.replace(/^www\./,'')+(x.pathname==='/'?'/':x.pathname.replace(/\/+$/,''));return !discoveredInternal.has(key);}catch(e){return false;}});
 const tech=pages.flatMap(p=>Object.entries(p.technology||{}).filter(([k,v])=>v===true).map(([k])=>k));
 const uniqueTech=[...new Set(tech)];
 const servers=[...new Set(pages.map(p=>p.headers?.server).filter(Boolean))];
 const security=['strict-transport-security','content-security-policy','x-content-type-options','x-frame-options','referrer-policy','permissions-policy'];
 const sec=security.map(k=>[k,home.headers?.[k]?'Present':'Not detected']);
 const avg=pages.length?Math.round(pages.reduce((s,p)=>s+(Number(p.ttfb_ms)||0),0)/pages.length):0;
 const bytes=pages.reduce((s,p)=>s+(Number(p.bytes)||0),0);
 const schemaInfo={names:pages.flatMap(p=>p.schema_info?.names||[]),addresses:pages.flatMap(p=>p.schema_info?.addresses||[])};const businessName=schemaInfo.names[0]||home.meta?.['og:site_name']||home.meta?.['application-name']||'Not Found';
 const businessAddress=(schemaInfo.addresses||[])[0]||'Not Found in structured data';const schemaTypes=[...new Set(pages.flatMap(p=>p.schema_info?.types||[]))];
 const dnsText=Object.entries(r.dns||{}).map(([kind,records])=>kind+': '+(records||[]).map(v=>v.ip||v.ipv6||v.target||v.host||v.txt||JSON.stringify(v)).join(', ')).join(' | ');
 const cdn=home.headers?.['cf-ray']||home.headers?.['cf-cache-status']?'Cloudflare':(home.headers?.['x-amz-cf-id']||home.headers?.['via']?.includes('cloudfront')?'CloudFront':(home.headers?.['x-cdn']||home.headers?.['x-cache']?'CDN/cache header detected':'Not detected'));
 const description=home.description||home.meta?.['og:description']||'Not Found';
 const baseHost=new URL(r.url).hostname.replace(/^www\./,'');const internalLinkCount=pages.reduce((n,p)=>n+(p.links||[]).filter(l=>new URL(l.url).hostname.replace(/^www\./,'')===baseHost).length,0);
 const pageList=pages.map(p=>'<tr><td>'+link(p.url)+'</td><td>'+esc(p.status)+'</td><td>'+esc(p.title||'Not Found')+'</td><td>'+esc(p.load_ms)+' ms</td></tr>').join('');
 const schema=pages.flatMap(p=>p.schema||[]);
 const about=pages.find(p=>/about|company|who-we-are/i.test(p.url));const aboutSummary=about?(about.main_text||about.text||'').slice(0,500):'';
 const servicePages=pages.filter(p=>/service|services|solution/i.test(p.url));
 const blogPages=pages.filter(p=>/blog|article|news|insight/i.test(p.url));
 const keyTopics=[...new Set(h2.filter(Boolean))].slice(0,20);
 const stopWords=new Set(['there','their','about','which','where','would','these','those','website','business','click','learn','more','with','from','your','that','this','have','will','than','when','what','also','into','over','under','some','they','them','then','been','were','such','each','other','very','just','here','only','page','home','contact','this','that','your','their','then','than','them','were','been','being','have','has','had','does','did','can','could','should','would','shall','may','might','must','not','you','our','are','and','for','the','with','from','into','onto','about','after','before','under','over','between','through','while','where','when','what','who','why','how','all','any','each','few','many','most','some','such','own','same','too','very','just','also','only','more','less','new','get','got','use','used','using']);
 const wordCounts=new Map();for(const word of ((r.all_text||'').toLowerCase().match(/[a-z][a-z-]{3,}/g)||[])){if(!stopWords.has(word))wordCounts.set(word,(wordCounts.get(word)||0)+1);}
 const keywords=[...wordCounts.entries()].sort((a,b)=>b[1]-a[1]).slice(0,18).map(([word])=>word);
 const categoryEstimate=schemaTypes.filter(t=>!['Organization','WebSite','Person','WebPage','Thing'].includes(t)).slice(0,3).join(', ')||keyTopics.slice(0,3).join(', ')||'Not enough evidence';
 const purpose=description!=='Not Found'?description:(h1[0]||titles[0]||'Could not confidently infer the website purpose.');
 const weak=[];if(!home.title)weak.push('Homepage title was not found.');if(!home.description)weak.push('Homepage meta description was not found.');if(!h1.length)weak.push('No H1 heading was detected on scanned pages.');if(noAlt.length)weak.push(noAlt.length+' scanned images have missing ALT text.');if(!home.canonical)weak.push('Homepage canonical URL was not detected.');if(internalBroken.length)weak.push(internalBroken.length+' checked page(s) returned an HTTP error.');
 const opportunity=[];if(!about)opportunity.push('Create or improve a clear About page.');if(!servicePages.length)opportunity.push('Make important service pages easy to find.');if(!blogPages.length)opportunity.push('Publish helpful articles around customer questions.');if(noAlt.length)opportunity.push('Add descriptive ALT text to meaningful images.');if(!home.description)opportunity.push('Write a unique homepage meta description.');
 results.innerHTML=
 '<div class="research-result-head"><div><p class="eyebrow">COMPLETED WEBSITE REPORT</p><h2>'+esc(r.url)+'</h2><p class="muted">'+esc(r.created_at)+' · '+pages.length+' pages checked</p></div><span class="research-pill">Scan complete</span></div>'+
 '<div class="research-result-grid">'+
 card('01 · Website Information','<p><b>Website title:</b> '+esc(home.title||'Not Found')+'</p><p><b>Business / site name:</b> '+esc(businessName)+'</p><p><b>Website category:</b> Estimate only — '+esc(categoryEstimate)+'</p><p><b>Homepage URL:</b> '+link(r.url)+'</p>')+
 card('02 · SEO Information','<p><b>Meta title:</b> '+esc(home.title||'Not Found')+'</p><p><b>Meta description:</b> '+esc(description)+'</p><p><b>Canonical:</b> '+(home.canonical?link(home.canonical):'Not Found')+'</p><p><b>Robots.txt:</b> '+esc(r.robots||'Not checked')+'</p><p><b>Meta robots:</b> '+esc(home.robots_meta||'Not Found')+'</p><p><b>Sitemap candidates:</b> '+esc((r.sitemap_urls||[]).join(', ')||'Not Found')+'</p><p><b>Headings found:</b> '+h1.length+' H1 · '+h2.length+' H2</p><p><b>Schema blocks:</b> '+schema.length+' · '+esc(schemaTypes.join(', ')||'Types not detected')+'</p><p><b>Images missing ALT:</b> '+noAlt.length+' / '+allImages.length+'</p><p><b>Internal links found:</b> '+internalLinkCount+'</p><p><b>External links found:</b> '+Object.keys(r.external_links||{}).length+'</p><p><b>H1 examples:</b> '+esc(h1.slice(0,8).join(' · ')||'Not Found')+'</p><p><b>H2 examples:</b> '+esc(h2.slice(0,10).join(' · ')||'Not Found')+'</p>')+
 card('03 · Technology Information','<p><b>Detected technologies:</b> '+esc(uniqueTech.join(', ')||'Not detected')+'</p><p><b>CMS clues:</b> '+esc(['wordpress','shopify','wix','webflow','joomla','drupal','squarespace','ghost','magento'].filter(k=>uniqueTech.includes(k)).join(', ')||'Not detected')+'</p><p><b>JavaScript / UI framework clues:</b> '+esc(['react','nextjs','vue','angular','jquery','bootstrap','tailwind'].filter(k=>uniqueTech.includes(k)).join(', ')||'Not detected')+'</p><p><b>Analytics / tracking clues:</b> '+esc(['gtm','ga4','facebook_pixel','hotjar','clarity','linkedin_insight'].filter(k=>uniqueTech.includes(k)).join(', ')||'Not detected')+'</p><p><b>Server header:</b> '+esc(servers.join(', ')||'Not exposed')+'</p><p><b>CDN clue:</b> '+esc(cdn)+'</p><p><b>DNS / hosting records:</b> '+esc(dnsText||'Not Found')+'</p>'+list(sec,s=>esc(s[0])+': '+esc(s[1])) )+
 card('04 · Business & Contact','<p><b>Email:</b> '+esc(allEmails.join(', ')||'Not Found')+'</p><p><b>Phone:</b> '+esc(phones.join(', ')||'Not Found')+'</p><p><b>Business address:</b> '+esc(businessAddress)+'</p><p><b>About page:</b> '+(about?link(about.url):'Not Found among scanned pages')+'</p><p><b>About information:</b> '+esc(aboutSummary||'No readable About page text found')+'</p><p><b>Contact page:</b> '+(pages.find(p=>/contact|get-in-touch/i.test(p.url))?link(pages.find(p=>/contact|get-in-touch/i.test(p.url)).url):'Not Found among scanned pages')+'</p><p><b>Social profiles:</b></p>'+list(socials,s=>link(s)))+
 card('05 · Content Information','<p><b>Important pages scanned:</b> '+pages.length+'</p><p><b>Blog/article pages:</b> '+blogPages.length+'</p>'+list(blogPages.slice(0,10),p=>link(p.url))+'<p><b>Service pages:</b> '+servicePages.length+'</p>'+list(servicePages.slice(0,10),p=>link(p.url))+'<p><b>Main topics (from H2):</b></p>'+list(keyTopics,s=>esc(s))+'<p><b>Possible keywords (estimated from page text):</b> '+esc(keywords.join(', ')||'Not enough text')+'</p><p><b>Content indicator:</b> Average '+(pages.length?Math.round(pages.reduce((s,p)=>s+(Number(p.word_count)||0),0)/pages.length):0)+' words per scanned HTML page. This is not a quality score.</p>')+
 card('06 · Link & Website Structure','<p><b>Internal pages checked:</b> '+pages.length+'</p><p><b>External URLs discovered:</b> '+Object.keys(r.external_links||{}).length+'</p><p><b>Redirects observed:</b> '+redirects.length+'</p><p><b>Checked pages returning errors:</b> '+internalBroken.length+'</p><p><b>Potential orphan-like sitemap pages:</b> '+orphanCandidates.length+' page(s) were listed in the sitemap but not found in links on the scanned pages. This needs manual confirmation.</p>'+list(orphanCandidates,u=>link(u))+list(redirects,p=>link(p.requested_url)+' → '+link(p.url)) )+
 card('07 · Performance & Security','<p><b>Average server TTFB:</b> '+avg+' ms</p><p><b>Total response body transferred:</b> '+(bytes/1024).toFixed(1)+' KB</p><p><b>Homepage HTTP status:</b> '+esc(home.status??'Not Found')+'</p><p><b>Homepage response time:</b> '+esc(home.load_ms??'—')+' ms</p><p><b>Image optimisation:</b> Not fully measured; this scan checks image ALT attributes, not image file size or compression.</p><p><b>Note:</b> These are server-side request measurements, not browser-rendered Core Web Vitals.</p>'+list(sec,s=>esc(s[0])+': '+esc(s[1])))+
 card('08 · Research Summary','<p><b>Main purpose (estimated):</b> '+esc(purpose)+'</p><p><b>Potential services:</b> '+esc(keyTopics.slice(0,6).join(', ')||'Needs manual review')+'</p><p><b>Potential SEO weaknesses:</b></p>'+list(weak,s=>esc(s))+'<p><b>Improvement opportunities:</b></p>'+list(opportunity,s=>esc(s)))+
 '<div class="research-result-card research-result-wide"><h3>Scanned page list</h3><div class="research-table-wrap"><table class="research-table"><thead><tr><th>Page URL</th><th>HTTP</th><th>Title</th><th>Time</th></tr></thead><tbody>'+pageList+'</tbody></table></div></div>'+
 '<div class="research-result-card research-result-wide"><h3>Scan notes</h3><p>Robots.txt: '+esc(r.robots||'Not checked')+'. The scan stops after 50 unique pages. Any blocked, unavailable or non-HTML URLs may appear in scan errors and are not treated as extracted page content.</p>'+list(r.errors||[],e=>esc(e.url)+': '+esc(e.error))+'</div></div>';
 results.style.display='block';results.scrollIntoView({behavior:'smooth',block:'start'});
}
function card(title,body){return '<div class="research-result-card"><h3>'+title+'</h3>'+body+'</div>';}
async function runScan(url){
 start.disabled=true;start.textContent='Scanning…';msg.className='research-message';msg.textContent='';progress.style.display='block';results.style.display='none';bar.style.width='3%';
 try{
  const started=await api('start',{url});const id=started.id;let done=0,queued=1,report=null,round=0;
  while(round<150){
   const step=await api('step',{id});done=step.done;queued=step.queued;round++;
   const pct=step.status==='complete'?100:Math.min(94,8+done*1.7);
   bar.style.width=pct+'%';progressText.textContent=step.status==='complete'?'Research completed':'Scanning website pages…';
   progressDetail.textContent=done+' pages checked · '+queued+' pages waiting · maximum 50';
   if(step.status==='complete'){report=step.report;break;}
  }
  if(!report)throw new Error('The scan has not finished yet. Refresh the page and open this scan from saved reports if available.');
  renderReport(report);
  const history=document.getElementById('researchHistory');const empty=history.querySelector('.research-empty');if(empty)empty.remove();const item=document.createElement('button');item.type='button';item.dataset.reportId=report.id;item.innerHTML='<span><strong>'+esc(report.url)+'</strong><small>'+esc(report.created_at)+' · '+report.pages.length+' pages scanned</small></span><b>View report →</b>';history.prepend(item);
 }catch(e){showError(e.message||'Scan failed.');}
 finally{start.disabled=false;start.textContent='Start Research Scan';}
}
form.addEventListener('submit',e=>{e.preventDefault();if(input.value.trim())runScan(input.value.trim());});
document.getElementById('researchHistory').addEventListener('click',async e=>{
 const button=e.target.closest('button[data-report-id]');if(!button)return;
 try{start.disabled=true;progress.style.display='block';progressText.textContent='Loading saved report…';const data=await api('status',{id:button.dataset.reportId});if(!data.report)throw new Error('This saved report could not be loaded.');renderReport(data.report);}
 catch(err){showError(err.message);}finally{start.disabled=false;progress.style.display='none';}
});
})();
</script>
</body></html>
