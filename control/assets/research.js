(function(){
'use strict';
const endpoint='research-scan.php';
const form=document.getElementById('researchForm'), input=document.getElementById('researchUrl');
const csrf=form ? (form.dataset.csrf || '') : '';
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
  '<div class="research-copy-excel-row" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:12px 0"><div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><button type="button" class="copy-contact-button" id="researchCopyExcel" data-copy-row="'+esc(btoa(unescape(encodeURIComponent(JSON.stringify([['Business Name','Website','Email','Phone','Main Keyword','SEO Problem','CMS'],[businessName,r.url,allEmails.join('; '),whatsapps.join('; '),primaryKeyword,weak.join('\\n'),cmsLabel]])))))+'">Copy to Excel</button><span class="research-save-status" id="researchCopyExcelStatus">Paste into Excel with Ctrl + V.</span></div><button type="button" class="copy-contact-button" id="researchDeepToggle" aria-expanded="false">Deep Research</button></div>'+
  '<div class="research-score '+scoreState+'"><div><strong>'+(homeBlocked?'SEO checks unavailable':('Basic SEO check score: '+seoScore+' / 100'))+'</strong><small>'+(homeBlocked?'The website returned HTTP '+esc(home.status)+'. The scanner could not access its page content, so SEO fields cannot be judged.':(checks.filter(x=>x.pass).length+' of '+checks.length+' measurable checks passed. This is a limited scan indicator, not a Google ranking score.'))+'</small></div><span class="research-status '+scoreState+'">'+(homeBlocked?'Scan blocked':(scoreState==='good'?'Good basic setup':(scoreState==='warn'?'Needs improvement':'Many issues found')))+'</span></div>'+
  '<div class="research-legend"><span><i class="research-dot good"></i> Green: OK</span><span><i class="research-dot bad"></i> Red: Missing / issue</span><span><i class="research-dot warn"></i> Yellow: Review</span><span><i class="research-dot neutral"></i> Grey: Unknown</span></div>'+
  '<div class="research-result-grid">'+
  card('01 · Website Information',statusField('Website title',esc(home.title||(homeBlocked?'Could not check':'Not Found')),titleState,homeBlocked?'Page access was blocked; title could not be checked.':(titleLength?titleLength+' characters; basic check: 30–60.':'Title is missing.'))+statusField('Meta description',esc(home.description||(homeBlocked?'Could not check':'Not Found')),metaState,homeBlocked?'Page access was blocked; meta description could not be checked.':(metaLength?metaLength+' characters; basic check: 120–160.':'Meta description is missing.'))+'<p><b>Business name:</b> '+esc(businessName)+'</p><p><b>Website category / industry:</b> Estimate only — '+esc(categoryEstimate)+'</p><p><b>Homepage URL:</b> '+link(r.url)+'</p><p><b>Pages scanned:</b> '+pages.length+'</p><p><b>Pages with title tags:</b> '+titleCoverage+' / '+pages.length+'</p><p><b>Pages with meta descriptions:</b> '+metaCoverage+' / '+pages.length+'</p><p><b>Average page load:</b> '+averageLoadMs+' ms</p><p><b>Average server response (TTFB):</b> '+avg+' ms</p><p><b>Server:</b> '+esc(serverLabel)+'</p><p><b>CDN / cache:</b> '+esc(cdn)+'</p><p><b>Scanned page data size:</b> '+(bytes/1024).toFixed(1)+' KB</p>')+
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
   const html='<table><thead><tr>'+rows[0].map(cell=>'<th>'+htmlEscape(cell)+'</th>').join('')+'</tr></thead><tbody>'+rows.slice(1).map(row=>'<tr>'+row.map(cell=>'<td>'+htmlEscape(String(cell??'').replace(/\r?\n/g,'; '))+'</td>').join('')+'</tr>').join('')+'</tbody></table>';
   const plain=rows.map(row=>row.map(cell=>String(cell??'').replace(/\r?\n/g,'; ').replace(/[\t\r\n]+/g,' ')).join('\t')).join('\n');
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
start.addEventListener('click',e=>{e.preventDefault();if(!start.disabled&&input.value.trim())runScan(input.value.trim());});
form.addEventListener('submit',e=>{e.preventDefault();if(!start.disabled&&input.value.trim())runScan(input.value.trim());});

})();
