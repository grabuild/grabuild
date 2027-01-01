<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();
$adminEmail = (string)($_SESSION['admin_email'] ?? 'Administrator');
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
.research-results{display:none}.research-result-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap}
.research-save-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:15px 0 2px}
.research-save-button{width:auto!important;margin:0!important;padding:11px 17px!important;border:0!important;border-radius:10px!important;background:#FF788D!important;color:#351D25!important;font-weight:800!important}
.research-save-button:disabled{opacity:.65;cursor:wait}
.research-save-status{font-size:12px;color:#536174}
.research-save-link{font-size:12px;font-weight:750;color:#B83F59;text-decoration:underline}.research-result-head h2{overflow-wrap:anywhere}.research-pill{padding:6px 10px;background:#EAF7F0;color:#187A3D;border-radius:99px;font-size:11px;font-weight:800}
.research-report-layout{display:block;width:100%;min-width:0;margin-top:13px}.research-report-layout>.research-score{width:100%;box-sizing:border-box}.research-result-grid{display:grid;width:100%;min-width:0;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin-top:13px}
.research-result-card{border:1px solid #E6EAF0;border-radius:11px;padding:12px;min-width:0;background:#fff}
.research-result-card h3{font-size:13px;margin:0 0 8px}.research-result-card p{font-size:12px;color:#536174;margin:6px 0;overflow-wrap:anywhere}
.research-status{display:inline-flex;align-items:center;gap:5px;padding:3px 8px;border-radius:99px;font-size:10px;font-weight:800;white-space:nowrap;margin-left:6px}
.research-status.good{background:#E8F7EE;color:#187A3D}.research-status.bad{background:#FDECEF;color:#B4233C}.research-status.warn{background:#FFF5DB;color:#946200}.research-status.neutral{background:#EEF1F5;color:#64748B}
.research-field{display:inline-block;vertical-align:top;box-sizing:border-box;width:calc(50% - 5px);min-height:56px;padding:6px 7px;border-radius:7px;margin:3px 2px!important;border:1px solid transparent;font-size:11px!important;line-height:1.45}
.research-field.good{background:#F0FAF3;border-color:#D4EFDC}.research-field.bad{background:#FFF3F4;border-color:#F5D5DA}.research-field.warn{background:#FFFAEC;border-color:#F5E8BD}.research-field.neutral{background:#F6F8FA;border-color:#E8ECF1}
.copy-contact-row{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}.copy-contact-value{min-width:0;overflow-wrap:anywhere}.copy-contact-button{flex:0 0 auto;width:auto!important;margin:0!important;padding:5px 9px!important;border:1px solid #F2C5CE!important;border-radius:7px!important;background:#fff!important;color:#A8324D!important;font-size:10px!important;font-weight:800!important;line-height:1.3;cursor:pointer}.copy-contact-button:hover{background:#FFF0F3!important}.copy-contact-button:disabled{opacity:.7}
.research-score{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:11px 14px;margin:10px 0 3px;border:1px solid #DCE5E0;border-radius:12px;background:#F7FBF8}
.research-score strong{font-size:24px}.research-score small{display:block;color:#64748B;font-size:11px;margin-top:4px}
.research-score.good{background:#F0FAF3;border-color:#D4EFDC}.research-score.warn{background:#FFFAEC;border-color:#F5E8BD}.research-score.bad{background:#FFF3F4;border-color:#F5D5DA}
.research-legend{display:flex;gap:12px;flex-wrap:wrap;margin:7px 0 2px;font-size:11px;color:#64748B}
.research-legend span{display:inline-flex;align-items:center;gap:5px}.research-dot{width:8px;height:8px;border-radius:50%;display:inline-block}
.research-dot.good{background:#22A35A}.research-dot.bad{background:#D6455D}.research-dot.warn{background:#D69A19}.research-dot.neutral{background:#98A2B3}
.research-result-card ul{padding-left:18px;margin:7px 0}.research-result-card li{font-size:12px;color:#536174;margin:5px 0;overflow-wrap:anywhere}
.research-result-card a{color:#B83F59;text-decoration:underline;overflow-wrap:anywhere}
.research-result-wide{grid-column:1/-1}
.research-table-wrap{overflow:auto}.research-table{width:100%;border-collapse:collapse;font-size:11px}.research-table th,.research-table td{text-align:left;padding:9px;border-bottom:1px solid #EDF0F4;vertical-align:top;overflow-wrap:anywhere}.research-table th{color:#748094;font-weight:800;background:#FAFBFC}
.research-note{margin-top:16px;padding:13px 15px;background:#F8FAFC;border:1px solid #E6EAF0;border-radius:11px;color:#64748B;font-size:12px;line-height:1.6}
.research-empty{padding:23px 18px;text-align:center;border:1px dashed #D9DFE8;border-radius:12px;background:#FCFCFD;color:#748094;font-size:12px}
@media(max-width:1100px){.research-result-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:900px){.research-feature-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.research-form{grid-template-columns:1fr}.research-feature-grid,.research-result-grid{grid-template-columns:1fr}.research-field{width:calc(50% - 5px)}.research-panel{padding:14px}.research-result-wide{grid-column:auto}}
@media(max-width:390px){.research-feature-grid{grid-template-columns:1fr}}

/* Website Research visual refresh */
.main-content{background:#F7F8FA}
.topbar{margin-bottom:22px}
.topbar h1{letter-spacing:-.045em;font-size:clamp(27px,3vw,36px)}
.topbar-subtitle{max-width:620px;line-height:1.65}
.research-launch{position:relative;isolation:isolate;display:grid;grid-template-columns:minmax(0,1.05fr) minmax(360px,.95fr);gap:clamp(22px,4vw,54px);align-items:center;overflow:hidden;padding:clamp(24px,4vw,42px);margin:20px 0 24px;border:1px solid #F2DDE2;border-radius:22px;background:linear-gradient(125deg,#FFF0F3 0%,#FFF9F7 48%,#FFFFFF 100%);box-shadow:0 16px 42px rgba(54,35,42,.055)}
.research-launch:after{content:"";position:absolute;z-index:-1;width:320px;height:320px;right:23%;top:-230px;border:1px solid rgba(255,120,141,.2);border-radius:50%;box-shadow:0 0 0 35px rgba(255,120,141,.035),0 0 0 75px rgba(255,120,141,.025)}
.research-kicker{display:inline-flex;align-items:center;gap:8px;color:#A83D54;font-size:10px;font-weight:850;letter-spacing:.14em}
.research-kicker-dot{width:8px;height:8px;border-radius:50%;background:#FF788D;box-shadow:0 0 0 4px rgba(255,120,141,.14)}
.research-launch-copy h2{margin:18px 0 13px;font-size:clamp(27px,3.3vw,43px);line-height:1.12;letter-spacing:-.055em;color:#202838}
.research-launch-copy h2 em{font-style:normal;color:#C14C65}
.research-launch-copy>p{max-width:470px;margin:0;color:#657084;font-size:14px;line-height:1.75}
.research-capabilities{display:flex;gap:9px;flex-wrap:wrap;margin-top:25px}
.research-capabilities span{display:inline-flex;align-items:center;gap:7px;padding:8px 10px;border:1px solid rgba(222,190,197,.75);border-radius:9px;background:rgba(255,255,255,.7);color:#596477;font-size:10px;font-weight:700}
.research-capabilities b{color:#C14C65;font-size:9px}
.research-launch-form{min-width:0;padding:23px;border:1px solid #F0E3E6;border-radius:17px;background:rgba(255,255,255,.94);box-shadow:0 12px 32px rgba(60,42,47,.075)}
.research-form-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:19px}
.research-step{color:#B14A61;font-size:9px;font-weight:850;letter-spacing:.14em}
.research-form-heading h3{margin:5px 0 0;color:#263247;font-size:19px;letter-spacing:-.03em}
.research-scan-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:12px;background:#FFF0F3;color:#C14C65;font-size:22px}
.research-launch .research-form{display:grid;grid-template-columns:minmax(0,1fr);gap:13px}
.research-url-wrap label{display:block;margin:0 0 7px;color:#455166;font-size:11px;font-weight:750}
.research-url-input{display:flex;align-items:center;gap:2px;min-width:0;padding:0 13px;border:1px solid #DDE2E9;border-radius:10px;background:#fff;transition:border-color .18s,box-shadow .18s}
.research-url-input:focus-within{border-color:#FF788D;box-shadow:0 0 0 3px rgba(255,120,141,.13)}
.research-url-input>span{flex:0 0 auto;color:#9AA3B2;font-size:12px}
.research-url-input input{width:100%;min-width:0;height:48px;padding:0 4px;border:0!important;outline:0!important;box-shadow:none!important;background:transparent!important;color:#273246;font-size:13px}
.research-actions{display:grid;grid-template-columns:104px minmax(0,1fr);gap:9px}
.research-launch .research-form .research-actions button{display:flex;align-items:center;justify-content:space-between;width:100%;height:48px;margin:0;padding:0 16px;border:0;border-radius:10px;background:#FF788D;color:#321B22;font-size:12px;font-weight:850;box-shadow:0 5px 13px rgba(210,83,108,.17);transition:transform .18s,background .18s}
.research-launch .research-form .research-actions button:hover{transform:translateY(-1px);background:#FF8B9D;box-shadow:0 7px 17px rgba(210,83,108,.2)}
.research-launch .research-form .research-actions button:disabled{opacity:.65;cursor:wait;transform:none}
.research-launch .research-form .research-actions #researchClear{justify-content:center;background:#F1F3F6;color:#475467;border:1px solid #E1E5EB;box-shadow:none}
.research-launch .research-form .research-actions #researchClear:hover{background:#E8ECF1;box-shadow:none}
.research-launch .research-form button span:last-child{font-size:19px}
.research-help{display:flex;align-items:center;gap:7px;margin-top:13px;color:#758094;font-size:10px;line-height:1.5}
.research-help-icon{display:grid;place-items:center;flex:0 0 15px;width:15px;height:15px;border:1px solid #B8C0CC;border-radius:50%;font-size:9px;font-weight:800}
.research-scan-facts{display:flex;gap:7px 13px;flex-wrap:wrap;margin-top:17px;padding-top:14px;border-top:1px solid #F0EDF0;color:#7A8493;font-size:9px}
.research-scan-facts span{display:inline-flex;align-items:center;gap:4px}
.research-scan-facts b{color:#B14A61;font-size:11px}
.research-progress{margin-top:17px;padding:14px;background:#FFF7F8;border:1px solid #F2DDE2;border-radius:11px}
.research-progress strong{color:#3A3540}.research-track{height:7px;background:#F0E3E6}.research-track span{background:linear-gradient(90deg,#FF788D,#D85B75);border-radius:99px}
.research-results{padding:clamp(16px,2.4vw,26px);border-radius:18px;box-shadow:0 10px 30px rgba(31,45,61,.045)}
.research-result-head h2{font-size:clamp(19px,2vw,25px);letter-spacing:-.035em}
.research-result-card{padding:16px;border-radius:13px;box-shadow:0 3px 12px rgba(31,45,61,.025)}
/* Compact default research view; full technical details are available on demand. */
.research-result-grid>.research-result-card:nth-child(1)>p:nth-of-type(n+5),
.research-result-grid>.research-result-card:nth-child(2)>p:not(.research-field),
.research-result-grid>.research-result-card:nth-child(3)>p:nth-of-type(n+6),
.research-result-grid>.research-result-card:nth-child(4)>p:not(.research-field),
.research-result-grid>.research-result-card:nth-child(5),
.research-result-grid>.research-result-wide{display:none}
.research-result-grid>.research-result-card:nth-child(3)>p:nth-of-type(4){display:none}
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(1)>p,
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(2)>p,
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(3)>p,
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(4)>p,
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(5),
.research-results.show-deep .research-result-grid>.research-result-wide{display:block}
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(1) .research-field,
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(2) .research-field,
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(3) .research-field,
.research-results.show-deep .research-result-grid>.research-result-card:nth-child(4) .research-field{display:inline-block}
.research-results.show-deep .research-result-grid{margin-top:13px}
.research-result-card h3{font-size:12px;letter-spacing:-.01em;color:#263247}
.research-field{padding:9px 10px;min-height:62px;border-radius:9px;font-size:11px!important}
.research-status{font-size:9px}
.copy-contact-button{padding:6px 10px!important;border-radius:8px!important}
.research-score{padding:16px 18px;border-radius:13px}
.research-score strong{font-size:clamp(19px,2.4vw,26px);letter-spacing:-.035em}
.research-table th{font-size:10px;letter-spacing:.04em;text-transform:uppercase}
.research-table td{font-size:11px}
@media(max-width:900px){.research-launch{grid-template-columns:1fr;gap:24px}.research-launch-copy>p{max-width:620px}.research-capabilities{margin-top:17px}}
@media(max-width:600px){.research-launch{padding:20px 15px;border-radius:16px}.research-launch-form{padding:17px}.research-launch-copy h2{font-size:29px}.research-capabilities{gap:6px}.research-capabilities span{font-size:9px}.research-scan-facts{gap:7px 10px}.research-results{padding:13px}}


/* Professional report and action styling */
.research-results{background:#fff;border:1px solid #E4E8EF;border-radius:20px;padding:clamp(18px,2.5vw,30px);box-shadow:0 14px 38px rgba(22,34,51,.07)}
.research-result-head{align-items:center;padding-bottom:18px;border-bottom:1px solid #EEF0F4}
.research-result-head .eyebrow{font-size:9px;letter-spacing:.13em;font-weight:850;color:#A7475D}
.research-result-head h2{margin:5px 0 4px;color:#202B3C;font-size:clamp(20px,2.3vw,27px);font-weight:800;line-height:1.25}
.research-result-head .muted{font-size:11px;color:#8791A1}
.research-pill{padding:7px 11px;border:1px solid #CDEBD8;background:#F0FAF4;color:#187A45;font-size:10px;letter-spacing:.02em}
.research-save-row{margin:17px 0 12px;padding:13px 15px;border:1px solid #E9EDF2;border-radius:12px;background:#FAFBFC}
.research-save-button{background:#202B3C!important;color:#fff!important;border-radius:8px!important;padding:10px 15px!important;font-size:11px!important;box-shadow:0 3px 8px rgba(32,43,60,.12)}
.research-save-button:hover{background:#34445C!important}
.research-report-layout{margin-top:14px}
.research-copy-excel-row{padding:12px 14px;border:1px solid #E7EAF0;border-radius:12px;background:#F8FAFC}
.research-copy-excel-row>div{gap:9px!important}
.research-copy-excel-row .copy-contact-button{min-height:37px;padding:8px 14px!important;border-radius:8px!important;font-size:11px!important}
#researchCopyExcel{background:#FF788D!important;border-color:#FF788D!important;color:#351D25!important;font-weight:850!important}
#researchCopyExcel:hover{background:#FF91A1!important}
#researchDeepToggle{min-height:37px;padding:8px 15px!important;background:#fff!important;border:1px solid #CBD2DC!important;color:#344054!important;font-size:11px!important}
#researchDeepToggle:hover{background:#F2F4F7!important;border-color:#98A2B3!important}
.research-save-status{font-size:10px;color:#7B8493}
.research-score{margin:13px 0 10px;padding:17px 19px;border-radius:13px}
.research-score strong{font-size:clamp(19px,2.2vw,25px);font-weight:800;color:#263247}
.research-score small{font-size:11px;line-height:1.55}
.research-score>.research-status{padding:7px 11px;font-size:10px;margin:0}
.research-legend{gap:9px 16px;padding:2px 2px 8px;font-size:10px}
.research-result-grid{gap:13px;margin-top:8px}
.research-result-card{padding:17px;border:1px solid #E7EAF0;border-radius:13px;background:#fff;box-shadow:0 3px 12px rgba(31,45,61,.025);transition:border-color .18s,box-shadow .18s}
.research-result-card h3{display:flex;align-items:center;min-height:22px;margin:0 0 13px;padding-bottom:10px;border-bottom:1px solid #EEF0F4;color:#263247;font-size:12px;font-weight:850;letter-spacing:.015em}
.research-field{width:100%;min-height:0;margin:4px 0!important;padding:10px 11px;border-radius:9px;font-size:11px!important;line-height:1.55}
.research-field b{color:#344054}
.research-field small{display:inline-block;margin-top:4px;color:#667085;font-size:10px;line-height:1.5}
.research-status{padding:3px 7px;font-size:9px;letter-spacing:.01em}
.research-result-card>p:not(.research-field){padding:7px 0;margin:0;border-bottom:1px solid #F1F3F6;font-size:11px;line-height:1.55;color:#596579}
.research-result-card>p:last-child{border-bottom:0}
.research-result-card>p b{color:#344054;font-weight:750}
.research-result-card ul{padding-left:18px;margin:8px 0}
.research-result-card li{font-size:11px;line-height:1.55;margin:7px 0}
.copy-contact-row{align-items:center}
.copy-contact-value{font-size:11px;line-height:1.5}
.copy-contact-button{padding:6px 10px!important;font-size:10px!important}
.research-result-wide{padding:17px}
.research-table th{padding:11px 10px;background:#F8FAFC;color:#667085;font-size:9px}
.research-table td{padding:10px;font-size:10px}
@media(max-width:700px){
 .research-results{padding:14px;border-radius:14px}
 .research-result-head{align-items:flex-start}
 .research-save-row{align-items:flex-start;padding:11px}
 .research-copy-excel-row{align-items:stretch!important}
 .research-copy-excel-row>div{width:100%}
 .research-copy-excel-row>div .research-save-status{width:100%}
 #researchDeepToggle{width:100%!important}
 .research-score{align-items:flex-start;padding:14px}
 .research-result-grid{grid-template-columns:1fr;gap:10px}
 .research-result-card{padding:14px}
 .research-field{width:100%}
}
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

<section class="research-launch">
<div class="research-launch-copy">
 <span class="research-kicker"><span class="research-kicker-dot"></span> RESEARCH WORKSPACE</span>
 <h2>Understand any website.<br><em>Find your next opportunity.</em></h2>
 <p>Scan a public website to collect SEO signals, business details and contact information in one clear report.</p>
 <div class="research-capabilities"><span><b>01</b> SEO checks</span><span><b>02</b> Business contacts</span><span><b>03</b> Technology signals</span></div>
</div>
<div class="research-launch-form">
 <div class="research-form-heading"><div><span class="research-step">START A NEW SCAN</span><h3>Enter website address</h3></div><span class="research-scan-icon" aria-hidden="true">↗</span></div>
 <form id="researchForm" class="research-form">
  <div class="research-url-wrap"><label for="researchUrl">Website URL</label><div class="research-url-input"><span aria-hidden="true">https://</span><input id="researchUrl" name="url" type="text" inputmode="url" placeholder="example.com" required maxlength="2048" autocomplete="url" aria-describedby="researchUrlHelp"></div></div>
  <div class="research-actions"><button id="researchClear" type="button" aria-label="Clear website URL">Clear</button><button id="researchStart" type="submit"><span>Start Research Scan</span><span aria-hidden="true">→</span></button></div>
 </form>
 <div class="research-help" id="researchUrlHelp"><span class="research-help-icon">i</span> Enter a domain or full URL. Only public pages are scanned.</div>
 <div class="research-scan-facts"><span><b>50</b> max pages</span><span>Homepage + sitemap + internal links</span><span>Fast scan</span></div>
 <div id="researchMessage" class="research-message" role="alert"></div>
 <div id="researchProgress" class="research-progress" aria-live="polite"><strong id="researchProgressText">Preparing scan…</strong><div class="research-track"><span id="researchProgressBar"></span></div><p id="researchProgressDetail">The scanner is checking the website.</p></div>
</div>
</section>

<section id="researchResults" class="research-panel research-results" aria-live="polite"></section>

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
const start=document.getElementById('researchStart'), clear=document.getElementById('researchClear'), msg=document.getElementById('researchMessage');
const progress=document.getElementById('researchProgress'), progressText=document.getElementById('researchProgressText');
const progressDetail=document.getElementById('researchProgressDetail'), bar=document.getElementById('researchProgressBar');
const results=document.getElementById('researchResults');
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const list=(items,fn)=>items&&items.length?'<ul>'+items.map(x=>'<li>'+fn(x)+'</li>').join('')+'</ul>':'<p>Not Found</p>';
const link=u=>'<a href="'+esc(u)+'" target="_blank" rel="noopener noreferrer">'+esc(u)+'</a>';
const statusField=(label,value,state,detail='')=>'<p class="research-field '+state+'"><b>'+esc(label)+':</b> '+value+' <span class="research-status '+state+'">'+({good:'OK',bad:'Needs work',warn:'Review',neutral:'Unknown'}[state])+'</span>'+(detail?'<br><small>'+esc(detail)+'</small>':'')+'</p>';
function copyContactField(label,values,state){const clean=(values||[]).map(v=>String(v||'').trim()).filter(Boolean);const value=clean.length?clean.map(v=>'<span class="copy-contact-row"><span class="copy-contact-value">'+esc(v)+'</span><button type="button" class="copy-contact-button" data-copy-value="'+esc(v)+'" aria-label="Copy '+esc(label)+'">Copy</button></span>').join(''):'Not Found';return statusField(label,value,state);}
async function api(action,data){
 const body=new URLSearchParams(Object.assign({action,csrf},data||{}));
 const response=await fetch(endpoint,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8','X-Requested-With':'XMLHttpRequest'},body,credentials:'same-origin'});
 const json=await response.json();if(!response.ok||!json.ok)throw new Error(json.error||'The scan request failed.');return json;
}
function showError(message){msg.textContent=message;msg.className='research-message error';}
function renderReport(r){
 const pages=r.pages||[], home=pages.find(p=>new URL(p.url).pathname==='/')||pages[0]||{};
 const homeBlocked=Number(home.status)>=400;
 const h1=pages.flatMap(p=>p.h1||[]), h2=pages.flatMap(p=>(p.headings||[]).filter(h=>h.tag==='h2').map(h=>h.text));
 const titles=pages.map(p=>p.title).filter(Boolean), allEmails=(r.contacts?.emails||[]), phones=(r.contacts?.phones||[]), socials=(r.contacts?.social||[]), whatsapps=(r.contacts?.whatsapp||[]);
 const allImages=pages.flatMap(p=>p.images||[]), noAlt=allImages.filter(i=>!i.alt||!i.alt.trim());
 const allAlt=allImages.filter(i=>i.alt&&i.alt.trim());
 const internalBroken=pages.filter(p=>Number(p.status)>=400);
 const redirects=pages.filter(p=>p.redirected);
 const sitemapPages=r.sitemap_pages||[];
 const discoveredInternal=new Set(Object.keys(r.internal_discovered||{}).map(k=>k.split('?')[0]));
 const orphanCandidates=sitemapPages.filter(u=>{try{const x=new URL(u);const key=x.hostname.replace(/^www\./,'')+(x.pathname==='/'?'/':x.pathname.replace(/\/+$/,''));return !discoveredInternal.has(key);}catch(e){return false;}});
 const tech=pages.flatMap(p=>Object.entries(p.technology||{}).filter(([k,v])=>v===true).map(([k])=>k));
 const uniqueTech=[...new Set(tech)];
 const cmsCandidates=pages.map(p=>p.cms).filter(c=>c&&c.label&&c.type!=='unknown');
 const cmsCounts=new Map();cmsCandidates.forEach(c=>cmsCounts.set(c.label,(cmsCounts.get(c.label)||0)+1));
 const homepageCms=home.cms&&home.cms.type!=='unknown'?home.cms:null;
 const detectedCms=homepageCms||[...cmsCounts.entries()].sort((a,b)=>b[1]-a[1])[0]?.[0]||null;
 const cmsLabel=detectedCms?(typeof detectedCms==='string'?detectedCms:detectedCms.label):'Unknown / Not enough evidence';
 const cmsConfidence=detectedCms&&typeof detectedCms==='object'?detectedCms.confidence:(detectedCms?'Detected on scanned pages':'Unconfirmed');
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
 const headingCount=tag=>pages.reduce((n,p)=>n+(p.headings||[]).filter(h=>h.tag===tag).length,0);
 const headingSummary=['H1','H2','H3','H4'].map(tag=>tag+': '+headingCount(tag.toLowerCase())).join(' · ');
 const pagesWithoutTitle=pages.filter(p=>!String(p.title||'').trim()).length;
 const pagesWithoutMeta=pages.filter(p=>!String(p.description||'').trim()).length;
 const titleValues=pages.map(p=>String(p.title||'').trim().toLowerCase()).filter(Boolean);
 const duplicateTitleCount=titleValues.length-new Set(titleValues).size;
 const pagesWithoutH1=pages.filter(p=>(p.h1||[]).length===0).length;
 const pagesMultipleH1=pages.filter(p=>(p.h1||[]).length>1).length;
 const externalLinkCount=pages.reduce((n,p)=>n+(p.links||[]).filter(l=>{try{return new URL(l.url).hostname.replace(/^www\\./,'')!==baseHost;}catch(e){return false;}}).length,0);
 const averageLoadMs=pages.length?Math.round(pages.reduce((n,p)=>n+(Number(p.load_ms)||0),0)/pages.length):0;
 const totalWords=(r.all_text||'').trim().split(/\\s+/).filter(Boolean).length;
 const serverLabel=servers.length?servers.join(', '):'Not disclosed';
 const titleCoverage=pages.length-pagesWithoutTitle,metaCoverage=pages.length-pagesWithoutMeta;
 const schema=pages.flatMap(p=>p.schema||[]);
 const about=pages.find(p=>/about|company|who-we-are/i.test(p.url));const aboutSummary=about?(about.main_text||about.text||'').slice(0,500):'';
 const contactPage=pages.find(p=>/contact|get-in-touch/i.test(p.url));
 const servicePages=pages.filter(p=>/service|services|solution/i.test(p.url));
 const blogPages=pages.filter(p=>/blog|article|news|insight/i.test(p.url));
 const keyTopics=[...new Set(h2.filter(Boolean))].slice(0,20);
 const stopWords=new Set(['there','their','about','which','where','would','these','those','website','business','click','learn','more','with','from','your','that','this','have','will','than','when','what','also','into','over','under','some','they','them','then','been','were','such','each','other','very','just','here','only','page','home','contact','this','that','your','their','then','than','them','were','been','being','have','has','had','does','did','can','could','should','would','shall','may','might','must','not','you','our','are','and','for','the','with','from','into','onto','about','after','before','under','over','between','through','while','where','when','what','who','why','how','all','any','each','few','many','most','some','such','own','same','too','very','just','also','only','more','less','new','get','got','use','used','using']);
 const wordCounts=new Map();for(const word of ((r.all_text||'').toLowerCase().match(/[a-z][a-z-]{3,}/g)||[])){if(!stopWords.has(word))wordCounts.set(word,(wordCounts.get(word)||0)+1);}
 const keywords=[...wordCounts.entries()].sort((a,b)=>b[1]-a[1]).slice(0,18).map(([word])=>word);
 const keywordSource=[home.title||'',...(home.h1||[]),...h2].join(' ').toLowerCase();
 const phraseCounts=new Map();
 for(const phrase of keywordSource.match(/[a-z][a-z-]*(?:\s+[a-z][a-z-]*){1,4}/g)||[]){const clean=phrase.trim().replace(/\s+/g,' ');if(clean.length>5&&!stopWords.has(clean.split(' ')[0]))phraseCounts.set(clean,(phraseCounts.get(clean)||0)+1);}
 for(const [word,count] of wordCounts){if(count>=3)phraseCounts.set(word,(phraseCounts.get(word)||0)+count);}
 const primaryKeyword=[...phraseCounts.entries()].sort((a,b)=>b[1]-a[1]||a[0].length-b[0].length)[0]?.[0]||keywords[0]||'Not enough content to identify';
 const keywordDifficulty='Unavailable — a keyword data provider/API is required for a genuine KD score.';
 const categoryEstimate=schemaTypes.filter(t=>!['Organization','WebSite','Person','WebPage','Thing'].includes(t)).slice(0,3).join(', ')||keyTopics.slice(0,3).join(', ')||'Not enough evidence';
 const purpose=description!=='Not Found'?description:(h1[0]||titles[0]||'Could not confidently infer the website purpose.');
 const weak=[];if(homeBlocked)weak.push('The website blocked the scanner (HTTP '+home.status+'); on-page SEO could not be assessed.');else{if(!home.title)weak.push('Homepage title was not found.');if(!home.description)weak.push('Homepage meta description was not found.');if(!h1.length)weak.push('No H1 heading was detected on scanned pages.');if(noAlt.length)weak.push(noAlt.length+' scanned images have missing ALT text.');if(!home.canonical)weak.push('Homepage canonical URL was not detected.');if(!uniqueTech.includes('ga4'))weak.push('Google Analytics 4 was not detected; website traffic and performance measurement may not be configured.');}if(internalBroken.length)weak.push(internalBroken.length+' checked page(s) returned an HTTP error.');
 const opportunity=[];if(!about)opportunity.push('Create or improve a clear About page.');if(!servicePages.length)opportunity.push('Make important service pages easy to find.');if(!blogPages.length)opportunity.push('Publish helpful articles around customer questions.');if(noAlt.length)opportunity.push('Add descriptive ALT text to meaningful images.');if(!home.description)opportunity.push('Write a unique homepage meta description.');
 const checks=[];
 const titleLength=(home.title||'').trim().length, metaLength=(home.description||'').trim().length;
 checks.push({label:'Title length',pass:titleLength>=30&&titleLength<=60});
 checks.push({label:'Meta description length',pass:metaLength>=120&&metaLength<=160});
 checks.push({label:'Homepage H1',pass:(home.h1||[]).length===1});
 checks.push({label:'Canonical URL',pass:!!home.canonical});
 if(allImages.length)checks.push({label:'Image ALT coverage',pass:noAlt.length===0});
 const seoScore=checks.length?Math.round(checks.filter(x=>x.pass).length/checks.length*100):0;
 const scoreState=seoScore>=80?'good':seoScore>=50?'warn':'bad';
 const titleState=homeBlocked?'neutral':(!home.title?'bad':(titleLength>=30&&titleLength<=60?'good':'warn'));
 const metaState=homeBlocked?'neutral':(!home.description?'bad':(metaLength>=120&&metaLength<=160?'good':'warn'));
 const h1State=homeBlocked?'neutral':((home.h1||[]).length===1?'good':((home.h1||[]).length===0?'bad':'warn'));
 const altState=homeBlocked?'neutral':(!allImages.length?'neutral':(noAlt.length===0?'good':(noAlt.length===allImages.length?'bad':'warn')));
 const robotsState=(r.robots||'').toLowerCase().startsWith('checked')?'good':(r.robots&&r.robots!=='Not checked'?'warn':'neutral');
 const analyticsState=uniqueTech.includes('ga4')?'good':'warn';
 const cmsState=homeBlocked||cmsLabel==='Unknown / Not enough evidence'?'neutral':'good';
 results.innerHTML=
 '<div class="research-result-head"><div><p class="eyebrow">COMPLETED WEBSITE REPORT</p><h2>'+esc(r.url)+'</h2><p class="muted">'+esc(r.created_at)+' · '+pages.length+' pages checked</p></div><span class="research-pill">Scan complete</span></div>'+
 '<div class="research-save-row"><button type="button" class="research-save-button" id="researchSaveLead" data-report-id="'+esc(r.id)+'">＋ Add to Lead Database</button><span class="research-save-status" id="researchSaveStatus">Save this researched website as a new prospect.</span></div>'+
 '<div class="research-report-layout">'+
  '<div class="research-copy-excel-row" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:12px 0"><div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><button type="button" class="copy-contact-button" id="researchCopyExcel" data-copy-row="'+esc(btoa(unescape(encodeURIComponent(JSON.stringify([['Business Name','Website','Email','Phone','Main Keyword','SEO Problem','CMS'],[businessName,r.url,allEmails.join('; '),whatsapps.join('; '),primaryKeyword,weak.join('\\n'),cmsLabel]]))))+'">Copy to Excel</button><span class="research-save-status" id="researchCopyExcelStatus">Paste into Excel with Ctrl + V.</span></div><button type="button" class="copy-contact-button" id="researchDeepToggle" aria-expanded="false">Deep Research</button></div>'+
  '<div class="research-score '+scoreState+'"><div><strong>'+(homeBlocked?'SEO checks unavailable':('Basic SEO check score: '+seoScore+' / 100'))+'</strong><small>'+(homeBlocked?'The website returned HTTP '+esc(home.status)+'. The scanner could not access its page content, so SEO fields cannot be judged.':(checks.filter(x=>x.pass).length+' of '+checks.length+' measurable checks passed. This is a limited scan indicator, not a Google ranking score.'))+'</small></div><span class="research-status '+scoreState+'">'+(homeBlocked?'Scan blocked':(scoreState==='good'?'Good basic setup':(scoreState==='warn'?'Needs improvement':'Many issues found')))+'</span></div>'+
  '<div class="research-legend"><span><i class="research-dot good"></i> Green: OK</span><span><i class="research-dot bad"></i> Red: Missing / issue</span><span><i class="research-dot warn"></i> Yellow: Review</span><span><i class="research-dot neutral"></i> Grey: Unknown</span></div>'+
  '<div class="research-result-grid">'+
  card('01 · Website Information',statusField('Website title',esc(home.title||(homeBlocked?'Could not check':'Not Found')),titleState,homeBlocked?'Page access was blocked; title could not be checked.':(titleLength?titleLength+' characters; basic check: 30–60.':'Title is missing.'))+statusField('Meta description',esc(home.description||(homeBlocked?'Could not check':'Not Found')),metaState,homeBlocked?'Page access was blocked; meta description could not be checked.':(metaLength?metaLength+' characters; basic check: 120–160.':'Meta description is missing.'))+statusField('Domain Age',esc((r.domain_age||{}).age||'Unavailable'),(r.domain_age||{}).status==='available'?'good':'neutral',(r.domain_age||{}).detail||'RDAP registration data could not be retrieved for this domain.')+'<p><b>Business name:</b> '+esc(businessName)+'</p><p><b>Website category / industry:</b> Estimate only — '+esc(categoryEstimate)+'</p><p><b>Homepage URL:</b> '+link(r.url)+'</p><p><b>Pages scanned:</b> '+pages.length+'</p><p><b>Pages with title tags:</b> '+titleCoverage+' / '+pages.length+'</p><p><b>Pages with meta descriptions:</b> '+metaCoverage+' / '+pages.length+'</p><p><b>Average page load:</b> '+averageLoadMs+' ms</p><p><b>Average server response (TTFB):</b> '+avg+' ms</p><p><b>Server:</b> '+esc(serverLabel)+'</p><p><b>CDN / cache:</b> '+esc(cdn)+'</p><p><b>Scanned page data size:</b> '+(bytes/1024).toFixed(1)+' KB</p>')+
  card('02 · SEO Information',statusField('Homepage H1',homeBlocked?'Could not check':esc((home.h1||[]).length+' detected'),h1State,homeBlocked?'Page access was blocked; headings could not be checked.':'Basic check: one clear H1 on the homepage.')+statusField('Canonical URL',home.canonical?link(home.canonical):(homeBlocked?'Could not check':'Not Found'),homeBlocked?'neutral':(home.canonical?'good':'bad'))+statusField('Image ALT Tag',homeBlocked?'Could not check':esc('Total images: '+allImages.length+' · ALT present: '+allAlt.length+' · ALT missing: '+noAlt.length),altState,homeBlocked?'Page access was blocked; images could not be checked.':(noAlt.length?noAlt.length+' images are missing ALT tags.':'All detected images have ALT tags.'))+statusField('Robots.txt',esc(r.robots||'Not checked'),robotsState)+'<p><b>Detected primary keyword (estimated):</b> '+esc(primaryKeyword)+'</p><p><b>Keyword Difficulty (KD):</b> '+esc(keywordDifficulty)+'</p><p><small>Primary keyword is inferred from visible text, not verified search-demand data.</small></p><p><b>Heading structure:</b> '+esc(headingSummary)+'</p><p><b>Pages without H1:</b> '+pagesWithoutH1+'</p><p><b>Pages with multiple H1s:</b> '+pagesMultipleH1+'</p><p><b>Pages without title:</b> '+pagesWithoutTitle+'</p><p><b>Pages without meta description:</b> '+pagesWithoutMeta+'</p><p><b>Duplicate page titles:</b> '+duplicateTitleCount+'</p><p><b>Internal links found:</b> '+internalLinkCount+'</p><p><b>External links found:</b> '+externalLinkCount+'</p><p><b>Estimated scanned word count:</b> '+totalWords.toLocaleString()+'</p><p><b>Redirected pages:</b> '+redirects.length+'</p>')+
  card('03 · Business & Contact Information',statusField('Business name',esc(businessName),homeBlocked?'neutral':(businessName!=='Not Found'?'good':'bad'))+statusField('WhatsApp',whatsapps.length?whatsapps.map(link).join(', '):'Not Found',homeBlocked?'neutral':(whatsapps.length?'good':'neutral'))+copyContactField('Email address',allEmails,homeBlocked?'neutral':(allEmails.length?'good':'bad'))+copyContactField('Phone number',phones,homeBlocked?'neutral':(phones.length?'good':'bad'))+statusField('Business address',esc(businessAddress),homeBlocked?'neutral':(businessAddress!=='Not Found in structured data'?'good':'neutral'))+statusField('Contact page',contactPage?link(contactPage.url):'Not Found among scanned pages',homeBlocked?'neutral':(contactPage?'good':'bad'))+statusField('About page',about?link(about.url):'Not Found among scanned pages',homeBlocked?'neutral':(about?'good':'warn'))+statusField('Social media profiles',socials.length?socials.map(link).join(', '):'Not Found',homeBlocked?'neutral':(socials.length?'good':'warn'))+'<p><b>Service pages found:</b> '+servicePages.length+'</p><p><b>Blog / article pages found:</b> '+blogPages.length+'</p><p><b>WhatsApp contacts:</b> '+whatsapps.length+'</p><p><b>Email addresses found:</b> '+allEmails.length+'</p><p><b>Phone numbers found:</b> '+phones.length+'</p><p><b>Structured data types:</b> '+esc(schemaTypes.length?schemaTypes.join(', '):'Not detected')+'</p><p><b>About page preview:</b> '+esc(aboutSummary?aboutSummary.slice(0,220):'No About page text found in scanned pages.')+'</p>')+
  card('04 · Technology Information',statusField('CMS / Website Platform',esc(cmsLabel),cmsState,cmsConfidence)+statusField('Google Analytics 4',uniqueTech.includes('ga4')?'Detected':'Not detected',analyticsState,uniqueTech.includes('ga4')?'A GA4 tracking clue was found.':'No GA4 tracking clue was detected; analytics is for measurement, not a direct ranking factor.')+'<p><small>Custom PHP or other custom-built labels are estimates based on public technical evidence, not server access.</small></p>')+
  card('05 · Research Summary','<p><b>Homepage URL:</b></p><div class="copy-contact-row"><span class="copy-contact-value">'+link(r.url)+'</span><button type="button" class="copy-contact-button" data-copy-value="'+esc(r.url)+'" aria-label="Copy homepage URL">Copy URL</button></div><p style="margin-top:14px"><b>Technical SEO issues:</b></p>'+list(weak,s=>esc(s)))+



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
 }catch(e){showError(e.message||'Scan failed.');}
 finally{start.disabled=false;start.textContent='Start Research Scan';}
}
results.addEventListener('click',async e=>{
 const deepButton=e.target.closest('#researchDeepToggle');
 if(deepButton){
  const expanded=results.classList.toggle('show-deep');
  deepButton.textContent=expanded?'Hide Deep Research':'Deep Research';
  deepButton.setAttribute('aria-expanded',expanded?'true':'false');
  return;
 }
 const excelButton=e.target.closest('#researchCopyExcel');
 if(excelButton){
  const encoded=excelButton.dataset.copyRow||'';
  const status=document.getElementById('researchCopyExcelStatus');
  try{
   const rows=JSON.parse(decodeURIComponent(escape(atob(encoded))));
   const htmlEscape=value=>String(value??'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
   const html='<table><tbody>'+rows.map(row=>'<tr>'+row.map(cell=>'<td>'+htmlEscape(cell).replace(/\\r?\\n/g,'<br>')+'</td>').join('')+'</tr>').join('')+'</tbody></table>';
   const plain=rows.map(row=>row.map(cell=>String(cell??'').replace(/\\r?\\n/g,'; ')).join('\\t')).join('\\n');
   if(navigator.clipboard&&window.isSecureContext&&window.ClipboardItem){
    await navigator.clipboard.write([new ClipboardItem({'text/html':new Blob([html],{type:'text/html'}),'text/plain':new Blob([plain],{type:'text/plain'})})]);
   }else{
    const temp=document.createElement('textarea');temp.value=plain;temp.setAttribute('readonly','');temp.style.position='fixed';temp.style.opacity='0';document.body.appendChild(temp);temp.select();
    const copied=document.execCommand('copy');temp.remove();if(!copied)throw new Error('Copy was blocked by the browser.');
   }
   excelButton.textContent='Copied!';
   if(status)status.textContent='Paste into Excel with Ctrl + V.';
   window.setTimeout(()=>{excelButton.textContent='Copy to Excel';},1600);
  }catch(error){if(status)status.textContent='Copy failed. Please try again.';}
  return;
 }
 const copyButton=e.target.closest('.copy-contact-button');
 if(copyButton){
  const value=copyButton.dataset.copyValue||'';
  if(!value)return;
  const original=copyButton.textContent;
  try{
   if(navigator.clipboard&&window.isSecureContext){await navigator.clipboard.writeText(value);}
   else{
    const temp=document.createElement('textarea');temp.value=value;temp.setAttribute('readonly','');temp.style.position='fixed';temp.style.opacity='0';document.body.appendChild(temp);temp.select();
    const copied=document.execCommand('copy');temp.remove();if(!copied)throw new Error('Copy was blocked by the browser.');
   }
   copyButton.textContent='Copied!';
   copyButton.setAttribute('aria-label','Copied '+value);
   window.setTimeout(()=>{copyButton.textContent=original;copyButton.setAttribute('aria-label','Copy contact detail');},1400);
  }catch(error){copyButton.textContent='Copy failed';window.setTimeout(()=>{copyButton.textContent=original;},1600);}
  return;
 }
});
results.addEventListener('click',async e=>{
 const button=e.target.closest('#researchSaveLead');if(!button||button.disabled)return;
 const status=document.getElementById('researchSaveStatus');
 button.disabled=true;button.textContent='Saving lead…';status.textContent='Adding website details to Lead Database…';
 try{
  const saved=await api('save_lead',{id:button.dataset.reportId});
  button.textContent=saved.exists?'Already in Lead Database':'Added to Lead Database';
  status.textContent=saved.message||'Saved successfully.';
  const link=document.createElement('a');link.className='research-save-link';link.href='acquisition-leads.php';link.textContent='Open Lead Database →';
  status.insertAdjacentElement('afterend',link);
 }catch(error){button.disabled=false;button.textContent='＋ Add to Lead Database';status.textContent=error.message||'Could not save this lead.';}
});
clear.addEventListener('click',()=>{
 input.value='';
 msg.textContent='';msg.className='research-message';
 progress.style.display='none';bar.style.width='0%';
 results.innerHTML='';results.style.display='none';
 input.focus();
});
form.addEventListener('submit',e=>{e.preventDefault();if(input.value.trim())runScan(input.value.trim());});

})();
</script>
</body></html>
