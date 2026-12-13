<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

const APP  = __DIR__;
// Public web folder: "frontend" on XAMPP, "public_html" on the live server
define('ROOT', dirname(__DIR__) . '/' . PUBLIC_DIR);
// Only posts that are published and whose publish time has passed (allows scheduling)
const LIVE = "status = 'published' AND published_at <= NOW()";

date_default_timezone_set('Asia/Karachi');
ini_set('display_errors', IS_LOCAL ? '1' : '0');

// URL path of the site root: "/" on the live server, "/SportyFypp/" on XAMPP
define('BASE', (static function (): string {
    $norm = static fn(string $p): string => rtrim(str_replace('\\', '/', (string) realpath($p)), '/');
    $path = substr($norm(ROOT), strlen($norm($_SERVER['DOCUMENT_ROOT'] ?? '')));
    return rtrim((string) $path, '/') . '/';
})());

function db(): PDO
{
    static $pdo;
    return $pdo ??= new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:00'",
        ]
    );
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Site-relative link, e.g. url('blog/') */
function url(string $path = ''): string
{
    return BASE . $path;
}

/** Full URL for canonical tags, sitemaps and schema */
function abs_url(string $path = ''): string
{
    return SITE_URL . '/' . $path;
}

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim(substr($s, 0, 90), '-');
}

function category_path(string $category): string
{
    return 'blog/category/' . slugify($category) . '/';
}

function post_path(string $slug): string
{
    return 'blog/' . $slug . '/';
}

function iso_date(string $dt): string
{
    return date('c', strtotime($dt));
}

function nice_date(string $dt): string
{
    return date('M j, Y', strtotime($dt));
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    $meta = [
        'title'       => 'Page Not Found – ' . SITE_NAME,
        'description' => 'The page you are looking for does not exist.',
        'path'        => 'blog/',
        'robots'      => 'noindex, follow',
    ];
    require APP . '/views/header.php';
    echo '<main id="main"><section class="section-lg"><div class="narrow center">',
         '<h1>Page Not Found</h1><p>This article does not exist or has been moved.</p>',
         '<a class="btn" href="', url('blog/'), '">Back to the Blog</a></div></section></main>';
    require APP . '/views/footer.php';
    exit;
}

/** srcset + sizes for an image that has a smaller "-800" copy next to it (empty string otherwise) */
function srcset(string $img, string $sizes): string
{
    $small = preg_replace('/\.(webp|jpe?g|png)$/', '-800.$1', $img);
    return is_file(ROOT . '/' . $small)
        ? ' srcset="' . url($small) . ' 800w, ' . url($img) . ' 1200w" sizes="' . $sizes . '"'
        : '';
}

function post_card(array $p, bool $lazy = true, string $h = 'h2'): void
{
    require APP . '/views/card.php';
}
