<?php
/**
 * Page head + site header.
 * $meta: title, description, path, [robots], [type], [image, image_w, image_h], [head], [schema], [nav]
 */
$canonical = abs_url($meta['path']);
$ogImage   = $meta['image'] ?? abs_url('images/og-image.jpg');
$nav       = $meta['nav'] ?? '';
$graph     = array_merge([
    [
        '@type' => 'Organization',
        '@id'   => abs_url('#organization'),
        'name'  => 'Royal X Casino Guide',
        'url'   => abs_url(),
        'logo'  => ['@type' => 'ImageObject', 'url' => abs_url('images/logo.webp'), 'width' => 360, 'height' => 240],
    ],
    [
        '@type'     => 'WebSite',
        '@id'       => abs_url('#website'),
        'url'       => abs_url(),
        'name'      => SITE_NAME,
        'inLanguage' => 'en',
        'publisher' => ['@id' => abs_url('#organization')],
    ],
], $meta['schema'] ?? []);
$links = [
    ''          => 'Home',
    'register/' => 'Register',
    'login/'    => 'Login',
    'deposit/'  => 'Deposit',
    'withdraw/' => 'Withdraw',
    'blog/'     => 'Blog',
];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($meta['title']) ?></title>
<meta name="description" content="<?= e($meta['description']) ?>">
<meta name="robots" content="<?= e($meta['robots'] ?? 'index, follow, max-image-preview:large') ?>">
<link rel="canonical" href="<?= e($canonical) ?>">

<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= SITE_NAME ?>">
<meta property="og:locale" content="en_US">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<meta property="og:description" content="<?= e($meta['description']) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="<?= (int) ($meta['image_w'] ?? 1200) ?>">
<meta property="og:image:height" content="<?= (int) ($meta['image_h'] ?? 630) ?>">
<?= $meta['head'] ?? '' ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($meta['title']) ?>">
<meta name="twitter:description" content="<?= e($meta['description']) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<meta name="theme-color" content="#0D1726">
<link rel="icon" href="<?= url('images/favicon.png') ?>" type="image/png">
<link rel="apple-touch-icon" href="<?= url('images/apple-touch-icon.png') ?>">
<link rel="alternate" type="application/rss+xml" title="<?= SITE_NAME ?> Blog" href="<?= url('blog/feed.xml') ?>">

<link rel="preload" href="<?= url('fonts/inter-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('fonts/space-grotesk-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>

<link rel="stylesheet" href="<?= url('css/style.css?v=' . ASSET_VER) ?>">
<link rel="stylesheet" href="<?= url('css/blog.css?v=' . ASSET_VER) ?>">
<script>document.documentElement.classList.add('js')</script>
<script src="<?= url('js/main.js?v=' . ASSET_VER) ?>" defer></script>
<script type="speculationrules">{"prerender":[{"where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/admin/*","/*/admin/*","/*.xml"]}}]},"eagerness":"moderate"}]}</script>

<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-menu" viewBox="0 0 24 24"><path d="M3 6h18v2H3zm0 5h18v2H3zm0 5h18v2H3z"/></symbol>
  <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 16 6.5 10.5l1.4-1.4 3.1 3.1V3h2v9.2l3.1-3.1 1.4 1.4zM5 19h14v2H5z"/></symbol>
</svg>

<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= url() ?>" rel="home">
      <img class="brand-logo" src="<?= url('images/logo-240.webp') ?>" srcset="<?= url('images/logo-240.webp') ?> 240w, <?= url('images/logo.webp') ?> 360w" sizes="(min-width: 768px) 99px, 78px" width="360" height="240" alt="Royal X Casino">
    </a>
    <div class="header-right">
      <nav class="main-nav" aria-label="Primary">
        <ul>
<?php foreach ($links as $href => $label): ?>
          <li><a href="<?= url($href) ?>"<?= $nav === $href ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
<?php endforeach ?>
        </ul>
      </nav>
      <div class="lang notranslate" translate="no">
        <img class="lang-flag" src="<?= url('images/flag-gb.svg') ?>" width="22" height="15" alt="Language: English">
        <span class="lang-code" aria-hidden="true">ENG</span>
      </div>
      <a class="header-btn" href="<?= url('download/') ?>">Download</a>
      <button class="menu-toggle" id="menu-open" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-drawer">
        <svg><use href="#i-menu"/></svg>
      </button>
    </div>
  </div>
</header>

<div class="drawer" id="mobile-drawer" aria-hidden="true">
  <div class="drawer-panel">
    <button class="drawer-close" aria-label="Close menu">&times;</button>
    <ul>
<?php foreach ($links + ['download/' => 'Download', 'about/' => 'About', 'contact-us/' => 'Contact Us'] as $href => $label): ?>
      <li><a href="<?= url($href) ?>"<?= $nav === $href ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
<?php endforeach ?>
    </ul>
  </div>
</div>
