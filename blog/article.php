<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/control/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
$slug = (string)($_GET['slug'] ?? '');
if (!preg_match('/^[a-z0-9-]{1,120}$/i', $slug)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid article']);
    exit;
}
$posts = read_json('posts.json', []);
foreach ($posts as $p) {
    if (($p['slug'] ?? '') === $slug && !empty($p['published'])) {
        echo json_encode([
            'slug' => $slug,
            'title' => (string)($p['title'] ?? ''),
            'date' => (string)($p['date'] ?? ''),
            'category' => (string)($p['category'] ?? 'SEO'),
            'categories' => (array)($p['categories'] ?? []),
            'tags' => (array)($p['tags'] ?? []),
            'excerpt' => (string)($p['excerpt'] ?? ''),
            'featured_image' => (string)($p['featured_image'] ?? ''),
            'featured_image_alt' => (string)($p['featured_image_alt'] ?? ''),
            'seo_title' => (string)($p['seo_title'] ?? ''),
            'meta_description' => (string)($p['meta_description'] ?? ''),
            'canonical' => (string)($p['canonical'] ?? ''),
            'body' => (string)($p['body'] ?? '')
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
http_response_code(404);
echo json_encode(['error' => 'Article not found']);
