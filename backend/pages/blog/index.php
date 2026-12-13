<?php
/* Blog listing: all posts, one category (/blog/category/x/) or search results (/blog/?s=x) */
require dirname(__DIR__, 2) . '/bootstrap.php';

$page   = (int) ($_GET['page'] ?? 1);
$search = trim(mb_substr((string) ($_GET['s'] ?? ''), 0, 100));
$cats   = db()->query('SELECT category, COUNT(*) FROM posts WHERE ' . LIVE . ' GROUP BY category ORDER BY category')->fetchAll(PDO::FETCH_KEY_PAIR);

$where  = LIVE;
$params = [];
$base   = 'blog/';
$category = null;

if (isset($_GET['cat'])) {
    foreach ($cats as $name => $n) {
        if (slugify($name) === $_GET['cat']) {
            $category = $name;
        }
    }
    $category ?? not_found();
    $where   .= ' AND category = ?';
    $params[] = $category;
    $base     = category_path($category);
} elseif ($search !== '') {
    $where .= ' AND (title LIKE ? OR excerpt LIKE ? OR content LIKE ?)';
    $like   = '%' . addcslashes($search, '%_\\') . '%';
    $params = [$like, $like, $like];
}

if (isset($_GET['page']) && $page <= 1 && $search === '') {
    redirect(url($base), 301);
}

$st = db()->prepare("SELECT COUNT(*) FROM posts WHERE $where");
$st->execute($params);
$total = (int) $st->fetchColumn();
$pages = max(1, (int) ceil($total / POSTS_PER_PAGE));
$page  = max(1, $page);
if ($page > $pages) {
    not_found();
}

$st = db()->prepare(
    "SELECT slug, title, excerpt, category, image, image_alt, image_w, image_h, read_minutes, published_at
     FROM posts WHERE $where ORDER BY published_at DESC
     LIMIT " . POSTS_PER_PAGE . ' OFFSET ' . (($page - 1) * POSTS_PER_PAGE)
);
$st->execute($params);
$posts = $st->fetchAll();

$pageUrl = static fn(int $n): string => $search !== ''
    ? 'blog/?' . http_build_query(['s' => $search] + ($n > 1 ? ['page' => $n] : []))
    : ($n === 1 ? $base : $base . "page/$n/");

$suffix   = $page > 1 ? " – Page $page" : '';
$featured = $page === 1 && !$category && $search === '';

if ($category) {
    $h1    = $category . ' Articles';
    $title = "$category Articles – Royal X Casino Blog$suffix";
    $desc  = "All Royal X Casino $category articles: practical, step-by-step guides and safety tips for players in Pakistan.$suffix";
    $lead  = "Every Royal X Casino guide in the $category category, newest first.";
} elseif ($search !== '') {
    $h1    = 'Search results for “' . $search . '”';
    $title = 'Search: ' . $search . ' – Royal X Casino Blog';
    $desc  = 'Search results on the Royal X Casino blog.';
    $lead  = $total . ' article' . ($total === 1 ? '' : 's') . ' found.';
} else {
    $h1    = 'Royal X Casino Blog';
    $title = 'Royal X Casino Blog – Guides, Tips & Safety News' . $suffix;
    $desc  = 'Practical Royal X Casino guides for Pakistan: APK download, JazzCash & Easypaisa deposits, withdrawals, login fixes, scam warnings and responsible gaming.' . $suffix;
    $lead  = 'Step-by-step guides, payment tips, account fixes and safety advice for Royal X Casino players in Pakistan, written in plain language.';
}

$crumbs = [['Home', ''], ['Blog', 'blog/']];
if ($category) {
    $crumbs[] = [$category, $base];
}

$meta = [
    'title'       => $title,
    'description' => $desc,
    'path'        => $search !== '' ? 'blog/' : $pageUrl($page),
    'robots'      => $search !== '' ? 'noindex, follow' : null,
    'nav'         => 'blog/',
    'schema'      => [
        [
            '@type'      => $category ? 'CollectionPage' : 'Blog',
            '@id'        => abs_url($base) . '#blog',
            'url'        => abs_url($pageUrl($page)),
            'name'       => $h1,
            'inLanguage' => 'en',
            'isPartOf'   => ['@id' => abs_url('#website')],
            'publisher'  => ['@id' => abs_url('#organization')],
            ($category ? 'hasPart' : 'blogPost') => array_map(static fn(array $p): array => [
                '@type'         => 'BlogPosting',
                'headline'      => $p['title'],
                'url'           => abs_url(post_path($p['slug'])),
                'datePublished' => iso_date($p['published_at']),
            ], $posts),
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(static fn(array $c, int $i): array => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => abs_url($c[1]),
            ], $crumbs, array_keys($crumbs)),
        ],
    ],
];
$meta = array_filter($meta, static fn($v) => $v !== null);

require APP . '/views/header.php';
?>
<main id="main">

  <section class="page-hero blog-hero">
    <div class="container">
      <ol class="breadcrumb">
<?php foreach ($crumbs as $i => [$label, $href]): ?>
        <li><?php if ($i === count($crumbs) - 1 && $search === ''): ?><span aria-current="page"><?= e($label) ?></span><?php else: ?><a href="<?= url($href) ?>"><?= e($label) ?></a><?php endif ?></li>
<?php endforeach ?>
      </ol>
      <h1><?= e($h1) ?><?= $suffix ?></h1>
      <p class="lead"><?= e($lead) ?></p>

      <form class="blog-search" action="<?= url('blog/') ?>" role="search">
        <input type="search" name="s" value="<?= e($search) ?>" placeholder="Search articles…" aria-label="Search articles" required>
        <button class="btn" type="submit">Search</button>
      </form>

<?php if ($cats): ?>
      <nav class="cat-pills" aria-label="Categories">
        <a href="<?= url('blog/') ?>"<?= !$category && $search === '' ? ' aria-current="page"' : '' ?>>All</a>
<?php foreach ($cats as $name => $n): ?>
        <a href="<?= url(category_path($name)) ?>"<?= $category === $name ? ' aria-current="page"' : '' ?>><?= e($name) ?> <small><?= $n ?></small></a>
<?php endforeach ?>
      </nav>
<?php endif ?>
    </div>
  </section>

  <section class="section">
    <div class="container">
<?php if (!$posts): ?>
      <div class="narrow center">
        <p><?= $search !== '' ? 'No articles match your search. Try a different word, such as “deposit” or “login”.' : 'New articles are coming soon.' ?></p>
        <a class="btn btn-outline" href="<?= url('blog/') ?>">View All Articles</a>
      </div>
<?php else: ?>
      <div class="post-grid<?= $featured ? ' has-featured' : '' ?>">
<?php foreach ($posts as $i => $p) post_card($p, $i > 0); ?>
      </div>
<?php endif ?>

<?php if ($pages > 1): ?>
      <nav class="pagination" aria-label="Blog pages">
<?php if ($page > 1): ?>
        <a href="<?= e(url($pageUrl($page - 1))) ?>" rel="prev">&larr; Newer</a>
<?php endif ?>
<?php for ($n = 1; $n <= $pages; $n++): ?>
        <?php if ($n === $page): ?><span aria-current="page"><?= $n ?></span><?php else: ?><a href="<?= e(url($pageUrl($n))) ?>"><?= $n ?></a><?php endif ?>

<?php endfor ?>
<?php if ($page < $pages): ?>
        <a href="<?= e(url($pageUrl($page + 1))) ?>" rel="next">Older &rarr;</a>
<?php endif ?>
      </nav>
<?php endif ?>
    </div>
  </section>

</main>
<?php require APP . '/views/footer.php';
