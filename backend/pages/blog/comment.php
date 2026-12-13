<?php
/* Saves a visitor comment as "pending" (admin approves it), then sends the visitor back to the post. */
require dirname(__DIR__, 2) . '/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(url('blog/'));
}

$st = db()->prepare('SELECT id, slug FROM posts WHERE id = ? AND ' . LIVE);
$st->execute([(int) ($_POST['post_id'] ?? 0)]);
$post = $st->fetch() ?: not_found();
$back = url(post_path($post['slug']));
$done = static fn(string $result) => redirect($back . '?comment=' . $result . '#respond', 303);

$name  = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$body  = trim((string) ($_POST['body'] ?? ''));
$ip    = $_SERVER['REMOTE_ADDR'] ?? '';

// Bots: filled the hidden field or submitted faster than a human can type. Pretend it worked.
if (($_POST['website'] ?? '') !== '' || time() - (int) ($_POST['ts'] ?? 0) < 4) {
    $done('pending');
}

if (mb_strlen($name) < 2 || mb_strlen($name) > 80 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || mb_strlen($body) < 3 || mb_strlen($body) > 3000) {
    $done('invalid');
}

// Max 3 comments per 10 minutes from one IP
$st = db()->prepare('SELECT COUNT(*) FROM comments WHERE ip = ? AND created_at > NOW() - INTERVAL 10 MINUTE');
$st->execute([$ip]);
if ($st->fetchColumn() >= 3) {
    $done('toomany');
}

// Replies are kept one level deep and only to approved comments of the same post
$parent = null;
if ($pid = (int) ($_POST['parent_id'] ?? 0)) {
    $st = db()->prepare("SELECT COALESCE(parent_id, id) FROM comments WHERE id = ? AND post_id = ? AND status = 'approved'");
    $st->execute([$pid, $post['id']]);
    $parent = $st->fetchColumn() ?: null;
}

// Many links = almost always spam
$status = preg_match_all('~https?://|www\.~i', $body) > 2 ? 'spam' : 'pending';

db()->prepare('INSERT INTO comments (post_id, parent_id, name, email, body, status, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())')
    ->execute([$post['id'], $parent, $name, $email, $body, $status, $ip]);

$done('pending');
