<?php
require dirname(__DIR__, 2) . '/bootstrap.php';

$posts = db()->query('SELECT slug, title, excerpt, category, published_at FROM posts WHERE ' . LIVE . ' ORDER BY published_at DESC LIMIT 20')->fetchAll();

header('Content-Type: application/rss+xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title><?= SITE_NAME ?> Blog</title>
  <link><?= abs_url('blog/') ?></link>
  <atom:link href="<?= abs_url('blog/feed.xml') ?>" rel="self" type="application/rss+xml"/>
  <description>Guides, payment tips and safety advice for Royal X Casino players in Pakistan.</description>
  <language>en</language>
<?php if ($posts): ?>
  <lastBuildDate><?= date(DATE_RSS, strtotime($posts[0]['published_at'])) ?></lastBuildDate>
<?php endif ?>
<?php foreach ($posts as $p): ?>
  <item>
    <title><?= e($p['title']) ?></title>
    <link><?= e(abs_url(post_path($p['slug']))) ?></link>
    <guid isPermaLink="true"><?= e(abs_url(post_path($p['slug']))) ?></guid>
    <category><?= e($p['category']) ?></category>
    <pubDate><?= date(DATE_RSS, strtotime($p['published_at'])) ?></pubDate>
    <description><?= e($p['excerpt']) ?></description>
  </item>
<?php endforeach ?>
</channel>
</rss>
