<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$u = require_login();
if (is_post()) {
    $old = isset($_POST['old_password']) ? (string) $_POST['old_password'] : '';
    $new = isset($_POST['new_password']) ? (string) $_POST['new_password'] : '';
    $again = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';
    if (!password_verify($old, $u['password_hash'])) {
        flash('Your current password is not correct.', 'error');
    } elseif (strlen($new) < 8) {
        flash('The new password must be at least 8 characters.', 'error');
    } elseif ($new !== $again) {
        flash('The two new passwords do not match.', 'error');
    } elseif ($new === $old) {
        flash('Choose a password different from the old one.', 'error');
    } else {
        ex('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', array(password_hash($new, PASSWORD_DEFAULT), $u['id']));
        audit('password_changed');
        flash('Password changed.', 'ok');
        redirect(home_for($u));
    }
    redirect('change_password.php');
}
page_header('Change password');
?>
<h1>Change Password</h1>
<?php if ($u['must_change_password']) { echo '<div class="notice">You are using the default password. Please choose a new one to continue.</div>'; } ?>
<div class="card" style="max-width:440px">
<form method="post">
  <?php echo csrf_field(); ?>
  <label>Current password</label><input type="password" name="old_password" required>
  <label>New password (at least 8 characters)</label><input type="password" name="new_password" required minlength="8">
  <label>Confirm new password</label><input type="password" name="confirm_password" required minlength="8">
  <p><button type="submit">Save password</button></p>
</form>
</div>
<?php page_footer(); ?>
