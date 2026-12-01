<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/control/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
$posts = read_json('posts.json', []);
$result = [];
foreach ($posts as $p) {
    if (empty($p['published'])) continue;
    $result[] = [
        'slug' => (string)($p['slug'] ?? ''),
        'title' => (string)($p['title'] ?? ''),
        'date' => (string)($p['date'] ?? ''),
        'category' => (string)($p['category'] ?? 'SEO'),
        'categories' => (array)($p['categories'] ?? []),
        'tags' => (array)($p['tags'] ?? []),
        'excerpt' => (string)($p['excerpt'] ?? ''),
        'image' => (string)($p['featured_image'] ?? ''),
        'imageAlt' => (string)($p['featured_image_alt'] ?? ''),
        'seoTitle' => (string)($p['seo_title'] ?? ''),
        'description' => (string)($p['meta_description'] ?? '')
    ];
}
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
