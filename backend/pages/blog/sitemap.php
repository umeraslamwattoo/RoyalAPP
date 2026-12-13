<?php
require dirname(__DIR__, 2) . '/bootstrap.php';

$cats  = db()->query('SELECT category, MAX(updated_at) FROM posts WHERE ' . LIVE . ' GROUP BY category')->fetchAll(PDO::FETCH_KEY_PAIR);
$posts = db()->query('SELECT slug, title, image, updated_at FROM posts WHERE ' . LIVE . ' ORDER BY published_at DESC')->fetchAll();

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <url><loc><?= abs_url('blog/') ?></loc><?php if ($posts): ?><lastmod><?= iso_date(max(array_column($posts, 'updated_at'))) ?></lastmod><?php endif ?></url>
<?php foreach ($cats as $cat => $mod): ?>
  <url><loc><?= e(abs_url(category_path($cat))) ?></loc><lastmod><?= iso_date($mod) ?></lastmod></url>
<?php endforeach ?>
<?php foreach ($posts as $p): ?>
  <url>
    <loc><?= e(abs_url(post_path($p['slug']))) ?></loc>
    <lastmod><?= iso_date($p['updated_at']) ?></lastmod>
<?php if ($p['image']): ?>
    <image:image><image:loc><?= e(abs_url($p['image'])) ?></image:loc></image:image>
<?php endif ?>
  </url>
<?php endforeach ?>
</urlset>
