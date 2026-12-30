<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
header('Content-Type: application/xml; charset=UTF-8');
$base = rtrim($config['app_url'], '/');
$urls = ['/', '/treatments', '/team', '/fees', '/contact', '/book', '/privacy'];
foreach (Database::pdo()->query("SELECT slug, updated_at FROM treatments WHERE is_published=1") as $t) {
    $urls[] = '/treatments/' . $t['slug'];
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    echo '  <url><loc>' . e($base . $u) . '</loc><changefreq>weekly</changefreq></url>' . "\n";
}
echo '</urlset>' . "\n";
