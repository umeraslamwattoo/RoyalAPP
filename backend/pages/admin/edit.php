<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
require APP . '/admin.php';

require_admin();

$id = (int) ($_GET['id'] ?? 0);
$post = [
    'title' => '', 'slug' => '', 'category' => 'Guides', 'excerpt' => '', 'meta_title' => '',
    'meta_description' => '', 'content' => '', 'faq' => null, 'image' => '', 'image_alt' => '',
    'image_w' => 0, 'image_h' => 0, 'status' => 'draft', 'published_at' => date('Y-m-d H:i:s'),
];
if ($id) {
    $st = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $st->execute([$id]);
    $post = $st->fetch() ?: exit('Post not found.');
}
$faqText = faq_text($post['faq']);
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $in = array_map('trim', array_map('strval', $_POST));
    $faqText = $in['faq'] ?? '';

    $content = prepare_content($in['content'] ?? '');
    $excerpt = $in['excerpt'] !== '' ? $in['excerpt'] : mb_substr(plain_text($content), 0, 160);
    $post = array_merge($post, [
        'title'            => $in['title'] ?? '',
        'slug'             => slugify($in['slug'] !== '' ? $in['slug'] : ($in['title'] ?? '')),
        'category'         => $in['category'] !== '' ? $in['category'] : 'Guides',
        'excerpt'          => $excerpt,
        'meta_title'       => $in['meta_title'] ?? '',
        'meta_description' => $in['meta_description'] ?? '',
        'content'          => $content,
        'faq'              => parse_faq($faqText),
        'image_alt'        => $in['image_alt'] ?? '',
        'status'           => ($in['status'] ?? '') === 'published' ? 'published' : 'draft',
        'published_at'     => date('Y-m-d H:i:s', strtotime($in['published_at'] ?? '') ?: time()),
    ]);

    if ($post['title'] === '') $errors[] = 'Title is required.';
    if ($post['slug'] === '') $errors[] = 'URL slug is required.';
    if (strip_tags($content) === '') $errors[] = 'Content is required.';

    $st = db()->prepare('SELECT 1 FROM posts WHERE slug = ? AND id <> ?');
    $st->execute([$post['slug'], $id]);
    if ($st->fetchColumn()) $errors[] = 'Another post already uses this URL slug.';

    // Cover: a new upload, or an existing image path (from the Media library), or none
    $path = ltrim($in['image_path'] ?? '', '/');
    if (!$errors && !empty($_FILES['image']['name'])) {
        try {
            [$post['image'], $post['image_w'], $post['image_h']] = save_image($_FILES['image'], $post['slug']);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    } elseif ($path === '') {
        [$post['image'], $post['image_w'], $post['image_h']] = ['', 0, 0];
    } elseif ($path !== $post['image']) {
        $size = preg_match('~^(uploads|images)/[\w./-]+$~', $path) && !str_contains($path, '..') ? @getimagesize(ROOT . '/' . $path) : false;
        if ($size) {
            [$post['image'], $post['image_w'], $post['image_h']] = [$path, $size[0], $size[1]];
        } else {
            $errors[] = 'Cover image not found: ' . $path;
        }
    }

    if (!$errors) {
        $cols = ['title', 'slug', 'category', 'excerpt', 'meta_title', 'meta_description', 'content', 'faq',
                 'image', 'image_alt', 'image_w', 'image_h', 'status', 'published_at'];
        $vals = array_map(static fn(string $c) => $post[$c], $cols);
        $vals[] = read_minutes($content);
        $vals[] = date('Y-m-d H:i:s');

        if ($id) {
            $vals[] = $id;
            db()->prepare('UPDATE posts SET ' . implode(' = ?, ', $cols) . ' = ?, read_minutes = ?, updated_at = ? WHERE id = ?')->execute($vals);
        } else {
            db()->prepare('INSERT INTO posts (' . implode(', ', $cols) . ', read_minutes, updated_at) VALUES (' . rtrim(str_repeat('?, ', count($vals)), ', ') . ')')->execute($vals);
            $id = (int) db()->lastInsertId();
        }
        flash('Post saved.');
        redirect(url("admin/edit.php?id=$id"));
    }
}

$live = $post['status'] === 'published' && $post['published_at'] <= date('Y-m-d H:i:s');

