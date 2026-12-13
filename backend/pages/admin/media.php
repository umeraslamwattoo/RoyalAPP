<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
require APP . '/admin.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        $file = ROOT . '/' . UPLOAD_DIR . '/' . basename((string) $_POST['file']);
        is_file($file) && unlink($file);
        @unlink(preg_replace('/\.webp$/', '-800.webp', $file));
        flash('Image deleted.');
    } else {
        $done = 0;
        $errors = [];
        foreach (uploaded_files('images') as $f) {
            try {
                save_image($f, pathinfo($f['name'], PATHINFO_FILENAME));
                $done++;
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }
        flash(trim(($done ? "$done image(s) uploaded. " : '') . implode(' ', $errors)) ?: 'Choose at least one image.');
    }
    redirect(url('admin/media.php'));
}

// Newest first
$files = preg_grep('/-800\.webp$/', glob(ROOT . '/' . UPLOAD_DIR . '/*.{webp,jpg,jpeg,png}', GLOB_BRACE) ?: [], PREG_GREP_INVERT);
usort($files, static fn(string $a, string $b): int => filemtime($b) <=> filemtime($a));

admin_head('Media', 'media.php');
?>
<div class="head">
  <h1>Media Library <small>(<?= count($files) ?>)</small></h1>
</div>
<?php show_flash() ?>

<form class="box upload-box" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <label>Upload images <small>JPG, PNG or WebP, max 5 MB each. Large images are resized to 1200px.</small>
    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
  </label>
  <button class="btn">Upload</button>
</form>

<div class="media-grid">
<?php foreach ($files as $file):
    $path = UPLOAD_DIR . '/' . basename($file);
    [$w, $h] = getimagesize($file) ?: [0, 0];
    $html = '<img src="/' . $path . '" width="' . $w . '" height="' . $h . '" alt="">'; ?>
  <figure class="media-item">
    <img src="<?= url($path) ?>" alt="" loading="lazy">
    <figcaption>
      <small><?= e(basename($file)) ?><br><?= $w ?>×<?= $h ?> · <?= round(filesize($file) / 1024) ?> KB</small>
      <div class="media-actions">
        <button type="button" class="btn btn-light" data-copy="<?= e($html) ?>">Copy HTML</button>
        <button type="button" class="btn btn-light" data-copy="<?= e($path) ?>">Copy Path</button>
        <form method="post" onsubmit="return confirm('Delete this image? Posts using it will show a broken image.')">
          <?= csrf_field() ?><input type="hidden" name="file" value="<?= e(basename($file)) ?>">
          <button class="link-danger" name="action" value="delete">Delete</button>
        </form>
      </div>
    </figcaption>
  </figure>
<?php endforeach ?>
</div>
<?php if (!$files): ?><p class="box empty">No images yet. Upload your first one above.</p><?php endif ?>

<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]');
  if (!b) return;
  navigator.clipboard.writeText(b.dataset.copy).then(function () {
    var t = b.textContent; b.textContent = 'Copied!';
    setTimeout(function () { b.textContent = t; }, 1200);
  });
});
</script>
<?php admin_foot();
