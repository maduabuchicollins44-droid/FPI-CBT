<?php
require_once __DIR__ . '/includes/bootstrap.php';
$ready = false;
try {
    $ready = db_table_exists('users');
} catch (Exception $e) {
    $ready = false;
}
if (!$ready) {
    redirect('install.php');
}
$u = current_user();
redirect($u ? home_for($u) : 'login.php');
