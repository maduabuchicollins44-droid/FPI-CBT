<?php
// Page frame: header, navigation, footer.
function page_header($title = '', $opts = array()) {
    global $ROLE_LABELS;
    $u = current_user();
    $site = cfg('site_name');
    $css = url('assets/css/style.css') . '?v=' . @filemtime(ROOT . '/assets/css/style.css');
    $logoFile = file_exists(ROOT . '/assets/img/logo.png') ? 'assets/img/logo.png' : 'assets/img/logo.svg';
    $minimal = !empty($opts['minimal']);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . h($title ? $title . ' - ' . $site : $site) . '</title>';
    echo '<link rel="stylesheet" href="' . h($css) . '">';
    if (!empty($opts['head'])) {
        echo $opts['head'];
    }
    echo '</head><body' . (!empty($opts['bodyclass']) ? ' class="' . h($opts['bodyclass']) . '"' : '') . '>';
    echo '<div class="topbar"><img src="' . h(url($logoFile)) . '" alt="FPI logo">';
    echo '<div class="brand">' . h($site) . '<small>' . h(cfg('motto')) . '</small></div><div class="spacer"></div>';
    if ($u) {
        echo '<div class="userbox">' . h($u['full_name']) . '<br>' . h($u['reg_no']) . ' &middot; ' . h(role_label($u['role'])) . '</div>';
    }
    echo '</div>';
    if ($u && !$u['must_change_password'] && !$minimal) {
        echo '<div class="nav">';
        if ($u['role'] === 'student') {
            echo '<a href="' . h(url('student/dashboard.php')) . '">Dashboard</a>';
            echo '<a href="' . h(url('student/results.php')) . '">My Results</a>';
        } else {
            echo '<a href="' . h(url('staff/dashboard.php')) . '">Dashboard</a>';
            echo '<a href="' . h(url('staff/courses.php')) . '">' . ($u['role'] === 'lecturer' ? 'Courses &amp; Questions' : 'Courses') . '</a>';
            echo '<a href="' . h(url('staff/exams.php')) . '">Tests</a>';
            echo '<a href="' . h(url('staff/results.php')) . '">Results</a>';
            if (is_manager($u)) {
                echo '<a href="' . h(url('admin/users.php')) . '">Users</a>';
            }
            if ($u['role'] === 'ict_admin') {
                echo '<a href="' . h(url('admin/audit.php')) . '">Audit Log</a>';
            }
        }
        echo '<a href="' . h(url('change_password.php')) . '">Password</a>';
        echo '<form class="inline" method="post" action="' . h(url('logout.php')) . '">' . csrf_field();
        echo '<button class="navbtn" type="submit">Log out</button></form></div>';
    }
    echo '<main>';
    foreach (take_flashes() as $f) {
        echo '<div class="flash ' . h($f[0]) . '">' . h($f[1]) . '</div>';
    }
}

function page_footer($opts = array()) {
    echo '</main><footer>&copy; The Federal Polytechnic, Idah &middot; ' . h(cfg('site_name')) . '</footer>';
    echo '<script src="' . h(url('assets/js/app.js')) . '?v=' . @filemtime(ROOT . '/assets/js/app.js') . '"></script>';
    if (!empty($opts['scripts'])) {
        echo $opts['scripts'];
    }
    echo '</body></html>';
}

// small helper for <select> options
function opts($rows, $valueKey, $labelKey, $selected = null) {
    $out = '';
    foreach ($rows as $r) {
        $sel = ((string) $r[$valueKey] === (string) $selected) ? ' selected' : '';
        $out .= '<option value="' . h($r[$valueKey]) . '"' . $sel . '>' . h($r[$labelKey]) . '</option>';
    }
    return $out;
}
