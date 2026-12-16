<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = current_user();
if ($u && is_post()) {
    audit('logout');
    ex('UPDATE users SET active_token = NULL WHERE id = ?', array($u['id']));
}
unset($_SESSION['uid'], $_SESSION['token'], $_SESSION['last_seen']);
flash('You have been logged out.', 'ok');
redirect('login.php');
