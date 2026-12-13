<?php /** @var array $p  @var bool $lazy  @var string $h */ ?>
<article class="post-card">
<?php if ($p['image']): ?>
  <img class="post-card-img" src="<?= url($p['image']) ?>"<?= srcset($p['image'], '(max-width: 639px) 100vw, (max-width: 1024px) 50vw, 400px') ?> width="<?= (int) $p['image_w'] ?>" height="<?= (int) $p['image_h'] ?>" alt="<?= e($p['image_alt']) ?>"<?= $lazy ? ' loading="lazy"' : ' fetchpriority="high"' ?> decoding="async">
<?php endif ?>
  <div class="post-card-body">
    <p class="post-meta"><a class="post-cat" href="<?= url(category_path($p['category'])) ?>"><?= e($p['category']) ?></a><time datetime="<?= iso_date($p['published_at']) ?>"><?= nice_date($p['published_at']) ?></time> · <?= (int) $p['read_minutes'] ?> min read</p>
    <<?= $h ?> class="post-card-title"><a href="<?= url(post_path($p['slug'])) ?>"><?= e($p['title']) ?></a></<?= $h ?>>
    <p class="post-card-excerpt"><?= e($p['excerpt']) ?></p>
    <span class="post-card-more" aria-hidden="true">Read article &rarr;</span>
  </div>
</article>