$cats  = db()->query('SELECT DISTINCT category FROM posts ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$media = array_map(static fn(string $f): string => UPLOAD_DIR . '/' . basename($f), preg_grep('/-800\.webp$/', glob(ROOT . '/' . UPLOAD_DIR . '/*.{webp,jpg,jpeg,png}', GLOB_BRACE) ?: [], PREG_GREP_INVERT));

admin_head($id ? 'Edit Post' : 'New Post', $id ? 'posts.php' : 'edit.php');
?>
<div class="head">
  <h1><?= $id ? 'Edit Post' : 'New Post' ?></h1>
<?php if ($id): ?><a class="btn btn-light" href="<?= url(post_path($post['slug'])) . ($live ? '' : '?preview') ?>" target="_blank"><?= $live ? 'View Post' : 'Preview' ?></a><?php endif ?>
</div>
<?php show_flash() ?>
<?php foreach ($errors as $err): ?><p class="msg msg-err"><?= e($err) ?></p><?php endforeach ?>

<form class="editor" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="main-col">
    <label>Title (H1) <input name="title" value="<?= e($post['title']) ?>" required data-count="70"></label>
    <label>URL slug <small>empty = made from the title</small><input name="slug" value="<?= e($post['slug']) ?>" pattern="[a-z0-9-]*"></label>

    <div class="field">
      <span>Content (HTML)</span>
      <div class="toolbar" id="toolbar">
        <button type="button" data-tag="<h2>|</h2>">H2</button>
        <button type="button" data-tag="<h3>|</h3>">H3</button>
        <button type="button" data-tag="<p>|</p>">P</button>
        <button type="button" data-tag="<strong>|</strong>"><b>B</b></button>
        <button type="button" data-tag='<a href="/">|</a>'>Link</button>
        <button type="button" data-tag="<ul>&#10;  <li>|</li>&#10;</ul>">List</button>
        <button type="button" data-tag="<ol>&#10;  <li>|</li>&#10;</ol>">1. List</button>
        <button type="button" data-tag='<p class="note">|</p>'>Note</button>
        <button type="button" data-tag="<blockquote>|</blockquote>">Quote</button>
        <a class="tb-link" href="media.php" target="_blank">Image from Media &#8599;</a>
      </div>
      <textarea name="content" id="content" rows="24" required><?= e($post['content']) ?></textarea>
      <small>Use H2 for main sections (they build the table of contents) and H3 inside them. For images open Media, click <b>Copy HTML</b> and paste it here.</small>
    </div>

    <label>FAQ <small>question on one line, answer on the next, blank line between pairs</small>
      <textarea name="faq" rows="8"><?= e($faqText) ?></textarea>
    </label>
  </div>

  <aside class="side-col">
    <div class="box">
      <label>Status
        <select name="status">
          <option value="draft">Draft</option>
          <option value="published"<?= $post['status'] === 'published' ? ' selected' : '' ?>>Published</option>
        </select>
      </label>
      <label>Publish date <small>future date = scheduled</small><input type="datetime-local" name="published_at" value="<?= date('Y-m-d\TH:i', strtotime($post['published_at'])) ?>"></label>
      <label>Category <input name="category" value="<?= e($post['category']) ?>" list="cats"></label>
      <datalist id="cats"><?php foreach (array_unique([...$cats, 'Guides', 'Payments', 'Account', 'Safety', 'News']) as $c): ?><option><?= e($c) ?></option><?php endforeach ?></datalist>
      <button class="btn btn-block">Save</button>
    </div>

    <div class="box">
      <h2>SEO</h2>
      <label>Meta title <small>empty = title</small><input name="meta_title" value="<?= e($post['meta_title']) ?>" data-count="60"></label>
      <label>Meta description <textarea name="meta_description" rows="3" data-count="160"><?= e($post['meta_description']) ?></textarea></label>
      <label>Excerpt <small>shown on blog cards</small><textarea name="excerpt" rows="3" data-count="200"><?= e($post['excerpt']) ?></textarea></label>
    </div>

    <div class="box">
      <h2>Cover Image</h2>
<?php if ($post['image']): ?><img class="thumb" src="<?= url($post['image']) ?>" alt=""><?php endif ?>
      <label>Upload new <small>JPG, PNG or WebP, 1200×800 recommended</small><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
      <label>Or choose from Media <small>empty = no cover</small><input name="image_path" value="<?= e($post['image']) ?>" list="media" placeholder="uploads/blog/…"></label>
      <datalist id="media"><?php foreach ($media as $m): ?><option><?= e($m) ?></option><?php endforeach ?></datalist>
      <label>Alt text <input name="image_alt" value="<?= e($post['image_alt']) ?>"></label>
    </div>
  </aside>
</form>

<script>
// Toolbar: wraps the selected text in the chosen tag ("|" marks where the selection goes)
document.getElementById('toolbar').addEventListener('click', function (e) {
  var b = e.target.closest('button'), t = document.getElementById('content');
  if (!b) return;
  var parts = b.dataset.tag.split('|'), s = t.selectionStart, end = t.selectionEnd;
  t.setRangeText(parts[0] + t.value.slice(s, end) + parts[1], s, end, 'end');
  t.focus();
});
// Character counters for SEO fields
document.querySelectorAll('[data-count]').forEach(function (f) {
  var max = +f.dataset.count, out = document.createElement('small');
  out.className = 'count';
  f.after(out);
  (f.oninput = function () {
    out.textContent = f.value.length + ' / ' + max;
    out.classList.toggle('over', f.value.length > max);
  })();
});
</script>
<?php admin_foot();
