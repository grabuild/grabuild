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
            if (write_json('posts.json', $posts)) $notice = 'Post deleted.';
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
            } elseif (strlen($title) > 180 || strlen($description) > 320 || strlen($excerpt) > 500) {
                $error = 'One of the text fields is too long.';
            } elseif ($canonical !== '' && !filter_var($canonical, FILTER_VALIDATE_URL)) {
                $error = 'Canonical URL must be a valid URL.';
            } elseif ($image !== '' && !filter_var($image, FILTER_VALIDATE_URL)) {
                $error = 'Featured image must be a valid URL for now.';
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
                        'slug' => $slug,
                        'title' => $title,
                        'excerpt' => $excerpt,
                        'category' => $category !== '' ? $category : 'SEO',
                        'body' => $body,
                        'seo_title' => $seoTitle,
                        'meta_description' => $description,
                        'canonical' => $canonical,
                        'featured_image' => $image,
                        'published' => $published,
                        'date' => $existing['date'] ?? gmdate('Y-m-d'),
                        'updated_at' => gmdate('c')
                    ];
                    if ($existing) {
                        $posts = array_values(array_filter($posts, fn($p) => ($p['slug'] ?? '') !== $originalSlug));
                    }
                    array_unshift($posts, $record);
                    if (write_json('posts.json', $posts)) {
                        header('Location: blog.php?saved=1');
                        exit;
                    }
                    $error = 'Could not save the post. Check private storage permissions.';
                }
            }
        }
    }
}
if (isset($_GET['edit'])) {
    $requested = clean_slug((string)$_GET['edit']);
    foreach ($posts as $p) if (($p['slug'] ?? '') === $requested) $editing = $p;
}
if (isset($_GET['saved'])) $notice = 'Post saved successfully.';
$publishedCount = count(array_filter($posts, fn($p) => !empty($p['published'])));
?>
<!doctype html><html lang="en-GB"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Blog Management | Grabuild</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="app-shell"><aside class="sidebar"><a class="brand" href="../">GRABUILD<span>.</span></a><p class="eyebrow">ADMIN PANEL</p><nav><a href="dashboard.php">Overview</a><a class="active" href="blog.php">Blog Management</a><a href="dashboard.php#users">Users & Clients</a><a href="dashboard.php#audits">Website Audits</a><a href="dashboard.php#messages">Messages & Files</a><a href="dashboard.php#settings">Settings</a></nav><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><button class="logout" type="submit">Log out</button></form></aside>
<main class="main-content"><header class="topbar"><div><p class="eyebrow">CONTENT</p><h1>Blog Management</h1></div><a class="text-link" href="/blog/" target="_blank" rel="noopener">View public blog ↗</a></header>
<?php if ($notice): ?><div class="notice"><?= h($notice) ?></div><?php endif; ?><?php if ($error): ?><div class="notice error"><?= h($error) ?></div><?php endif; ?>
<div class="blog-admin-layout"><section class="editor-panel"><p class="eyebrow"><?= $editing ? 'EDIT ARTICLE' : 'NEW ARTICLE' ?></p><h2><?= $editing ? 'Update post' : 'Create a post' ?></h2>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="original_slug" value="<?= h((string)($editing['slug'] ?? '')) ?>">
<label>Post title</label><input name="title" maxlength="180" required value="<?= h((string)($editing['title'] ?? '')) ?>">
<label>URL slug</label><input name="slug" required pattern="[a-zA-Z0-9-]+" value="<?= h((string)($editing['slug'] ?? '')) ?>" placeholder="example-seo-guide"><p class="hint">Public URL: grabuild.com/blog/post.html?slug=your-slug</p>
<label>Short excerpt</label><textarea name="excerpt" rows="3"><?= h((string)($editing['excerpt'] ?? '')) ?></textarea>
<label>Category</label><input name="category" value="<?= h((string)($editing['category'] ?? 'SEO')) ?>">
<label>Featured image URL</label><input type="url" name="featured_image" value="<?= h((string)($editing['featured_image'] ?? '')) ?>" placeholder="https://...">
<label>Article content (Markdown supported)</label><textarea name="body" rows="14" required placeholder="# Main heading&#10;&#10;Write your article here..."><?= h((string)($editing['body'] ?? '')) ?></textarea>
<details class="seo-details" open><summary>SEO settings</summary><label>SEO title</label><input name="seo_title" maxlength="180" value="<?= h((string)($editing['seo_title'] ?? '')) ?>"><label>Meta description</label><textarea name="meta_description" rows="3" maxlength="320"><?= h((string)($editing['meta_description'] ?? '')) ?></textarea><label>Canonical URL (optional)</label><input type="url" name="canonical" value="<?= h((string)($editing['canonical'] ?? '')) ?>"></details>
<label class="check-row"><input type="checkbox" name="published" value="1" <?= !empty($editing['published']) ? 'checked' : '' ?>> Publish this post</label>
<button type="submit"><?= $editing ? 'Save changes' : 'Save post' ?></button><?php if ($editing): ?><a class="cancel-link" href="blog.php">Cancel editing</a><?php endif; ?></form></section>
<section class="posts-panel"><div class="posts-heading"><div><p class="eyebrow">YOUR CONTENT</p><h2>All posts</h2></div><span class="admin-pill"><?= $publishedCount ?> published</span></div>
<?php if (!$posts): ?><p class="muted">No posts created in the new CMS yet.</p><?php else: ?><div class="post-admin-list"><?php foreach ($posts as $p): ?><article class="post-admin-item"><div><strong><?= h((string)($p['title'] ?? 'Untitled')) ?></strong><p><?= h((string)($p['slug'] ?? '')) ?> · <span><?= !empty($p['published']) ? 'Published' : 'Draft' ?></span></p></div><div class="post-actions"><a href="blog.php?edit=<?= rawurlencode((string)$p['slug']) ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this post?')"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="slug" value="<?= h((string)$p['slug']) ?>"><button type="submit">Delete</button></form></div></article><?php endforeach; ?></div><?php endif; ?>
<p class="hint">Existing articles stored in the current GitHub content folder are preserved. New CMS posts are stored separately.</p></section></div>
<footer>Grabuild Admin · Blog module</footer></main></div></body></html>
