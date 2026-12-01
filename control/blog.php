<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$posts = read_json('posts.json', []);
$autosavedDrafts = read_json('drafts.json', []);
$categories = read_json('categories.json', ['SEO Guides','Technical SEO','Local SEO','Business']);
$categories = array_values(array_unique(array_filter(array_map('strval', $categories))));
$notice = ''; $error = ''; $editing = null;
function clean_slug(string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9-]+/', '-', $value) ?? '';
    return trim(preg_replace('/-+/', '-', $value) ?? '', '-');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $error = 'Your session expired. Please reload and try again.';
    else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'delete_draft') {
            $draftKey = trim((string)($_POST['draft_key'] ?? ''));
            $autosavedDrafts = array_values(array_filter($autosavedDrafts, fn($d) => ($d['draft_key'] ?? '') !== $draftKey));
            if (write_json('drafts.json', $autosavedDrafts)) $notice = 'Draft removed.';
            else $error = 'Could not remove draft.';
        } elseif ($action === 'delete') {
            $slug = clean_slug((string)($_POST['slug'] ?? ''));
            $posts = array_values(array_filter($posts, fn($p) => ($p['slug'] ?? '') !== $slug));
            if (write_json('posts.json', $posts)) $notice = 'Article deleted.';
            else $error = 'Could not save changes. Check private storage permissions.';
        } elseif ($action === 'save') {
            $title=trim((string)($_POST['title']??'')); $excerpt=trim((string)($_POST['excerpt']??''));
            $body=trim((string)($_POST['body']??'')); $slug=clean_slug((string)($_POST['slug']??''));
            $selectedCategories=array_values(array_intersect($categories, array_map('strval',(array)($_POST['categories']??[]))));
            $tags=array_values(array_unique(array_filter(array_map('trim',explode(',',(string)($_POST['tags']??''))))));
            $seoTitle=trim((string)($_POST['seo_title']??'')); $description=trim((string)($_POST['meta_description']??''));
            $canonical=trim((string)($_POST['canonical']??'')); $image=trim((string)($_POST['featured_image']??''));
            $imageAlt=trim((string)($_POST['featured_image_alt']??'')); $published=isset($_POST['published']);
            $originalSlug=clean_slug((string)($_POST['original_slug']??'')); $draftKey=trim((string)($_POST['draft_key']??''));
            if($title===''||$slug===''||$body==='') $error='Title, URL slug and article content are required.';
            elseif(strlen($title)>180||strlen($description)>320||strlen($excerpt)>500||strlen($body)>150000||strlen($imageAlt)>500) $error='A text field is too long. Article content limit is 150 KB.';
            elseif($canonical!==''&&!filter_var($canonical,FILTER_VALIDATE_URL)) $error='Canonical URL must be a valid URL.';
            elseif($image!==''&&!filter_var($image,FILTER_VALIDATE_URL)) $error='Featured image must be a valid URL.';
            else {
                foreach($posts as $p) if(($p['slug']??'')===$slug && $slug!==$originalSlug){$error='That URL slug is already in use.';break;}
                if($error===''){
                    $existing=null;
                    foreach($posts as $p) if($originalSlug!=='' && ($p['slug']??'')===$originalSlug) $existing=$p;
                    $record=[
                        'slug'=>$slug,'draft_key'=>$draftKey,'title'=>$title,'excerpt'=>$excerpt,
                        'categories'=>$selectedCategories,'category'=>$selectedCategories[0]??'',
                        'tags'=>$tags,'body'=>$body,'seo_title'=>$seoTitle,'meta_description'=>$description,
                        'canonical'=>$canonical,'featured_image'=>$image,'featured_image_alt'=>$imageAlt,
                        'published'=>$published,'date'=>$existing['date']??gmdate('Y-m-d'),'updated_at'=>gmdate('c')
                    ];
                    if($existing) $posts=array_values(array_filter($posts,fn($p)=>($p['slug']??'')!==($existing['slug']??'')));
                    array_unshift($posts,$record);
                    if(write_json('posts.json',$posts)){
                        $autosavedDrafts=array_values(array_filter($autosavedDrafts,fn($d)=>($d['draft_key']??'')!==$draftKey));
                        write_json('drafts.json',$autosavedDrafts);
                        header('Location: blog.php?saved=1');exit;
                    }
                    $error='Could not save the article. Check private storage permissions.';
                }
            }
        }
    }
}
if(isset($_GET['edit'])){$requested=clean_slug((string)$_GET['edit']);foreach($posts as $p)if(($p['slug']??'')===$requested)$editing=$p;}
if(isset($_GET['edit_draft'])){$requested=(string)$_GET['edit_draft'];foreach($autosavedDrafts as $d)if(($d['draft_key']??'')===$requested)$editing=$d;}
if(isset($_GET['saved']))$notice='Article saved successfully.';
$publishedCount=count(array_filter($posts,fn($p)=>!empty($p['published'])));
$draftCount=(count($posts)-$publishedCount)+count($autosavedDrafts); $totalArticles=count($posts)+count($autosavedDrafts); $allEntries=array_merge($posts,array_map(function($d){$d['_autosaved']=true;return $d;},$autosavedDrafts)); $csrf=csrf_token();
$editCategories=(array)($editing['categories']??(!empty($editing['category'])?[$editing['category']]:[]));
$editTags=implode(', ',(array)($editing['tags']??[]));
?>
<!doctype html><html lang="en-GB"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Blog Management | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261204">
<style>
.category-picker{display:flex;flex-wrap:wrap;gap:9px;margin:8px 0 14px}.category-choice{display:inline-flex;align-items:center;gap:7px;background:#f2efff;border:1px solid #ddd5ff;border-radius:9px;padding:8px 11px;font-size:13px}.category-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.small-action{border:0;border-radius:9px;padding:9px 13px;background:#eee9ff;color:#4730a0;font-weight:700;cursor:pointer}.tag-input{width:100%}.alt-field{margin-top:9px}.autosave-status{font-size:12px;color:#68708a}.autosave-status.saving{color:#a45a00}.autosave-status.saved{color:#16804a}.post-filter{display:flex;gap:8px;margin:12px 0 16px}.post-filter a{padding:7px 12px;border-radius:20px;background:#f0eff7;color:#4d4b60;text-decoration:none;font-size:13px}.post-filter a.active{background:#282044;color:white}.post-admin-item[hidden]{display:none!important}

.modern-toolbar{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:13px;background:linear-gradient(145deg,#f8f9fc,#f2f4f9);border:1px solid #e5e8f0;border-radius:13px}
.toolbar-group{display:flex;flex-wrap:wrap;align-content:flex-start;align-items:center;gap:6px;min-width:0;padding:10px 11px;background:#fff;border:1px solid #e7eaf1;border-radius:10px;box-shadow:0 2px 7px rgba(36,48,76,.035)}
.toolbar-group-title{display:flex;align-items:center;flex:0 0 100%;width:100%;margin:0 0 3px;padding:0 0 7px;border-bottom:1px solid #f0f1f5;font-size:10px;font-weight:800;letter-spacing:.09em;text-transform:uppercase;color:#7c8499}
.modern-toolbar button,.modern-toolbar select,.toolbar-color{display:inline-flex;flex:0 0 auto;align-items:center;justify-content:center;gap:5px;min-width:34px;min-height:32px;margin:0;padding:6px 9px;border:1px solid #e2e6ee;border-radius:7px;background:#fff;color:#394563;font:600 12px 'Hanken Grotesk',sans-serif;box-shadow:none;cursor:pointer;transition:background .15s,border-color .15s,color .15s}
.modern-toolbar button:hover{background:#fff1f3;border-color:#ffcbd4;color:#a83e56;box-shadow:none;transform:none}
.modern-toolbar button:focus-visible{outline:2px solid rgba(255,120,141,.35);outline-offset:1px}
.modern-toolbar button:disabled{opacity:.35;cursor:not-allowed;background:#f7f8fa}
.modern-toolbar select{width:auto;max-width:78px;min-width:70px;padding:6px 7px;background:#fbfcfe}
.toolbar-color{min-width:39px;padding:4px 6px;font-weight:800}
.toolbar-color input{width:21px;height:21px;margin:0;padding:0;border:0;background:transparent;cursor:pointer}
.toolbar-group:nth-child(4){grid-column:1/-1}
.toolbar-group:nth-child(4) button{min-width:44px}
.toolbar-group:last-child{grid-column:auto}
@media(max-width:650px){.modern-toolbar{grid-template-columns:1fr;padding:9px;gap:8px}.toolbar-group:nth-child(4){grid-column:auto}.toolbar-group{padding:9px}.modern-toolbar button{min-height:30px;padding:5px 8px;font-size:11px}}
.html-source{display:block;width:100%;min-height:68vh;padding:24px;border:0;outline:0;resize:vertical;background:#172033;color:#D9E5FF;font:13px/1.7 ui-monospace,SFMono-Regular,Consolas,monospace;tab-size:2}
.html-source[hidden]{display:none}
.article-editor img{cursor:pointer}
.article-editor img:focus{outline:2px solid #FF788D}
@media(max-width:650px){.modern-toolbar select{max-width:110px}.toolbar-divider{display:none}.modern-toolbar button{font-size:11px;padding:7px 8px}}
</style></head><body><div class="app-shell">
<aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p>
<nav aria-label="Admin navigation"><a href="dashboard.php">Overview</a><a class="active" href="blog.php">Blog Management</a><a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a></nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CONTENT WORKSPACE</p><h1>Blog Management</h1><p class="muted topbar-subtitle">Write, format, optimise and publish your articles.</p></div><a class="text-link" href="/blog/" target="_blank" rel="noopener">View public blog ↗</a></header>
<?php if($notice):?><div class="notice"><?=h($notice)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=h($error)?></div><?php endif;?>
<div class="blog-stats"><div class="blog-stat"><span>Total articles</span><strong><?=$totalArticles?></strong></div><div class="blog-stat"><span>Published</span><strong><?=$publishedCount?></strong></div><div class="blog-stat"><span>Drafts</span><strong><?=$draftCount?></strong></div></div>
<div class="blog-admin-layout"><section class="editor-panel">
<div class="editor-heading"><div><p class="eyebrow"><?= $editing?'EDIT ARTICLE':'ARTICLE EDITOR'?></p><h2><?= $editing?'Edit your article':'Create a new article'?></h2></div><span class="editor-badge">Classic editor</span></div>
<form method="post" id="article-form"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="save">
<input type="hidden" name="original_slug" value="<?=h((string)($editing['original_slug']??$editing['slug']??''))?>"><input type="hidden" name="draft_key" id="draft-key" value="<?=h((string)($editing['draft_key']??''))?>">
<label for="post-title">Article title</label><input id="post-title" name="title" maxlength="180" required value="<?=h((string)($editing['title']??''))?>" placeholder="Write a clear, useful title">
<div class="form-two-col"><div><label for="post-slug">URL slug</label><input id="post-slug" name="slug" required pattern="[a-zA-Z0-9-]+" value="<?=h((string)($editing['slug']??''))?>" placeholder="small-business-seo-guide"></div>
<div><label>Categories</label><div class="category-tools"><button type="button" class="small-action" id="add-category">＋ Add category</button><span class="hint">Choose one or more</span></div></div></div>
<div class="category-picker" id="category-picker"><?php foreach($categories as $cat):?><label class="category-choice"><input type="checkbox" name="categories[]" value="<?=h($cat)?>" <?=in_array($cat,$editCategories,true)?'checked':''?>><?=h($cat)?></label><?php endforeach;?></div>
<p class="hint">Public article URL: grabuild.com/blog/post.html?slug=<span id="slug-preview"><?=h((string)($editing['slug']??'your-article'))?></span></p>
<label for="post-tags">Tags</label><input class="tag-input" id="post-tags" name="tags" value="<?=h($editTags)?>" placeholder="SEO, Small Business, Google, UK"><p class="hint">Separate tags with commas.</p>
<label for="post-excerpt">Short introduction</label><textarea id="post-excerpt" name="excerpt" rows="3" maxlength="500" placeholder="A short summary shown on the blog listing."><?=h((string)($editing['excerpt']??''))?></textarea>
<div class="image-manager"><div><label for="featured-image">Featured image</label><p class="hint">Upload an image or paste an existing image URL.</p></div>
<div class="image-controls"><input id="featured-image" name="featured_image" type="url" value="<?=h((string)($editing['featured_image']??''))?>" placeholder="https://grabuild.com/uploads/blog/image.webp"><label class="upload-button" for="featured-upload">Upload image</label><input id="featured-upload" type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden></div>
<label class="alt-field" for="featured-image-alt">Featured image ALT text</label><input id="featured-image-alt" name="featured_image_alt" maxlength="500" value="<?=h((string)($editing['featured_image_alt']??''))?>" placeholder="Describe the featured image for accessibility and SEO">
<div id="featured-preview" class="featured-preview" <?=empty($editing['featured_image'])?'hidden':''?>><?php if(!empty($editing['featured_image'])):?><img src="<?=h((string)$editing['featured_image'])?>" alt="Featured image preview"><?php endif;?></div></div>
<label>Article content</label><div class="rich-editor"><div class="editor-toolbar modern-toolbar" role="toolbar" aria-label="Article formatting">
<div class="toolbar-group"><span class="toolbar-group-title">History</span><button type="button" id="undo-edit" title="Undo" aria-label="Undo">↶ Undo</button><button type="button" id="redo-edit" title="Redo" aria-label="Redo">↷ Redo</button></div>
<div class="toolbar-group"><span class="toolbar-group-title">Text</span><button type="button" data-cmd="bold"><strong>B</strong></button><button type="button" data-cmd="italic"><em>I</em></button><button type="button" data-cmd="underline"><u>U</u></button><button type="button" data-cmd="strikeThrough"><s>S</s></button><select id="font-size" aria-label="Text size"><option value="">Size</option><option value="12">12px</option><option value="14">14px</option><option value="16">16px</option><option value="18">18px</option><option value="22">22px</option><option value="28">28px</option><option value="36">36px</option></select><label class="toolbar-color" title="Text colour">A <input type="color" id="text-colour" value="#26324D" aria-label="Text colour"></label><label class="toolbar-color" title="Highlight colour">▰ <input type="color" id="highlight-colour" value="#FFF0A8" aria-label="Highlight colour"></label></div>
<div class="toolbar-group"><span class="toolbar-group-title">Alignment</span><button type="button" data-align="left">Left</button><button type="button" data-align="center">Centre</button><button type="button" data-align="right">Right</button><button type="button" data-align="justify">Justify</button></div>
<div class="toolbar-group"><span class="toolbar-group-title">Structure</span><button type="button" data-block="H2">H2</button><button type="button" data-block="H3">H3</button><button type="button" data-block="P">Paragraph</button><button type="button" data-cmd="insertUnorderedList">• List</button><button type="button" data-cmd="insertOrderedList">1. List</button><button type="button" data-cmd="formatBlock" data-value="BLOCKQUOTE">Quote</button><button type="button" data-cmd="insertHorizontalRule">— Line</button><button type="button" data-cmd="removeFormat">Clear</button></div>
<div class="toolbar-group"><span class="toolbar-group-title">Images & links</span><button type="button" id="insert-link">Link</button><button type="button" id="insert-image">Image</button><button type="button" id="edit-image-alt">Image ALT</button><button type="button" id="crop-image">Crop</button><button type="button" id="image-left">Left</button><button type="button" id="image-right">Right</button><button type="button" id="image-centre">Centre</button><button type="button" id="image-full">Full width</button></div>
<div class="toolbar-group"><span class="toolbar-group-title">Source</span><button type="button" id="toggle-html">HTML Code</button></div>
</div>
<textarea id="html-source" class="html-source" spellcheck="false" aria-label="HTML source code" hidden></textarea>
<div id="article-editor" class="article-editor" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="Start writing your article here..."><?php $bodyValue=(string)($editing['body']??'');if($bodyValue!==''&&preg_match('/^\s*</',$bodyValue))echo $bodyValue;else echo nl2br(h($bodyValue));?></div>
<input type="hidden" name="body" id="article-body"><div class="editor-bottom"><span>Click an inserted image to select it, then use “Image ALT” to add or edit its alt text.</span><span id="word-count">0 words</span></div></div>
<details class="seo-details"><summary>Search engine settings</summary><label for="seo-title">SEO title</label><input id="seo-title" name="seo_title" maxlength="180" value="<?=h((string)($editing['seo_title']??''))?>" placeholder="SEO title for Google">
<label for="meta-description">Meta description</label><textarea id="meta-description" name="meta_description" rows="3" maxlength="320"><?=h((string)($editing['meta_description']??''))?></textarea><label for="canonical-url">Canonical URL (optional)</label><input id="canonical-url" name="canonical" type="url" value="<?=h((string)($editing['canonical']??''))?>"></details>
<label class="check-row"><input type="checkbox" name="published" value="1" <?=!empty($editing['published'])?'checked':''?>> Publish this article</label>
<div class="editor-actions"><button type="submit"><?= $editing?'Save changes':'Save article'?></button><?php if($editing):?><a class="cancel-link" href="blog.php">Cancel editing</a><?php endif;?><span id="autosave-status" class="autosave-status">Draft auto-save is on</span></div></form></section>
<section class="posts-panel"><div class="posts-heading"><div><p class="eyebrow">YOUR CONTENT</p><h2>All articles</h2></div><span class="admin-pill"><?= $publishedCount?> published</span></div>
<div class="post-filter"><a href="#" class="active" data-filter="all">All articles (<?=$totalArticles?>)</a><a href="#" data-filter="published">Published (<?=$publishedCount?>)</a><a href="#" data-filter="draft">Drafts (<?=$draftCount?>)</a></div>
<?php if(!$allEntries):?><div class="empty-state"><span class="empty-icon">✎</span><strong>No articles yet</strong><p>Create your first article using the editor.</p></div><?php else:?><div class="post-admin-list"><?php foreach($allEntries as $p):$isPub=!empty($p['published']);$isAuto=!empty($p['_autosaved']);?><article class="post-admin-item" data-state="<?=$isPub?'published':'draft'?>">
<div class="post-admin-main"><?php if(!empty($p['featured_image'])):?><img class="post-thumb" src="<?=h((string)$p['featured_image'])?>" alt="<?=h((string)($p['featured_image_alt']??''))?>"><?php endif;?><div><strong><?=h((string)($p['title']??'Untitled'))?></strong><p><?=h((string)($p['slug']??''))?></p><span class="post-state <?=$isPub?'is-published':'is-draft'?>"><?=$isPub?'Published':($isAuto?'Auto-saved draft':'Draft')?></span></div></div>
<div class="post-actions"><a href="<?= $isAuto?'blog.php?edit_draft='.rawurlencode((string)$p['draft_key']):'blog.php?edit='.rawurlencode((string)$p['slug']) ?>">Edit</a><?php if($isPub):?><a href="/blog/post.html?slug=<?=rawurlencode((string)$p['slug'])?>" target="_blank" rel="noopener">View</a><?php endif;?><form method="post" onsubmit="return confirm('Delete this article permanently?')"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="slug" value="<?=h((string)$p['slug'])?>"><button type="submit"><?= $isAuto?'Remove draft':'Delete'?></button></form></div></article><?php endforeach;?></div><?php endif;?>
<p class="hint">Use Edit beside any article to continue writing or update its details.</p></section></div><footer>Grabuild Control Panel · Article publishing</footer></main></div>
<script>
(function(){
const editor=document.getElementById('article-editor'),form=document.getElementById('article-form'),body=document.getElementById('article-body'),csrf=<?=json_encode($csrf)?>;
const keyField=document.getElementById('draft-key');if(!keyField.value){keyField.value=(window.crypto&&crypto.randomUUID)?crypto.randomUUID():'draft-'+Date.now()+'-'+Math.random().toString(36).slice(2);}
let selectedImage=null,dirty=false,saving=false,lastSaved='',savedRange=null;
let historyStack=[editor.innerHTML],historyIndex=0,historyTimer=null,applyingHistory=false;
function saveSelection(){const sel=window.getSelection();if(sel&&sel.rangeCount&&editor.contains(sel.anchorNode))savedRange=sel.getRangeAt(0).cloneRange();}
function restoreSelection(){if(!savedRange)return false;editor.focus();const sel=window.getSelection();sel.removeAllRanges();sel.addRange(savedRange);return true;}
function updateHistoryButtons(){document.getElementById('undo-edit').disabled=historyIndex<=0;document.getElementById('redo-edit').disabled=historyIndex>=historyStack.length-1;}
function pushHistory(){if(applyingHistory)return;const html=editor.innerHTML;if(historyStack[historyIndex]===html)return;historyStack=historyStack.slice(0,historyIndex+1);historyStack.push(html);if(historyStack.length>100)historyStack.shift();historyIndex=historyStack.length-1;updateHistoryButtons();}
function applyHistory(index){if(index<0||index>=historyStack.length)return;historyIndex=index;applyingHistory=true;editor.innerHTML=historyStack[index];applyingHistory=false;selectedImage=null;savedRange=null;setDirty();updateCount();updateHistoryButtons();}
function updateCount(){const t=editor.innerText.trim();document.getElementById('word-count').textContent=(t?t.split(/\\s+/).length:0)+' words';}
function setDirty(){dirty=true;const s=document.getElementById('autosave-status');s.textContent='Unsaved changes · auto-saving…';s.className='autosave-status saving';}
function runEdit(fn){if(savedRange)restoreSelection();else editor.focus();fn();pushHistory();saveSelection();setDirty();updateCount();}
document.querySelectorAll('.editor-toolbar [data-cmd]').forEach(b=>b.addEventListener('mousedown',saveSelection));
document.querySelectorAll('.editor-toolbar [data-cmd]').forEach(b=>b.addEventListener('click',()=>runEdit(()=>document.execCommand(b.dataset.cmd,false,b.dataset.value||null))));
document.querySelectorAll('.editor-toolbar [data-block]').forEach(b=>b.addEventListener('mousedown',saveSelection));
document.querySelectorAll('.editor-toolbar [data-block]').forEach(b=>b.addEventListener('click',()=>runEdit(()=>document.execCommand('formatBlock',false,b.dataset.block))));
document.getElementById('undo-edit').addEventListener('click',()=>applyHistory(historyIndex-1));
document.getElementById('redo-edit').addEventListener('click',()=>applyHistory(historyIndex+1));
document.querySelectorAll('[data-align]').forEach(b=>b.addEventListener('mousedown',saveSelection));
document.querySelectorAll('[data-align]').forEach(b=>b.addEventListener('click',()=>runEdit(()=>document.execCommand('justify'+b.dataset.align.charAt(0).toUpperCase()+b.dataset.align.slice(1)))));
function styleSelection(style){if(!restoreSelection()){alert('Select some text first.');return;}const sel=window.getSelection();if(!sel||!sel.rangeCount||sel.isCollapsed){alert('Select some text first.');return;}const range=sel.getRangeAt(0),span=document.createElement('span');Object.assign(span.style,style);try{range.surroundContents(span);}catch(e){const frag=range.extractContents();span.appendChild(frag);range.insertNode(span);}sel.removeAllRanges();const next=document.createRange();next.selectNodeContents(span);sel.addRange(next);saveSelection();pushHistory();setDirty();}
document.getElementById('font-size').addEventListener('mousedown',saveSelection);
document.getElementById('font-size').addEventListener('change',e=>{if(e.target.value)styleSelection({fontSize:e.target.value+'px'});e.target.value='';});
['text-colour','highlight-colour'].forEach(id=>document.getElementById(id).addEventListener('mousedown',saveSelection));
document.getElementById('text-colour').addEventListener('change',e=>styleSelection({color:e.target.value}));
document.getElementById('highlight-colour').addEventListener('change',e=>styleSelection({backgroundColor:e.target.value}));
const source=document.getElementById('html-source'),toggleHTML=document.getElementById('toggle-html');let htmlMode=false;
toggleHTML.addEventListener('click',()=>{if(!htmlMode){source.value=editor.innerHTML;editor.hidden=true;source.hidden=false;toggleHTML.textContent='Visual Editor';htmlMode=true;source.focus();}else{editor.innerHTML=source.value;source.hidden=true;editor.hidden=false;toggleHTML.textContent='HTML Code';htmlMode=false;pushHistory();setDirty();updateCount();}});
source.addEventListener('input',setDirty);
function imageAction(action){if(!selectedImage){alert('Select an image inside the article first.');return;}const img=selectedImage;img.style.float='';img.style.display='';img.style.margin='';img.style.width='';img.style.maxWidth='100%';if(action==='left'){img.style.float='left';img.style.width='42%';img.style.margin='6px 22px 14px 0';}if(action==='right'){img.style.float='right';img.style.width='42%';img.style.margin='6px 0 14px 22px';}if(action==='centre'){img.style.display='block';img.style.width='65%';img.style.margin='18px auto';}if(action==='full'){img.style.display='block';img.style.width='100%';img.style.margin='18px 0';}pushHistory();setDirty();}
[['image-left','left'],['image-right','right'],['image-centre','centre'],['image-full','full']].forEach(([id,act])=>document.getElementById(id).addEventListener('click',()=>imageAction(act)));
document.getElementById('crop-image').addEventListener('click',async()=>{if(!selectedImage){alert('Select an image inside the article first.');return;}const ratio=prompt('Choose crop ratio: 1:1, 4:3, 16:9 or original','16:9');if(!ratio)return;const img=selectedImage;try{if(!img.complete)await new Promise((resolve,reject)=>{img.onload=resolve;img.onerror=reject;});const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d');let rw=img.naturalWidth,rh=img.naturalHeight;if(ratio!=='original'){const parts=ratio.split(':').map(Number);if(parts.length!==2||!parts[0]||!parts[1])throw new Error('Invalid crop ratio');const target=parts[0]/parts[1],current=rw/rh;if(current>target)rw=rh*target;else rh=rw/target;}canvas.width=Math.round(rw);canvas.height=Math.round(rh);ctx.drawImage(img,Math.round((img.naturalWidth-rw)/2),Math.round((img.naturalHeight-rh)/2),canvas.width,canvas.height,0,0,canvas.width,canvas.height);const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',.9));if(!blob)throw new Error('Could not crop this image');const file=new File([blob],'cropped-image.jpg',{type:'image/jpeg'});const fd=new FormData();fd.append('csrf',csrf);fd.append('image',file);const res=await fetch('blog-upload.php',{method:'POST',body:fd,credentials:'same-origin'});const saved=await res.json();if(!res.ok||!saved.url)throw new Error(saved.error||'Upload failed');img.src=saved.url;pushHistory();setDirty(); }catch(err){alert('Crop failed: '+err.message);}});

document.getElementById('insert-link').addEventListener('click',()=>{const url=prompt('Enter the link URL (https://...)');if(url&&/^https?:\/\//i.test(url)){editor.focus();document.execCommand('createLink',false,url);setDirty();}});
async function upload(file,asFeatured){if(!file)return;const fd=new FormData();fd.append('csrf',csrf);fd.append('image',file);const r=await fetch('blog-upload.php',{method:'POST',body:fd,credentials:'same-origin'});const data=await r.json().catch(()=>({error:'Upload failed.'}));if(!r.ok||!data.url)throw new Error(data.error||'Image upload failed.');
if(asFeatured){document.getElementById('featured-image').value=data.url;showPreview(data.url);setDirty();}
else{const alt=prompt('Enter descriptive ALT text for this image:','');editor.focus();document.execCommand('insertHTML',false,'<figure><img src="'+data.url+'" alt="'+(alt||'').replace(/&/g,'&amp;').replace(/"/g,'&quot;')+'"><figcaption></figcaption></figure><p></p>');setDirty();updateCount();}}
function showPreview(url){const box=document.getElementById('featured-preview');box.hidden=false;box.innerHTML='';const img=document.createElement('img');img.src=url;img.alt='Featured image preview';box.appendChild(img);}
document.getElementById('featured-upload').addEventListener('change',async e=>{try{await upload(e.target.files[0],true);}catch(err){alert(err.message);}e.target.value='';});
document.getElementById('insert-image').addEventListener('click',()=>{const p=document.createElement('input');p.type='file';p.accept='image/jpeg,image/png,image/webp,image/gif';p.onchange=async()=>{try{await upload(p.files[0],false);}catch(err){alert(err.message);}};p.click();});
document.getElementById('featured-image').addEventListener('input',e=>{if(e.target.value)showPreview(e.target.value);else document.getElementById('featured-preview').hidden=true;setDirty();});
document.getElementById('featured-image-alt').addEventListener('input',setDirty);
editor.addEventListener('click',e=>{if(e.target&&e.target.tagName==='IMG'){selectedImage=e.target;selectedImage.style.outline='2px solid #ff788d';}});
document.getElementById('edit-image-alt').addEventListener('click',()=>{if(!selectedImage){alert('Click an image inside the article first.');return;}const alt=prompt('Image ALT text:',selectedImage.getAttribute('alt')||'');if(alt!==null){selectedImage.setAttribute('alt',alt);pushHistory();setDirty();}});
['post-title','post-slug','post-tags','post-excerpt','seo-title','meta-description','canonical-url'].forEach(id=>document.getElementById(id).addEventListener('input',setDirty));
document.getElementById('post-title').addEventListener('input',e=>{const slug=document.getElementById('post-slug');if(!slug.dataset.touched){slug.value=e.target.value.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');document.getElementById('slug-preview').textContent=slug.value||'your-article';}});
document.getElementById('post-slug').addEventListener('input',e=>{e.target.dataset.touched='1';document.getElementById('slug-preview').textContent=e.target.value||'your-article';});
editor.addEventListener('input',()=>{setDirty();updateCount();clearTimeout(historyTimer);historyTimer=setTimeout(pushHistory,250);});document.querySelectorAll('input[name="categories[]"]').forEach(x=>x.addEventListener('change',setDirty));
async function autoSave(){if(!dirty||saving)return;const title=document.getElementById('post-title').value.trim();const slug=document.getElementById('post-slug').value.trim()||(title.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')||'draft-'+keyField.value.slice(0,12));const selected=[...document.querySelectorAll('input[name="categories[]"]:checked')].map(x=>x.value);const tags=document.getElementById('post-tags').value.split(',').map(x=>x.trim()).filter(Boolean);const payload={csrf,draft_key:keyField.value,original_slug:document.querySelector('[name=original_slug]').value,title:title||'Untitled draft',slug,excerpt:document.getElementById('post-excerpt').value,body:htmlMode?source.value:editor.innerHTML,categories:selected,tags,featured_image:document.getElementById('featured-image').value,featured_image_alt:document.getElementById('featured-image-alt').value,seo_title:document.getElementById('seo-title').value,meta_description:document.getElementById('meta-description').value,canonical:document.getElementById('canonical-url').value};
const snapshot=JSON.stringify(payload);if(snapshot===lastSaved){dirty=false;return;}saving=true;const status=document.getElementById('autosave-status');status.textContent='Saving draft…';status.className='autosave-status saving';
try{const r=await fetch('blog-autosave.php',{method:'POST',headers:{'Content-Type':'application/json'},body:snapshot,credentials:'same-origin'});const data=await r.json();if(!r.ok||!data.ok)throw new Error(data.error||'Auto-save failed');lastSaved=snapshot;dirty=false;status.textContent='Draft saved automatically';status.className='autosave-status saved';}catch(e){status.textContent='Auto-save failed · keep this page open and try again';status.className='autosave-status saving';}finally{saving=false;}}
setInterval(autoSave,5000);
form.addEventListener('submit',e=>{if(htmlMode){editor.innerHTML=source.value;source.hidden=true;editor.hidden=false;htmlMode=false;}body.value=editor.innerHTML.trim();if(!editor.innerText.trim()){e.preventDefault();alert('Please write your article content first.');}});
document.getElementById('add-category').addEventListener('click',async()=>{const name=prompt('Enter the new category name:');if(!name||!name.trim())return;try{const r=await fetch('blog-category.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({csrf,name:name.trim()}),credentials:'same-origin'});const d=await r.json();if(!r.ok||!d.ok)throw new Error(d.error||'Could not add category');const label=document.createElement('label');label.className='category-choice';const cb=document.createElement('input');cb.type='checkbox';cb.name='categories[]';cb.value=d.name;cb.checked=true;cb.addEventListener('change',setDirty);label.append(cb,document.createTextNode(d.name));document.getElementById('category-picker').appendChild(label);setDirty();}catch(e){alert(e.message);}});
document.querySelectorAll('[data-filter]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();document.querySelectorAll('[data-filter]').forEach(x=>x.classList.remove('active'));a.classList.add('active');document.querySelectorAll('.post-admin-item').forEach(item=>{item.hidden=a.dataset.filter!=='all'&&item.dataset.state!==a.dataset.filter;});}));
updateCount();updateHistoryButtons();
})();
</script></body></html>