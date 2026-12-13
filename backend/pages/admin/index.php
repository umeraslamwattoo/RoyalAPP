<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
require APP . '/admin.php';

require_admin();

$stats = db()->query(
    "SELECT
       (SELECT COUNT(*) FROM posts WHERE " . LIVE . ") AS published,
       (SELECT COUNT(*) FROM posts WHERE status = 'draft') AS drafts,
       (SELECT COUNT(*) FROM posts WHERE status = 'published' AND published_at > NOW()) AS scheduled,
       (SELECT COUNT(*) FROM comments WHERE status = 'pending') AS pending,
       (SELECT COUNT(*) FROM comments WHERE status = 'approved') AS approved"
)->fetch();

$recentPosts = db()->query('SELECT id, title, status, published_at FROM posts ORDER BY updated_at DESC LIMIT 5')->fetchAll();
$recentComments = db()->query(
    'SELECT c.id, c.name, c.body, c.status, c.created_at, p.title
     FROM comments c JOIN posts p ON p.id = c.post_id
     WHERE c.is_admin = 0 ORDER BY c.created_at DESC LIMIT 5'
)->fetchAll();

admin_head('Dashboard', '');
?>
<div class="head">
  <h1>Dashboard</h1>
  <a class="btn" href="edit.php">+ Write a Post</a>
</div>

<div class="stats">
  <a class="stat" href="posts.php?status=published"><b><?= $stats['published'] ?></b>Published posts</a>
  <a class="stat" href="posts.php?status=draft"><b><?= $stats['drafts'] ?></b>Drafts</a>
  <a class="stat" href="posts.php?status=scheduled"><b><?= $stats['scheduled'] ?></b>Scheduled</a>
  <a class="stat<?= $stats['pending'] ? ' stat-alert' : '' ?>" href="comments.php?status=pending"><b><?= $stats['pending'] ?></b>Comments to review</a>
  <a class="stat" href="comments.php?status=approved"><b><?= $stats['approved'] ?></b>Approved comments</a>
</div>

<div class="cols">
  <section class="box">
    <h2>Recently Edited Posts</h2>
<?php foreach ($recentPosts as $p): ?>
    <div class="row-item">
      <a href="edit.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a>
      <small><?= $p['status'] === 'draft' ? 'Draft' : nice_date($p['published_at']) ?></small>
    </div>
<?php endforeach ?>
<?php if (!$recentPosts): ?><p>No posts yet.</p><?php endif ?>
    <a class="more" href="posts.php">All posts &rarr;</a>
  </section>

  <section class="box">
    <h2>Latest Comments</h2>
<?php foreach ($recentComments as $c): ?>
    <div class="row-item">
      <div><strong><?= e($c['name']) ?></strong> on <em><?= e($c['title']) ?></em><br><small><?= e(mb_strimwidth($c['body'], 0, 90, '…')) ?></small></div>
      <span class="tag tag-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span>
    </div>
<?php endforeach ?>
<?php if (!$recentComments): ?><p>No comments yet.</p><?php endif ?>
    <a class="more" href="comments.php">All comments &rarr;</a>
  </section>
</div>
<?php admin_foot();
