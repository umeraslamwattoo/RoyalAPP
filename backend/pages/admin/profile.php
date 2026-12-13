<?php
require dirname(__DIR__, 2) . '/bootstrap.php';
require APP . '/admin.php';

require_admin();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $new = (string) ($_POST['new'] ?? '');
    if (!password_verify((string) ($_POST['current'] ?? ''), admin_pass_hash())) {
        $error = 'Current password is wrong.';
    } elseif (strlen($new) < 10) {
        $error = 'New password must be at least 10 characters.';
    } elseif ($new !== ($_POST['confirm'] ?? '')) {
        $error = 'The two new passwords do not match.';
    } else {
        save_setting('admin_pass_hash', password_hash($new, PASSWORD_DEFAULT));
        session_regenerate_id(true);
        flash('Password changed.');
        redirect(url('admin/profile.php'));
    }
}

admin_head('Profile', 'profile.php');
?>
<div class="head"><h1>Profile</h1></div>
<?php show_flash() ?>
<?php if ($error): ?><p class="msg msg-err"><?= $error ?></p><?php endif ?>

<form class="box narrow-box" method="post">
  <h2>Change Password</h2>
  <?= csrf_field() ?>
  <p><small>Username: <strong><?= e(ADMIN_USER) ?></strong></small></p>
  <label>Current password <input type="password" name="current" autocomplete="current-password" required></label>
  <label>New password <small>at least 10 characters</small><input type="password" name="new" autocomplete="new-password" minlength="10" required></label>
  <label>Confirm new password <input type="password" name="confirm" autocomplete="new-password" minlength="10" required></label>
  <button class="btn">Update Password</button>
</form>
<?php admin_foot();
