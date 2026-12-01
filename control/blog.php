<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_admin();

$posts = read_json('posts.json', []);
$notice = '';
$error = '';
$editing = null;

function clean_slug(string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9-]+/', '-', $value) ?? '';
    return trim(preg_replace('/-+/', '-', $value) ?? '', '-');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please reload and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        $slug = clean_slug((string)($_POST['slug'] ?? ''));
        if ($action === 'delete') {
            $posts = array_values(array_filter($posts, fn($p) => ($p['slug'] ?? '') !== $slug));
            if (write_json('posts.json', $posts)) $notice = 'Article deleted.';
            else $error = 'Could not save changes. Check private storage permissions.';
        } elseif ($action === 'save') {
            $title = trim((string)($_POST['title'] ?? ''));
            $excerpt = trim((string)($_POST['excerpt'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            $category = trim((string)($_POST['category'] ?? 'SEO'));
            $seoTitle = trim((string)($_POST['seo_title'] ?? ''));
            $description = trim((string)($_POST['meta_description'] ?? ''));
            $canonical = trim((string)($_POST['canonical'] ?? ''));
            $image = trim((string)($_POST['featured_image'] ?? ''));
            $published = isset($_POST['published']);
            $originalSlug = clean_slug((string)($_POST['original_slug'] ?? ''));
            if ($title === '' || $slug === '' || $body === '') {
                $error = 'Title, URL slug and article content are required.';
            } elseif (strlen($title) > 180 || strlen($description) > 320 || strlen($excerpt) > 500 || strlen($body) > 150000) {
                $error = 'A text field is too long. Article content limit is 150 KB.';
            } elseif ($canonical !== '' && !filter_var($canonical, FILTER_VALIDATE_URL)) {
                $error = 'Canonical URL must be a valid URL.';
            } elseif ($image !== '' && !filter_var($image, FILTER_VALIDATE_URL)) {
                $error = 'Featured image must be a valid URL.';
            } else {
                foreach ($posts as $p) {
                    if (($p['slug'] ?? '') === $slug && $slug !== $originalSlug) {
                        $error = 'That URL slug is already in use.';
                        break;
                    }
                }
                if ($error === '') {
                    $existing = null;
                    foreach ($posts as $p) if (($p['slug'] ?? '') === $originalSlug) $existing = $p;
                    $record = [
                        'slug' => $slug, 'title' => $title, 'excerpt' => $excerpt,
                        'category' => $category !== '' ? $category : 'SEO',
                        'body' => $body, 'seo_title' => $seoTitle,
                        'meta_description' => $description, 'canonical' => $canonical,
                        'featured_image' => $image, 'published' => $published,
                        'date' => $existing['date'] ?? gmdate('Y-m-d'),
                        'updated_at' => gmdate('c')
                    ];
                    if ($existing) $posts = array_values(array_filter($posts, fn($p) => ($p['slug'] ?? '') !== $originalSlug));
                    array_unshift($posts, $record);
                    if (write_json('posts.json', $posts)) {
                        header('Location: blog.php?saved=1');
                        exit;
                    }
                    $error = 'Could not save the article. Check private storage permissions.';
                }
            }
        }
    }
}
if (isset($_GET['edit'])) {
    $requested = clean_slug((string)$_GET['edit']);
    foreach ($posts as $p) if (($p['slug'] ?? '') === $requested) $editing = $p;
}
if (isset($_GET['saved'])) $notice = 'Article saved successfully.';
$publishedCount = count(array_filter($posts, fn($p) => !empty($p['published'])));
$csrf = csrf_token();
?>
<!doctype html>
<html lang="en-GB">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Blog Management | Grabuild</title>
<link rel="stylesheet" href="assets/style.css?v=20261202">
</head>
<body>
<div class="app-shell">
<aside class="sidebar">
<a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">CONTROL PANEL</p>
<nav aria-label="Admin navigation">
<a href="dashboard.php">Overview</a><a class="active" href="blog.php">Blog Management</a>
<a href="users.php">Users & Clients</a><a href="audits.php">Website Audits</a><a href="messages.php">Messages & Files</a>
</nav>
<form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><button class="logout" type="submit">Log out</button></form>
</aside>
<main class="main-content">
<header class="topbar"><div><p class="eyebrow">CONTENT WORKSPACE</p><h1>Blog Management</h1><p class="muted topbar-subtitle">Write, format, optimise and publish your articles.</p></div><a class="text-link" href="/blog/" target="_blank" rel="noopener">View public blog ↗</a></header>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?>
<?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<div class="blog-stats">
<div class="blog-stat"><span>Total articles</span><strong><?= count($posts) ?></strong></div>
<div class="blog-stat"><span>Published</span><strong><?= $publishedCount ?></strong></div>
<div class="blog-stat"><span>Drafts</span><strong><?= count($posts)-$publishedCount ?></strong></div>
</div>
<div class="blog-admin-layout">
<section class="editor-panel">
<div class="editor-heading"><div><p class="eyebrow"><?= $editing ? 'EDIT ARTICLE' : 'ARTICLE EDITOR' ?></p><h2><?= $editing ? 'Edit your article' : 'Create a new article' ?></h2></div><span class="editor-badge">Rich text editor</span></div>
<form method="post" id="article-form">
<input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="save">
<input type="hidden" name="original_slug" value="<?= h((string)($editing['slug'] ?? '')) ?>">
<label for="post-title">Article title</label><input id="post-title" name="title" maxlength="180" required value="<?= h((string)($editing['title'] ?? '')) ?>" placeholder="Write a clear, useful title">
<div class="form-two-col">
<div><label for="post-slug">URL slug</label><input id="post-slug" name="slug" required pattern="[a-zA-Z0-9-]+" value="<?= h((string)($editing['slug'] ?? '')) ?>" placeholder="small-business-seo-guide"></div>
<div><label for="post-category">Category</label><input id="post-category" name="category" value="<?= h((string)($editing['category'] ?? 'SEO')) ?>" placeholder="SEO"></div>
</div>
<p class="hint">Public article URL: grabuild.com/blog/post.html?slug=<span id="slug-preview"><?= h((string)($editing['slug'] ?? 'your-article')) ?></span></p>
<label for="post-excerpt">Short introduction</label><textarea id="post-excerpt" name="excerpt" rows="3" maxlength="500" placeholder="A short summary shown on the blog listing."><?= h((string)($editing['excerpt'] ?? '')) ?></textarea>
<div class="image-manager">
<div><label for="featured-image">Featured image</label><p class="hint">Upload an image or paste an existing image URL.</p></div>
<div class="image-controls"><input id="featured-image" name="featured_image" type="url" value="<?= h((string)($editing['featured_image'] ?? '')) ?>" placeholder="https://grabuild.com/uploads/blog/image.webp"><label class="upload-button" for="featured-upload">Upload image</label><input id="featured-upload" type="file" accept="image/jpeg,image/png,image/webp,image/gif" hidden></div>
<div id="featured-preview" class="featured-preview" <?= empty($editing['featured_image']) ? 'hidden' : '' ?>><?php if (!empty($editing['featured_image'])): ?><img src="<?= h((string)$editing['featured_image']) ?>" alt="Featured image preview"><?php endif; ?></div>
</div>
<label>Article content</label>
<div class="rich-editor">
<div class="editor-toolbar" role="toolbar" aria-label="Article formatting">
<button type="button" data-cmd="bold" title="Bold"><strong>B</strong></button>
<button type="button" data-cmd="italic" title="Italic"><em>I</em></button>
<button type="button" data-block="H2" title="Heading 2">H2</button>
<button type="button" data-block="H3" title="Heading 3">H3</button>
<button type="button" data-block="P" title="Paragraph">¶</button>
<button type="button" data-cmd="insertUnorderedList" title="Bullet list">• List</button>
<button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
<button type="button" data-cmd="formatBlock" data-value="BLOCKQUOTE" title="Quote">Quote</button>
<button type="button" id="insert-link" title="Insert link">Link</button>
<button type="button" id="insert-image" title="Insert image">Image</button>
<button type="button" data-cmd="removeFormat" title="Clear formatting">Clear</button>
</div>
<div id="article-editor" class="article-editor" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="Start writing your article here..."><?php
$bodyValue = (string)($editing['body'] ?? '');
if ($bodyValue !== '' && preg_match('/^\s*</', $bodyValue)) echo $bodyValue;
else echo nl2br(h($bodyValue));
?></div>
<input type="hidden" name="body" id="article-body">
<div class="editor-bottom"><span>Format your text with the toolbar. Images can be inserted inside the article.</span><span id="word-count">0 words</span></div>
</div>
<details class="seo-details"><summary>Search engine settings</summary>
<label for="seo-title">SEO title</label><input id="seo-title" name="seo_title" maxlength="180" value="<?= h((string)($editing['seo_title'] ?? '')) ?>" placeholder="SEO title for Google">
<label for="meta-description">Meta description</label><textarea id="meta-description" name="meta_description" rows="3" maxlength="320" placeholder="Write a concise search result description."><?= h((string)($editing['meta_description'] ?? '')) ?></textarea>
<label for="canonical-url">Canonical URL (optional)</label><input id="canonical-url" name="canonical" type="url" value="<?= h((string)($editing['canonical'] ?? '')) ?>" placeholder="https://grabuild.com/blog/...">
</details>
<label class="check-row"><input type="checkbox" name="published" value="1" <?= !empty($editing['published']) ? 'checked' : '' ?>> Publish this article</label>
<div class="editor-actions"><button type="submit"><?= $editing ? 'Save changes' : 'Save article' ?></button><?php if ($editing): ?><a class="cancel-link" href="blog.php">Cancel editing</a><?php endif; ?></div>
</form>
</section>
<section class="posts-panel">
<div class="posts-heading"><div><p class="eyebrow">YOUR CONTENT</p><h2>All articles</h2></div><span class="admin-pill"><?= $publishedCount ?> published</span></div>
<?php if (!$posts): ?><div class="empty-state"><span class="empty-icon">✎</span><strong>No articles yet</strong><p>Create your first article using the editor.</p></div>
<?php else: ?><div class="post-admin-list"><?php foreach ($posts as $p): ?><article class="post-admin-item">
<div class="post-admin-main"><?php if (!empty($p['featured_image'])): ?><img class="post-thumb" src="<?= h((string)$p['featured_image']) ?>" alt=""><?php endif; ?><div><strong><?= h((string)($p['title'] ?? 'Untitled')) ?></strong><p><?= h((string)($p['slug'] ?? '')) ?></p><span class="post-state <?= !empty($p['published']) ? 'is-published' : 'is-draft' ?>"><?= !empty($p['published']) ? 'Published' : 'Draft' ?></span></div></div>
<div class="post-actions"><a href="blog.php?edit=<?= rawurlencode((string)$p['slug']) ?>">Edit</a><?php if (!empty($p['published'])): ?><a href="/blog/post.html?slug=<?= rawurlencode((string)$p['slug']) ?>" target="_blank" rel="noopener">View</a><?php endif; ?><form method="post" onsubmit="return confirm('Delete this article permanently?')"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="slug" value="<?= h((string)$p['slug']) ?>"><button type="submit">Delete</button></form></div>
</article><?php endforeach; ?></div><?php endif; ?>
<p class="hint">Your existing GitHub articles remain untouched. New CMS articles are saved separately and appear on the public blog when published.</p>
</section>
</div>
<footer>Grabuild Control Panel · Article publishing</footer>
</main>
</div>
<script>
(function(){
const editor=document.getElementById('article-editor'),form=document.getElementById('article-form'),body=document.getElementById('article-body');
const csrf=<?= json_encode($csrf) ?>;
function updateCount(){const t=editor.innerText.trim();document.getElementById('word-count').textContent=(t?t.split(/\s+/).length:0)+' words';}
document.querySelectorAll('.editor-toolbar [data-cmd]').forEach(b=>b.addEventListener('click',()=>{editor.focus();document.execCommand(b.dataset.cmd,false,b.dataset.value||null);updateCount();}));
document.querySelectorAll('.editor-toolbar [data-block]').forEach(b=>b.addEventListener('click',()=>{editor.focus();document.execCommand('formatBlock',false,b.dataset.block);updateCount();}));
document.getElementById('insert-link').addEventListener('click',()=>{const url=prompt('Enter the link URL (https://...)');if(url&&/^https?:\/\//i.test(url)){editor.focus();document.execCommand('createLink',false,url);}});
async function upload(file,asFeatured){
 if(!file)return;
 const fd=new FormData();fd.append('csrf',csrf);fd.append('image',file);
 const response=await fetch('blog-upload.php',{method:'POST',body:fd,credentials:'same-origin'});
 const result=await response.json().catch(()=>({error:'Upload failed. Please try again.'}));
 if(!response.ok||!result.url)throw new Error(result.error||'Image upload failed.');
 if(asFeatured){const input=document.getElementById('featured-image');input.value=result.url;showPreview(result.url);}
 else{editor.focus();document.execCommand('insertHTML',false,'<figure><img src="'+result.url+'" alt=""><figcaption>Image caption</figcaption></figure><p></p>');updateCount();}
}
function showPreview(url){const box=document.getElementById('featured-preview');box.hidden=false;box.innerHTML='';const img=document.createElement('img');img.src=url;img.alt='Featured image preview';box.appendChild(img);}
document.getElementById('featured-upload').addEventListener('change',async e=>{try{await upload(e.target.files[0],true);}catch(err){alert(err.message);}e.target.value='';});
document.getElementById('insert-image').addEventListener('click',()=>{const picker=document.createElement('input');picker.type='file';picker.accept='image/jpeg,image/png,image/webp,image/gif';picker.onchange=async()=>{try{await upload(picker.files[0],false);}catch(err){alert(err.message);}};picker.click();});
document.getElementById('featured-image').addEventListener('input',e=>{if(e.target.value)showPreview(e.target.value);else document.getElementById('featured-preview').hidden=true;});
document.getElementById('post-title').addEventListener('input',e=>{const slug=document.getElementById('post-slug');if(!slug.dataset.touched){slug.value=e.target.value.toLowerCase().trim().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');document.getElementById('slug-preview').textContent=slug.value||'your-article';}});
document.getElementById('post-slug').addEventListener('input',e=>{e.target.dataset.touched='1';document.getElementById('slug-preview').textContent=e.target.value||'your-article';});
editor.addEventListener('input',updateCount);
form.addEventListener('submit',e=>{body.value=editor.innerHTML.trim();if(!editor.innerText.trim()){e.preventDefault();alert('Please write your article content first.');}});
updateCount();
})();
</script>
</body></html>