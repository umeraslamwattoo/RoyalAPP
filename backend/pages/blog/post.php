<?php
require dirname(__DIR__, 2) . '/bootstrap.php';

// Admins can preview drafts and scheduled posts with ?preview
$preview = false;
if (isset($_GET['preview'])) {
    require APP . '/admin.php';
    $preview = isset($_COOKIE[ADMIN_SESSION]) && is_admin();
}

$st = db()->prepare('SELECT * FROM posts WHERE slug = ?' . ($preview ? '' : ' AND ' . LIVE));
$st->execute([(string) ($_GET['slug'] ?? '')]);
$post = $st->fetch() ?: not_found();

$path = post_path($post['slug']);
$url  = abs_url($path);
$desc = $post['meta_description'] ?: $post['excerpt'];
$img  = $post['image'] ? abs_url($post['image']) : abs_url('images/og-image.jpg');
$faq  = $post['faq'] ? json_decode($post['faq'], true) : [];
$updated = substr($post['updated_at'], 0, 10) > substr($post['published_at'], 0, 10);

preg_match_all('~<h2[^>]*\sid="([^"]+)"[^>]*>(.*?)</h2>~is', $post['content'], $toc, PREG_SET_ORDER);

// Approved comments, replies grouped under their parent
$st = db()->prepare("SELECT id, parent_id, name, body, is_admin, created_at FROM comments WHERE post_id = ? AND status = 'approved' ORDER BY created_at");
$st->execute([$post['id']]);
$comments = $replies = [];
foreach ($st->fetchAll() as $c) {
    if ($c['parent_id']) {
        $replies[$c['parent_id']][] = $c;
    } else {
        $comments[] = $c;
    }
}
$commentCount = count($comments) + array_sum(array_map('count', $replies));

// Root-relative links in the content ("/deposit/") also work when the site runs in a sub-folder (XAMPP)
$content = BASE === '/' ? $post['content'] : preg_replace('~\b(src|href)="/(?!/)~', '$1="' . BASE, $post['content']);

$related = db()->prepare(
    'SELECT slug, title, excerpt, category, image, image_alt, image_w, image_h, read_minutes, published_at
     FROM posts WHERE ' . LIVE . ' AND id <> ?
     ORDER BY category = ? DESC, published_at DESC LIMIT 3'
);
$related->execute([$post['id'], $post['category']]);
$related = $related->fetchAll();

