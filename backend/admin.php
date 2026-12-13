<?php
/* Admin: login session, CSRF, settings, post/image helpers and page layout */

const ADMIN_SESSION = 'rxadmin';

function admin_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name(ADMIN_SESSION);
    session_set_cookie_params([
        'path'     => BASE,
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => ($_SERVER['HTTPS'] ?? 'off') !== 'off',
    ]);
    session_start();
}

function is_admin(): bool
{
    admin_start();
    return !empty($_SESSION['admin']);
}

function require_admin(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    if (!is_admin()) {
        redirect(url('admin/login.php'));
    }
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Form expired. Go back, reload the page and try again.');
    }
}

/* ---------- Settings ---------- */

function setting(string $name): ?string
{
    $st = db()->prepare('SELECT value FROM settings WHERE name = ?');
    $st->execute([$name]);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}

function save_setting(string $name, string $value): void
{
    db()->prepare('REPLACE INTO settings (name, value) VALUES (?, ?)')->execute([$name, $value]);
}

/** Password set on the Profile page wins over the one in config.php */
function admin_pass_hash(): string
{
    return setting('admin_pass_hash') ?? ADMIN_PASS_HASH;
}

/* ---------- Post helpers ---------- */

/** Adds ids to h2/h3 (for the table of contents) and lazy-loading to images */
function prepare_content(string $html): string
{
    $used = [];
    $html = preg_replace_callback('~<h([23])((?:\s[^>]*)?)>(.*?)</h\1>~is', static function (array $m) use (&$used): string {
        if (preg_match('~\sid\s*=~i', $m[2])) {
            return $m[0];
        }
        $id = $base = slugify(strip_tags($m[3])) ?: 'section';
        for ($n = 2; isset($used[$id]); $n++) {
            $id = "$base-$n";
        }
        $used[$id] = true;
        return "<h{$m[1]} id=\"$id\"{$m[2]}>{$m[3]}</h{$m[1]}>";
    }, $html);

    return preg_replace('~<img(?![^>]*\bloading=)~i', '<img loading="lazy" decoding="async"', $html);
}

function plain_text(string $html): string
{
    return trim(preg_replace('/\s+/', ' ', html_entity_decode(preg_replace('/<[^>]+>/', ' ', $html))));
}

function read_minutes(string $html): int
{
    return max(1, (int) ceil(str_word_count(plain_text($html)) / 200));
}

/** FAQ textarea -> JSON. Format: question line, answer line, blank line between pairs. */
function parse_faq(string $text): ?string
{
    $items = [];
    foreach (preg_split('/\R\s*\R/', trim($text)) as $block) {
        $lines = preg_split('/\R/', trim($block), 2);
        if (count($lines) === 2) {
            $q = trim(preg_replace('/^Q[:.]\s*/i', '', $lines[0]));
            $a = trim(preg_replace('/^A[:.]\s*/i', '', preg_replace('/\s*\R\s*/', ' ', $lines[1])));
            if ($q !== '' && $a !== '') {
                $items[] = ['q' => $q, 'a' => $a];
            }
        }
    }
    return $items ? json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
}

function faq_text(?string $json): string
{
    return implode("\n\n", array_map(static fn(array $f): string => $f['q'] . "\n" . $f['a'], json_decode($json ?: '[]', true)));
}

/* ---------- Images (Media library + covers) ---------- */

const UPLOAD_DIR = 'uploads/blog';

/** Saves an uploaded image, resized to max 1200px and converted to WebP when GD is available. Returns [path, width, height]. */
function save_image(array $file, string $name): array
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed (error ' . $file['error'] . ').');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException($file['name'] . ' is larger than 5 MB.');
    }
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info  = @getimagesize($file['tmp_name']);
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException($file['name'] . ': use a JPG, PNG or WebP image.');
    }

    [$w, $h] = $info;
    $dir  = ROOT . '/' . UPLOAD_DIR;
    $name = (slugify($name) ?: 'image') . '-' . bin2hex(random_bytes(3));
    is_dir($dir) || mkdir($dir, 0755, true);

    if (function_exists('imagewebp')) {
        $img = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($file['tmp_name']),
            IMAGETYPE_PNG  => imagecreatefrompng($file['tmp_name']),
            IMAGETYPE_WEBP => imagecreatefromwebp($file['tmp_name']),
        };
        imagepalettetotruecolor($img);
        if ($w > 1200) {
            $img = imagescale($img, 1200);
            [$w, $h] = [imagesx($img), imagesy($img)];
        }
        imagewebp($img, "$dir/$name.webp", 82);
        if ($w > 800) {   // smaller copy for phones (used through srcset)
            imagewebp(imagescale($img, 800), "$dir/$name-800.webp", 80);
        }
        return [UPLOAD_DIR . "/$name.webp", $w, $h];
    }

    $name .= '.' . $types[$info[2]];
    move_uploaded_file($file['tmp_name'], "$dir/$name");
    return [UPLOAD_DIR . "/$name", $w, $h];
}

