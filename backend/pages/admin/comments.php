<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
require APP . '/admin.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $set = static fn(string $status) => db()->prepare('UPDATE comments SET status = ? WHERE id = ?')->execute([$status, $id]);

    switch ($_POST['action'] ?? '') {
        case 'approve':   $set('approved'); flash('Comment approved.'); break;
        case 'unapprove': $set('pending');  flash('Comment moved to pending.'); break;
        case 'spam':      $set('spam');     flash('Comment marked as spam.'); break;
        case 'delete':
            db()->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
            flash('Comment deleted.');
            break;
        case 'empty_spam':
            db()->exec("DELETE FROM comments WHERE status = 'spam'");
            flash('Spam emptied.');
            break;
        case 'reply':
            $body = trim((string) ($_POST['body'] ?? ''));
            $st = db()->prepare('SELECT post_id, COALESCE(parent_id, id) FROM comments WHERE id = ?');
            $st->execute([$id]);
            if ($body !== '' && ($row = $st->fetch(PDO::FETCH_NUM))) {
                $set('approved'); // replying approves the comment, like WordPress
                db()->prepare(
                    "INSERT INTO comments (post_id, parent_id, name, email, body, status, is_admin, created_at)
                     VALUES (?, ?, ?, '', ?, 'approved', 1, NOW())"
                )->execute([$row[0], $row[1], BLOG_AUTHOR, $body]);
                flash('Reply published.');
            }
            break;
    }
    redirect(url('admin/comments.php?' . http_build_query(array_intersect_key($_GET, ['status' => 1, 'page' => 1]))));
}

$filters = ['pending' => 'Pending', 'approved' => 'Approved', 'spam' => 'Spam', 'all' => 'All'];
$status = isset($filters[$_GET['status'] ?? '']) ? $_GET['status'] : 'pending';
$counts = db()->query('SELECT status, COUNT(*) FROM comments GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$counts['all'] = array_sum($counts);

$where = $status === 'all' ? '1' : 'c.status = ' . db()->quote($status);
$per   = 20;
$pages = max(1, (int) ceil(($counts[$status] ?? 0) / $per));
$page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

$comments = db()->query(
    "SELECT c.*, p.title, p.slug, r.name AS reply_to
     FROM comments c
     JOIN posts p ON p.id = c.post_id
     LEFT JOIN comments r ON r.id = c.parent_id
     WHERE $where ORDER BY c.created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per)
)->fetchAll();

admin_head('Comments', 'comments.php');
?>
<div class="head">
  <h1>Comments</h1>
<?php if ($status === 'spam' && !empty($counts['spam'])): ?>
  <form method="post" onsubmit="return confirm('Delete all spam comments permanently?')"><?= csrf_field() ?><button class="btn btn-light" name="action" value="empty_spam">Empty Spam</button></form>
<?php endif ?>
</div>
<?php show_flash() ?>

<nav class="tabs">
<?php foreach ($filters as $k => $label): ?>
  <a href="?status=<?= $k ?>"<?= $status === $k ? ' class="active"' : '' ?>><?= $label ?> <small>(<?= (int) ($counts[$k] ?? 0) ?>)</small></a>
<?php endforeach ?>
</nav>

<div class="comment-list">
<?php foreach ($comments as $c): ?>
  <article class="box comment-item<?= $c['status'] === 'pending' ? ' is-pending' : '' ?>">
    <header>
      <span class="avatar"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
      <div>
        <strong><?= e($c['name']) ?></strong><?= $c['is_admin'] ? ' <span class="tag tag-published">Admin</span>' : '' ?>
        <small><?= e($c['email']) ?><?= $c['ip'] ? ' · ' . e($c['ip']) : '' ?></small>
      </div>
      <span class="tag tag-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span>
    </header>
    <p class="comment-meta">
      On <a href="<?= url(post_path($c['slug'])) ?>#comment-<?= $c['id'] ?>" target="_blank"><?= e($c['title']) ?></a>
      · <?= date('M j, Y \a\t g:i a', strtotime($c['created_at'])) ?>
      <?= $c['reply_to'] ? ' · in reply to ' . e($c['reply_to']) : '' ?>
    </p>
    <div class="comment-body"><?= nl2br(e($c['body'])) ?></div>

    <div class="row-actions">
      <form method="post">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
<?php if ($c['status'] !== 'approved'): ?>
        <button name="action" value="approve" class="link-ok">Approve</button>
<?php else: ?>
        <button name="action" value="unapprove">Unapprove</button>
<?php endif ?>
<?php if ($c['status'] !== 'spam'): ?>
        <button name="action" value="spam">Spam</button>
<?php endif ?>
        <button name="action" value="delete" class="link-danger" onclick="return confirm('Delete this comment permanently?')">Delete</button>
      </form>
<?php if (!$c['is_admin']): ?>
      <details class="reply">
        <summary>Reply</summary>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
          <textarea name="body" rows="3" required placeholder="Write your reply…"></textarea>
          <button class="btn" name="action" value="reply">Publish Reply</button>
        </form>
      </details>
<?php endif ?>
    </div>
  </article>
<?php endforeach ?>
<?php if (!$comments): ?>
  <p class="box empty">No <?= $status === 'all' ? '' : strtolower($filters[$status]) . ' ' ?>comments.</p>
<?php endif ?>
</div>
<?php pager($page, $pages); admin_foot();
