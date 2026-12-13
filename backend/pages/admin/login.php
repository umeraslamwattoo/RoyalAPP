<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
require APP . '/admin.php';

admin_start();
header('X-Robots-Tag: noindex, nofollow');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_destroy();
        redirect(url('admin/login.php'));
    }
    if (hash_equals(ADMIN_USER, (string) ($_POST['user'] ?? '')) && password_verify((string) ($_POST['pass'] ?? ''), admin_pass_hash())) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        redirect(url('admin/'));
    }
    sleep(2); // slows down password guessing
    $error = 'Wrong username or password.';
}

if (is_admin()) {
    redirect(url('admin/'));
}

admin_head('Login');
?>
<form class="box login" method="post">
  <img src="<?= url('images/logo.webp') ?>" width="120" height="80" alt="Royal X Casino">
  <h1>Blog Admin</h1>
  <p class="sub">Log in to manage posts, comments and media.</p>
<?php if ($error): ?><p class="msg msg-err"><?= $error ?></p><?php endif ?>
  <?= csrf_field() ?>
  <label>Username <input name="user" autocomplete="username" required autofocus></label>
  <label>Password <input name="pass" type="password" autocomplete="current-password" required></label>
  <button class="btn">Log In</button>
  <a class="back" href="<?= url() ?>">&larr; Back to website</a>
</form>
<?php admin_foot();