/** Turns $_FILES['x'] with multiple files into a list of single-file arrays */
function uploaded_files(string $field): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_array($f['name'])) {
        return $f && $f['name'] !== '' ? [$f] : [];
    }
    $list = [];
    foreach ($f['name'] as $i => $name) {
        if ($name !== '') {
            $list[] = ['name' => $name, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
    }
    return $list;
}

/* ---------- Layout ---------- */

function admin_head(string $title, string $active = ''): void
{
    $in = !empty($_SESSION['admin']);
    $pending = $in ? (int) db()->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn() : 0;
    $menu = [
        ''             => ['Dashboard', 'i-dash'],
        'posts.php'    => ['Posts', 'i-posts'],
        'edit.php'     => ['Add New Post', 'i-plus'],
        'comments.php' => ['Comments', 'i-comment'],
        'media.php'    => ['Media', 'i-image'],
        'profile.php'  => ['Profile', 'i-user'],
    ];
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> – Blog Admin</title>
<link rel="icon" href="<?= url('images/favicon.png') ?>" type="image/png">
<link rel="stylesheet" href="<?= url('admin/admin.css?v=' . ASSET_VER) ?>">
</head>
<body<?= $in ? '' : ' class="guest"' ?>>
<?php if ($in): ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-dash" viewBox="0 0 24 24"><path d="M3 3h8v10H3zm10 0h8v6h-8zM3 15h8v6H3zm10-4h8v10h-8z"/></symbol>
  <symbol id="i-posts" viewBox="0 0 24 24"><path d="M4 3h12l4 4v14H4zm2 2v14h12V8h-3V5zm2 6h8v2H8zm0 4h8v2H8z"/></symbol>
  <symbol id="i-plus" viewBox="0 0 24 24"><path d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7z"/></symbol>
  <symbol id="i-comment" viewBox="0 0 24 24"><path d="M3 4h18v13H8l-5 4zm2 2v10.6L7.3 15H19V6z"/></symbol>
  <symbol id="i-image" viewBox="0 0 24 24"><path d="M3 4h18v16H3zm2 2v9.6l4-4 3 3 4-4 3 3V6zm4 1.5a2 2 0 1 1 0 4 2 2 0 0 1 0-4z"/></symbol>
  <symbol id="i-user" viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-4.4 0-8 2.2-8 5v3h16v-3c0-2.8-3.6-5-8-5z"/></symbol>
  <symbol id="i-out" viewBox="0 0 24 24"><path d="M14 3h7v7h-2V6.4l-8.3 8.3-1.4-1.4L17.6 5H14zM5 5h6v2H5v12h12v-6h2v8H3V5z"/></symbol>
</svg>
<input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Menu">
<header class="topbar">
  <label for="nav-toggle" class="menu-btn" aria-hidden="true"><span></span></label>
  <a class="logo" href="<?= url('admin/') ?>">Royal X <b>Blog</b></a>
</header>
<aside class="sidebar">
  <a class="logo" href="<?= url('admin/') ?>">Royal X <b>Blog</b></a>
  <nav>
<?php foreach ($menu as $href => [$label, $icon]): ?>
    <a href="<?= url('admin/' . $href) ?>"<?= $active === $href ? ' class="active"' : '' ?>><svg><use href="#<?= $icon ?>"/></svg><?= $label ?><?= $href === 'comments.php' && $pending ? ' <b class="badge">' . $pending . '</b>' : '' ?></a>
<?php endforeach ?>
  </nav>
  <div class="side-foot">
    <a href="<?= url('blog/') ?>" target="_blank"><svg><use href="#i-out"/></svg>View Blog</a>
    <form method="post" action="<?= url('admin/login.php') ?>"><?= csrf_field() ?><button name="action" value="logout">Log Out</button></form>
  </div>
</aside>
<label for="nav-toggle" class="overlay" aria-hidden="true"></label>
<?php endif ?>
<main class="wrap">
<?php
}

function admin_foot(): void
{
    echo "</main>\n</body>\n</html>\n";
}

/** Flash message shown once after a redirect */
function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function show_flash(): void
{
    if ($m = flash()) {
        echo '<p class="msg">', e($m), '</p>';
    }
}

/** Simple pager: ?page=N, keeps the other query parameters */
function pager(int $page, int $pages): void
{
    if ($pages < 2) {
        return;
    }
    echo '<nav class="pager">';
    for ($n = 1; $n <= $pages; $n++) {
        $q = http_build_query(['page' => $n] + $_GET);
        echo $n === $page ? "<span>$n</span>" : '<a href="?' . e($q) . "\">$n</a>";
    }
    echo '</nav>';
}
