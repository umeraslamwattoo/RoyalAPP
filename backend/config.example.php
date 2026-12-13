<?php
/*
 * Blog settings. The same file works on XAMPP and on the live server:
 * the right database login is picked from the host name.
 */

define('IS_LOCAL', in_array($_SERVER['SERVER_NAME'] ?? 'localhost', ['localhost', '127.0.0.1'], true));

if (IS_LOCAL) {
    // XAMPP (localhost)
    define('DB_HOST', '127.0.0.1;port=3307');
    define('DB_NAME', 'royal_blog');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('PUBLIC_DIR', 'frontend');
} else {
    // Live server (CyberPanel)
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'roya_RoyalxCasinoDb');
    define('DB_USER', 'roya_admin');
    define('DB_PASS', 'YOUR_LIVE_DB_PASSWORD');
    define('PUBLIC_DIR', 'public_html');
}

const SITE_URL    = 'https://royallxcasino.net.pk'; // no trailing slash
const SITE_NAME   = 'Royal X Casino';
const BLOG_AUTHOR = 'Royal X Casino Team';
const POSTS_PER_PAGE = 9;
const ASSET_VER   = '2026121202';                   // bump after changing CSS/JS

// Admin login. New password hash:  php -r "echo password_hash('NEW-PASSWORD', PASSWORD_DEFAULT);"
const ADMIN_USER      = 'admin';
const ADMIN_PASS_HASH = '$2y$10$10JEvUqAUl.qJhwdkhYDqu17EGwe/qi2xxJW25xTmWAvotweGThT6';