$schema = [
    [
        '@type'            => 'BlogPosting',
        '@id'              => $url . '#article',
        'headline'         => $post['title'],
        'description'      => $desc,
        'url'              => $url,
        'mainEntityOfPage' => $url,
        'image'            => ['@type' => 'ImageObject', 'url' => $img, 'width' => (int) $post['image_w'] ?: 1200, 'height' => (int) $post['image_h'] ?: 630],
        'datePublished'    => iso_date($post['published_at']),
        'dateModified'     => iso_date($post['updated_at']),
        'author'           => ['@type' => 'Organization', 'name' => BLOG_AUTHOR, 'url' => abs_url('about/')],
        'publisher'        => ['@id' => abs_url('#organization')],
        'isPartOf'         => ['@id' => abs_url('blog/#blog')],
        'articleSection'   => $post['category'],
        'wordCount'        => str_word_count(strip_tags($post['content'])),
        'commentCount'     => $commentCount,
        'inLanguage'       => 'en',
    ],
    [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => abs_url()],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => abs_url('blog/')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $post['title'], 'item' => $url],
        ],
    ],
];
if ($faq) {
    $schema[] = [
        '@type'      => 'FAQPage',
        '@id'        => $url . '#faq',
        'mainEntity' => array_map(static fn(array $f): array => [
            '@type'          => 'Question',
            'name'           => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faq),
    ];
}

$meta = [
    'title'       => $post['meta_title'] ?: $post['title'] . ' | ' . SITE_NAME,
    'description' => $desc,
    'path'        => $path,
    'type'        => 'article',
    'robots'      => $preview ? 'noindex, nofollow' : null,
    'image'       => $img,
    'image_w'     => $post['image_w'] ?: 1200,
    'image_h'     => $post['image_h'] ?: 630,
    'head'        => '<meta property="article:published_time" content="' . iso_date($post['published_at']) . "\">\n"
                   . '<meta property="article:modified_time" content="' . iso_date($post['updated_at']) . "\">\n"
                   . '<meta property="article:section" content="' . e($post['category']) . "\">\n",
    'schema'      => $schema,
];
$meta = array_filter($meta, static fn($v) => $v !== null);

$share = rawurlencode($url);
$shareTitle = rawurlencode($post['title']);

require APP . '/views/header.php';
?>
<main id="main">
<?php if ($preview): ?>
  <p class="preview-bar">Preview – status: <?= e($post['status']) ?>, publish time: <?= e($post['published_at']) ?></p>
<?php endif ?>

  <article class="post">
    <header class="page-hero post-hero">
      <div class="narrow">
        <ol class="breadcrumb">
          <li><a href="<?= url() ?>">Home</a></li>
          <li><a href="<?= url('blog/') ?>">Blog</a></li>
          <li><span aria-current="page"><?= e($post['title']) ?></span></li>
        </ol>
        <a class="label-line" href="<?= url(category_path($post['category'])) ?>"><?= e($post['category']) ?></a>
        <h1><?= e($post['title']) ?></h1>
        <p class="post-byline">
          By <a href="<?= url('about/') ?>"><?= BLOG_AUTHOR ?></a>
          <span>Published <time datetime="<?= iso_date($post['published_at']) ?>"><?= nice_date($post['published_at']) ?></time></span>
<?php if ($updated): ?>
          <span>Updated <time datetime="<?= iso_date($post['updated_at']) ?>"><?= nice_date($post['updated_at']) ?></time></span>
<?php endif ?>
          <span><?= (int) $post['read_minutes'] ?> min read</span>
          <span><a href="#comments"><?= $commentCount ?: 'No' ?> comment<?= $commentCount === 1 ? '' : 's' ?></a></span>
        </p>
      </div>
    </header>

    <div class="narrow post-wrap">
<?php if ($post['image']): ?>
      <img class="post-cover" src="<?= url($post['image']) ?>"<?= srcset($post['image'], '(max-width: 860px) 100vw, 820px') ?> width="<?= (int) $post['image_w'] ?>" height="<?= (int) $post['image_h'] ?>" alt="<?= e($post['image_alt']) ?>" fetchpriority="high" decoding="async">
<?php endif ?>

<?php if (count($toc) >= 3): ?>
      <nav class="card card-white toc post-toc" aria-labelledby="toc-title">
        <h2 id="toc-title" class="toc-title">In This Article</h2>
        <ol>
<?php foreach ($toc as $h): ?>
          <li><a href="#<?= e($h[1]) ?>"><?= strip_tags($h[2]) ?></a></li>
<?php endforeach ?>
<?php if ($faq): ?>
          <li><a href="#faq">Frequently Asked Questions</a></li>
<?php endif ?>
        </ol>
      </nav>
<?php endif ?>

      <div class="post-body">
<?= $content ?>

      </div>

<?php if ($faq): ?>
      <section class="post-faq" id="faq">
        <h2>Frequently Asked Questions</h2>
        <div class="faq">
<?php foreach ($faq as $i => $f): ?>
          <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($f['q']) ?></summary><div class="ans"><p><?= e($f['a']) ?></p></div></details>
<?php endforeach ?>
        </div>
      </section>
<?php endif ?>

      <p class="note"><strong>18+ only:</strong> Casino-style games involve real financial risk. Play only where it is legal, set a budget, and never treat gambling as a way to earn money.</p>

      <div class="post-share">
        <span>Share:</span>
        <a href="https://wa.me/?text=<?= $shareTitle ?>%20<?= $share ?>" target="_blank" rel="noopener nofollow">WhatsApp</a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $share ?>" target="_blank" rel="noopener nofollow">Facebook</a>
        <a href="https://x.com/intent/post?url=<?= $share ?>&amp;text=<?= $shareTitle ?>" target="_blank" rel="noopener nofollow">X</a>
        <a href="https://t.me/share/url?url=<?= $share ?>&amp;text=<?= $shareTitle ?>" target="_blank" rel="noopener nofollow">Telegram</a>
      </div>

      <aside class="author-box">
        <img src="<?= url('images/apple-touch-icon.png') ?>" width="56" height="56" alt="" loading="lazy" decoding="async">
        <div>
          <p class="author-name"><?= BLOG_AUTHOR ?></p>
          <p>We write independent, step-by-step guides on Royal X Casino with safety checks at every stage. Spotted something outdated? <a href="<?= url('contact-us/') ?>">Tell us</a> and we will fix it.</p>
        </div>
      </aside>

<?php require APP . '/views/comments.php' ?>
    </div>
  </article>

<?php if ($related): ?>
  <section class="section bg-soft">
    <div class="container">
      <h2>Related Articles</h2>
      <div class="post-grid">
<?php foreach ($related as $p) post_card($p, true, 'h3'); ?>
      </div>
    </div>
  </section>
<?php endif ?>

  <section class="section">
    <div class="narrow cta-band">
      <h2>Get the Full Royal X Casino Guide</h2>
      <p>Download steps, registration, deposits and withdrawals explained in one place, with safety checks for each step.</p>
      <div class="btn-group">
        <a class="btn" href="<?= url('download/') ?>"><svg><use href="#i-download"/></svg>Download Guide</a>
        <a class="btn btn-outline" href="<?= url() ?>">Complete Guide</a>
      </div>
    </div>
  </section>

</main>
<?php require APP . '/views/footer.php';
