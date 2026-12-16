<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

try {
    if (!db_table_exists('users')) {
        redirect('install.php');
    }
} catch (Exception $e) {
    page_header('Login');
    echo '<h1>Database problem</h1><div class="card">' . h($e->getMessage()) . '<br>Open <a href="' . h(url('check.php')) . '">check.php</a> to see what is wrong.</div>';
    page_footer();
    exit;
}

$u = current_user();
if ($u) {
    redirect(home_for($u));
}

if (is_post()) {
    $reg = strtoupper(post('reg_no'));
    $pw = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $user = q1('SELECT * FROM users WHERE reg_no = ?', array($reg));
    $generic = 'Wrong registration/staff number or password.';
    if (!$user) {
        audit('login_failed', 'unknown id ' . $reg, 0);
        flash($generic, 'error');
    } elseif ($user['status'] !== 'active') {
        flash('This account is disabled. Please contact the ICT unit.', 'error');
    } elseif ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
        flash('Account locked after too many wrong attempts. Try again after ' . date('h:i A', strtotime($user['locked_until'])) . '.', 'error');
    } elseif (!password_verify($pw, $user['password_hash'])) {
        $attempts = (int) $user['failed_attempts'] + 1;
        $locked = null;
        if ($attempts >= (int) cfg('max_failed_logins', 5)) {
            $locked = date('Y-m-d H:i:s', time() + (int) cfg('lock_minutes', 15) * 60);
            $attempts = 0;
        }
        ex('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?', array($attempts, $locked, $user['id']));
        audit('login_failed', $reg, (int) $user['id']);
        flash($generic, 'error');
    } else {
        if ($user['role'] === 'exam_officer') {
            ex('UPDATE users SET role = ? WHERE id = ?', array('ict_admin', $user['id']));
        }
        $token = bin2hex(random_bytes(16));
        ex('UPDATE users SET failed_attempts = 0, locked_until = NULL, active_token = ? WHERE id = ?', array($token, $user['id']));
        $csrf = isset($_SESSION['csrf']) ? $_SESSION['csrf'] : null;
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $user['id'];
        $_SESSION['token'] = $token;
        $_SESSION['last_seen'] = time();
        if ($csrf) {
            $_SESSION['csrf'] = $csrf;
        }
        audit('login', '', (int) $user['id']);
        if ($user['must_change_password']) {
            redirect('change_password.php');
        }
        $next = isset($_GET['next']) ? (string) $_GET['next'] : '';
        if ($next !== '' && $next[0] === '/' && substr($next, 0, 2) !== '//' && strpos($next, "\n") === false) {
            redirect($next);
        }
        redirect(home_for($user));
    }
    redirect('login.php' . (isset($_GET['next']) ? '?next=' . urlencode($_GET['next']) : ''));
}

$logoFile = file_exists(ROOT . '/assets/img/logo.png') ? 'assets/img/logo.png' : 'assets/img/logo.svg';
page_header('Login');
?>
<div class="login-wrap">
  <div class="login-logo"><img src="<?php echo h(url($logoFile)); ?>" alt="logo"></div>
  <h1 style="text-align:center">Student / Staff Login</h1>
  <div class="card" style="background:#fff">
    <form method="post">
      <?php echo csrf_field(); ?>
      <label for="reg_no">Registration / Staff Number</label>
      <input id="reg_no" name="reg_no" type="text" placeholder="e.g. FPI/ND/CST/24/001" autocomplete="username" autocapitalize="characters" required autofocus>
      <label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <p><button type="submit" style="width:100%">LOG IN</button></p>
    </form>
  </div>
  <div class="notice">Tests are written on the <b>computers in the CBT lab only</b>. On a phone you can log in to view your timetable, instructions and results.</div>
</div>
<?php page_footer(); ?>
