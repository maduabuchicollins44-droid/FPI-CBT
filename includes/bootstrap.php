<?php
// Loaded at the top of every page: settings, session, security helpers, login check.
define('ROOT', dirname(__DIR__));
$GLOBALS['CFG'] = require ROOT . '/config.php';

function cfg($key, $default = null) {
    return array_key_exists($key, $GLOBALS['CFG']) ? $GLOBALS['CFG'][$key] : $default;
}

date_default_timezone_set(cfg('timezone', 'Africa/Lagos'));
if (cfg('debug', true)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require_once ROOT . '/includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('FPICBT');
    session_set_cookie_params(array('lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}

// ------------------------------------------------------------------ basic helpers
function h($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function now_str() {
    return date('Y-m-d H:i:s');
}

function base_url() {
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $cfgBase = cfg('base_url');
    if ($cfgBase !== null) {
        $base = rtrim($cfgBase, '/');
        return $base;
    }
    $root = str_replace('\\', '/', (string) realpath(ROOT));
    $doc = str_replace('\\', '/', (string) realpath(isset($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : ''));
    $base = '';
    if ($doc !== '' && strpos(strtolower($root), strtolower($doc)) === 0) {
        $base = substr($root, strlen($doc));
    }
    $base = rtrim($base, '/');
    return $base;
}

function url($path = '') {
    return base_url() . '/' . ltrim($path, '/');
}

function redirect($to) {
    if (!preg_match('#^https?://#', $to) && substr($to, 0, 1) !== '/') {
        $to = url($to);
    }
    header('Location: ' . $to);
    exit;
}

function flash($msg, $cat = 'ok') {
    $_SESSION['flash'][] = array($cat, $msg);
}

function take_flashes() {
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : array();
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function post($key, $default = '') {
    return isset($_POST[$key]) && !is_array($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
}

function get_str($key, $default = '') {
    return isset($_GET[$key]) && !is_array($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
}

function get_int($key, $default = 0) {
    return isset($_GET[$key]) ? (int) $_GET[$key] : $default;
}

function is_post() {
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
}

function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}

// CSRF check for every POST request (forms send csrf_token; fetch() sends X-CSRF-Token)
if (is_post()) {
    $sent = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : '');
    $have = isset($_SESSION['csrf']) ? $_SESSION['csrf'] : '';
    if ($have === '' || !is_string($sent) || !hash_equals($have, $sent)) {
        if (strpos(isset($_SERVER['HTTP_ACCEPT']) ? $_SERVER['HTTP_ACCEPT'] : '', 'application/json') !== false) {
            json_out(array('ok' => false, 'error' => 'Session expired. Refresh the page.'), 400);
        }
        http_response_code(400);
        echo '<p style="font-family:sans-serif;padding:20px">Your form expired. Go back, refresh the page and try again.</p>';
        exit;
    }
}

// ------------------------------------------------------------------ network checks
function client_ip() {
    if (cfg('trust_proxy') && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
}

function is_mobile() {
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    return (bool) preg_match('/Android|iPhone|iPad|iPod|Mobile|Opera Mini|IEMobile/i', $ua);
}

function ip_in_cidr($ip, $cidr) {
    if (strpos($cidr, '/') === false) {
        $cidr .= (strpos($cidr, ':') !== false) ? '/128' : '/32';
    }
    list($net, $bits) = explode('/', $cidr, 2);
    $ipb = @inet_pton($ip);
    $netb = @inet_pton($net);
    if ($ipb === false || $netb === false || strlen($ipb) !== strlen($netb)) {
        return false;
    }
    $bits = (int) $bits;
    $bytes = intdiv($bits, 8);
    $rem = $bits % 8;
    if ($bytes > 0 && substr($ipb, 0, $bytes) !== substr($netb, 0, $bytes)) {
        return false;
    }
    if ($rem > 0) {
        $mask = (0xFF << (8 - $rem)) & 0xFF;
        if ((ord($ipb[$bytes]) & $mask) !== (ord($netb[$bytes]) & $mask)) {
            return false;
        }
    }
    return true;
}

function in_lab_network() {
    $ip = client_ip();
    foreach ((array) cfg('lab_networks', array()) as $net) {
        if (ip_in_cidr($ip, $net)) {
            return true;
        }
    }
    return false;
}

// Exam actions (start, answer, submit) are allowed only on lab computers. Phones are view-only.
function exam_actions_allowed() {
    if (is_mobile()) {
        return array(false, 'Tests cannot be written on a phone. Please use a computer in the test lab.');
    }
    if (cfg('enforce_lab_only') && !in_lab_network()) {
        return array(false, 'Tests can only be started from the computers in the CBT lab.');
    }
    return array(true, '');
}

// ------------------------------------------------------------------ audit + grading + names
function audit($action, $detail = '', $userId = null) {
    if ($userId === null) {
        $u = current_user();
        $userId = $u ? (int) $u['id'] : null;
    }
    try {
        ex('INSERT INTO audit_logs (user_id, action, detail, ip_address, created_at) VALUES (?,?,?,?,?)',
            array($userId, $action, $detail, client_ip(), now_str()));
    } catch (Exception $e) {
        // never break a page because logging failed
    }
}

function grade_for($pct) {
    foreach (cfg('grade_scale') as $row) {
        if ($pct >= $row[0]) {
            return array($row[1], $row[2]);
        }
    }
    return array('F', 'Fail');
}

// "ADAMU Musa Ali" -> surname ADAMU, other names "Musa Ali"
function split_name($full) {
    $full = trim(preg_replace('/\s+/', ' ', (string) $full));
    $pos = strpos($full, ' ');
    if ($pos === false) {
        return array($full, '');
    }
    return array(substr($full, 0, $pos), substr($full, $pos + 1));
}

function fmt_dt($v) {
    if (!$v) {
        return '';
    }
    $t = strtotime($v);
    return $t ? date('D d M Y, h:i A', $t) : $v;
}

function num($v, $d = 1) {
    $s = number_format((float) $v, $d, '.', '');
    if (strpos($s, '.') !== false) {
        $s = rtrim(rtrim($s, '0'), '.');
    }
    return $s === '' ? '0' : $s;
}

function short_text($s, $n) {
    $s = (string) $s;
    if (function_exists('mb_substr')) {
        return mb_substr($s, 0, $n);
    }
    return substr($s, 0, $n);
}

// ------------------------------------------------------------------ login state
// Three roles. (An old 'exam_officer' account is treated as Admin and converted at its next login.)
$ROLE_LABELS = array('student' => 'Student', 'lecturer' => 'Lecturer', 'ict_admin' => 'Admin');

function role_label($role) {
    global $ROLE_LABELS;
    return isset($ROLE_LABELS[$role]) ? $ROLE_LABELS[$role] : 'Admin';
}

function current_user() {
    static $loaded = false, $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    if (empty($_SESSION['uid'])) {
        return null;
    }
    try {
        $row = q1('SELECT * FROM users WHERE id = ?', array($_SESSION['uid']));
    } catch (Exception $e) {
        return null;
    }
    $idleOk = true;
    if (!empty($_SESSION['last_seen'])) {
        $idleOk = (time() - (int) $_SESSION['last_seen']) < cfg('idle_timeout_minutes', 30) * 60;
    }
    $tokenOk = $row && isset($_SESSION['token']) && $row['active_token'] === $_SESSION['token'];
    if (!$row || $row['status'] !== 'active' || !$tokenOk) {
        unset($_SESSION['uid'], $_SESSION['token'], $_SESSION['last_seen']);
        flash('You were signed out because this account signed in somewhere else or was disabled.', 'warn');
        return null;
    }
    if (!$idleOk) {
        unset($_SESSION['uid'], $_SESSION['token'], $_SESSION['last_seen']);
        flash('You were signed out after a period of inactivity.', 'warn');
        return null;
    }
    $_SESSION['last_seen'] = time();
    $user = $row;
    return $user;
}

function home_for($user) {
    return $user['role'] === 'student' ? 'student/dashboard.php' : 'staff/dashboard.php';
}

function abort_page($code, $msg) {
    http_response_code($code);
    require_once ROOT . '/includes/layout.php';
    page_header('Error ' . $code);
    echo '<h1>Error ' . (int) $code . '</h1><div class="card">' . h($msg) . '</div>';
    echo '<p><a class="btn" href="' . h(url('index.php')) . '">Back to home</a></p>';
    page_footer();
    exit;
}

function require_login($roles = array()) {
    $u = current_user();
    if (!$u) {
        redirect('login.php?next=' . urlencode(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : ''));
    }
    if ($u['must_change_password'] && basename($_SERVER['SCRIPT_NAME']) !== 'change_password.php') {
        redirect('change_password.php');
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        abort_page(403, 'You do not have permission to open this page.');
    }
    return $u;
}

// ------------------------------------------------------------------ course / exam access
function is_manager($u) {
    return in_array($u['role'], array('exam_officer', 'ict_admin'), true);
}

function get_course_for($u, $courseId) {
    $c = q1('SELECT c.*, d.name AS dept_name FROM courses c LEFT JOIN departments d ON d.id = c.department_id WHERE c.id = ?', array($courseId));
    if (!$c) {
        abort_page(404, 'Course not found.');
    }
    if (!is_manager($u) && (int) $c['lecturer_id'] !== (int) $u['id']) {
        abort_page(403, 'This course is not assigned to you.');
    }
    return $c;
}

function get_exam_for($u, $examId) {
    $e = q1('SELECT e.*, c.code AS course_code, c.title AS course_title, c.lecturer_id FROM exams e JOIN courses c ON c.id = e.course_id WHERE e.id = ?', array($examId));
    if (!$e) {
        abort_page(404, 'Test not found.');
    }
    if (!is_manager($u) && (int) $e['lecturer_id'] !== (int) $u['id']) {
        abort_page(403, 'This test belongs to a course that is not assigned to you.');
    }
    return $e;
}

function dept_id_by_name($name) {
    $name = trim($name);
    if ($name === '') {
        return null;
    }
    $row = q1('SELECT id FROM departments WHERE LOWER(name) = LOWER(?)', array($name));
    if ($row) {
        return (int) $row['id'];
    }
    return ex('INSERT INTO departments (name) VALUES (?)', array($name));
}
