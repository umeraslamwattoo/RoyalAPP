<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
require APP . '/admin.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    check_csrf();
    db()->prepare('DELETE FROM posts WHERE id = ?')->execute([(int) $_POST['id']]);
    flash('Post deleted.');
    redirect(url('admin/posts.php'));
}

$filters = [
    ''          => ['All', '1'],
    'published' => ['Published', LIVE],
    'scheduled' => ['Scheduled', "status = 'published' AND published_at > NOW()"],
    'draft'     => ['Drafts', "status = 'draft'"],
];
$status = isset($filters[$_GET['status'] ?? '']) ? ($_GET['status'] ?? '') : '';
$search = trim((string) ($_GET['s'] ?? ''));

$counts = db()->query('SELECT ' . implode(', ', array_map(
    static fn(string $k, array $f): string => "SUM({$f[1]}) AS `" . ($k ?: 'all') . '`',
    array_keys($filters), $filters
)) . ' FROM posts')->fetch();

$where = $filters[$status][1];
$params = [];
if ($search !== '') {
    $where .= ' AND title LIKE ?';
    $params[] = '%' . $search . '%';
}

$per   = 20;
$st    = db()->prepare("SELECT COUNT(*) FROM posts WHERE $where");
$st->execute($params);
$pages = max(1, (int) ceil($st->fetchColumn() / $per));
$page  = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

$st = db()->prepare(
    "SELECT p.id, p.slug, p.title, p.category, p.status, p.published_at,
            (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id AND c.status = 'approved') AS comments
     FROM posts p WHERE $where ORDER BY p.published_at DESC LIMIT $per OFFSET " . (($page - 1) * $per)
);
$st->execute($params);
$posts = $st->fetchAll();
$now = date('Y-m-d H:i:s');

admin_head('Posts', 'posts.php');
?>
<div class="head">
  <h1>Posts</h1>
  <a class="btn" href="edit.php">+ Add New</a>
</div>
<?php show_flash() ?>

<div class="toolbar-row">
  <nav class="tabs">
<?php foreach ($filters as $k => [$label]): ?>
    <a href="?status=<?= $k ?>"<?= $status === $k ? ' class="active"' : '' ?>><?= $label ?> <small>(<?= (int) $counts[$k ?: 'all'] ?>)</small></a>
<?php endforeach ?>
  </nav>
  <form class="search">
    <input type="hidden" name="status" value="<?= e($status) ?>">
    <input type="search" name="s" value="<?= e($search) ?>" placeholder="Search posts…" aria-label="Search posts">
  </form>
</div>

<table class="table">
  <thead><tr><th>Title</th><th>Category</th><th>Comments</th><th>Status</th><th>Date</th></tr></thead>
  <tbody>
<?php foreach ($posts as $p):
    $state = $p['status'] === 'draft' ? 'Draft' : ($p['published_at'] > $now ? 'Scheduled' : 'Published'); ?>
    <tr>
      <td>
        <a class="title" href="edit.php?id=<?= $p['id'] ?>"><?= e($p['title']) ?></a>
        <div class="row-actions">
          <a href="edit.php?id=<?= $p['id'] ?>">Edit</a>
          <a href="<?= url(post_path($p['slug'])) . ($state === 'Published' ? '' : '?preview') ?>" target="_blank"><?= $state === 'Published' ? 'View' : 'Preview' ?></a>
          <form method="post" onsubmit="return confirm('Delete this post and its comments permanently?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button class="link-danger" name="action" value="delete">Delete</button>
          </form>
        </div>
      </td>
      <td data-label="Category"><?= e($p['category']) ?></td>
      <td data-label="Comments"><?= (int) $p['comments'] ?></td>
      <td data-label="Status"><span class="tag tag-<?= strtolower($state) ?>"><?= $state ?></span></td>
      <td data-label="Date"><?= nice_date($p['published_at']) ?></td>
    </tr>
<?php endforeach ?>
<?php if (!$posts): ?>
    <tr><td colspan="5">No posts found.</td></tr>
<?php endif ?>
  </tbody>
</table>
<?php pager($page, $pages); admin_foot();
