(function(){
"use strict";
const LEGACY_API="https://api.github.com/repos/grabuild/grabuild/contents/content/blog?ref=main";
const LEGACY_RAW="https://raw.githubusercontent.com/grabuild/grabuild/main/";
function parseFrontmatter(source){
 const match=source.match(/^---\\s*\\r?\\n([\\s\\S]*?)\\r?\\n---\\s*\\r?\\n?/);
 if(!match||!window.jsyaml)return {data:{},body:source};
 return {data:jsyaml.load(match[1])||{},body:source.slice(match[0].length)};
}
function esc(value){return String(value||"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));}
function dateText(value){if(!value)return "";const d=new Date(value);return isNaN(d)?String(value):d.toLocaleDateString("en-GB",{day:"numeric",month:"short",year:"numeric"});}
async function getLegacyPosts(){
 try{
  const response=await fetch(LEGACY_API,{headers:{Accept:"application/vnd.github+json"}});
  if(!response.ok)return [];
  const files=await response.json();
  const markdownFiles=files.filter(f=>f.type==="file"&&f.name.endsWith(".md"));
  return (await Promise.all(markdownFiles.map(async file=>{
   const r=await fetch(LEGACY_RAW+"content/blog/"+encodeURIComponent(file.name));
   if(!r.ok)return null;
   const parsed=parseFrontmatter(await r.text()),d=parsed.data;
   if(d.draft===true)return null;
   return {slug:file.name.replace(/\\.md$/,""),title:d.title||file.name.replace(/\\.md$/,""),date:d.date||"",category:d.category||"SEO",excerpt:d.excerpt||"",image:d.featured_image||"",imageAlt:d.featured_image_alt||d.title||"",seoTitle:d.seo_title||"",description:d.meta_description||"",source:"legacy"};
  }))).filter(Boolean);
 }catch(e){return [];}
}
async function getPosts(){
 const [legacy, fresh]=await Promise.all([
  getLegacyPosts(),
  fetch("/blog/feed.php").then(r=>r.ok?r.json():[]).catch(()=>[])
 ]);
 const bySlug=new Map(legacy.map(p=>[p.slug,p]));
 fresh.forEach(p=>bySlug.set(p.slug,{...p,source:"cms"}));
 return [...bySlug.values()].sort((a,b)=>new Date(b.date)-new Date(a.date));
}
async function renderList(){
 const list=document.getElementById("gb-blog-list");if(!list)return;
 try{
  const posts=await getPosts();
  const count=document.getElementById("gb-post-count");
  if(count)count.textContent=posts.length+" "+(posts.length===1?"article":"articles");
  if(!posts.length){list.innerHTML='<p class="gb-blog-status">No articles have been published yet. Please check back soon.</p>';return;}
  list.innerHTML=posts.map(p=>'<article class="gb-post-card">'+(p.image?'<img src="'+esc(p.image)+'" alt="'+esc(p.title)+'" loading="lazy">':'<div class="gb-post-placeholder"></div>')+'<div class="gb-post-card-body"><span class="gb-post-category">'+esc(p.category)+'</span><div class="gb-post-meta">'+esc(dateText(p.date))+'</div><h3>'+esc(p.title)+'</h3><p>'+esc(p.excerpt)+'</p><a class="gb-post-read" href="/blog/post.html?slug='+encodeURIComponent(p.slug)+'">Read article →</a></div></article>').join("");
 }catch(e){list.innerHTML='<p class="gb-blog-status">Articles could not be loaded right now. Please try again later.</p>';}
}
function setMeta(selector,attribute,value){
 let el=document.querySelector(selector);
 if(!el){el=document.createElement("meta");const match=selector.match(/name="([^"]+)"/)||selector.match(/property="([^"]+)"/);if(match){if(selector.includes("property="))el.setAttribute("property",match[1]);else el.setAttribute("name",match[1]);document.head.appendChild(el);}}
 if(el)el.setAttribute(attribute,value);
}
function safeMarkdown(markdown){
 const html=window.marked?marked.parse(markdown||""):"<pre>"+esc(markdown)+"</pre>";
 return window.DOMPurify?DOMPurify.sanitize(html):esc(markdown).replace(/\\n/g,"<br>");
}
async function renderArticle(){
 const root=document.getElementById("gb-article");if(!root)return;
 const slug=new URLSearchParams(location.search).get("slug");
 if(!slug||!/^[a-z0-9-]+$/i.test(slug)){root.innerHTML='<p class="gb-blog-status">Article not found. <a href="/blog/">Return to the blog</a>.</p>';return;}
 try{
  let d=null,body="";
  const cms=await fetch("/blog/article.php?slug="+encodeURIComponent(slug));
  if(cms.ok){const article=await cms.json();d={title:article.title,date:article.date,category:article.category,excerpt:article.excerpt,featured_image:article.featured_image,featured_image_alt:article.featured_image_alt,seo_title:article.seo_title,meta_description:article.meta_description,canonical:article.canonical};body=article.body||"";}
  else{
   const response=await fetch(LEGACY_RAW+"content/blog/"+encodeURIComponent(slug)+".md");
   if(!response.ok)throw new Error("Not found");
   const parsed=parseFrontmatter(await response.text());d=parsed.data;body=parsed.body;
   if(d.draft===true)throw new Error("Not found");
  }
  const title=d.title||slug.replace(/-/g," "),description=d.meta_description||d.excerpt||"SEO guidance for small businesses.";
  document.title=(d.seo_title||d.seoTitle||title)+" | Grabuild";
  setMeta('meta[name="description"]',"content",description);
  setMeta('meta[property="og:title"]',"content",title);
  setMeta('meta[property="og:description"]',"content",description);
  setMeta('meta[property="og:type"]',"content","article");
  const canonical=document.querySelector('link[rel="canonical"]');
  if(canonical)canonical.href=d.canonical||("https://grabuild.com/blog/post.html?slug="+encodeURIComponent(slug));
  root.innerHTML='<header class="gb-article-header"><p class="gb-blog-eyebrow">'+esc(d.category||"SEO")+' · '+esc(dateText(d.date))+'</p><h1>'+esc(title)+'</h1><p class="gb-article-excerpt">'+esc(d.excerpt||"")+'</p></header>'+(d.featured_image?'<img class="gb-article-cover" src="'+esc(d.featured_image)+'" alt="'+esc(d.featured_image_alt||title)+'">':'')+'<div class="gb-article-body">'+safeMarkdown(body)+'</div>';
 }catch(e){root.innerHTML='<p class="gb-blog-status">This article could not be found. <a href="/blog/">Return to the blog</a>.</p>';}
}
document.addEventListener("DOMContentLoaded",function(){renderList();renderArticle();});
})();