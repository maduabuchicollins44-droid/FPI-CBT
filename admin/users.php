<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/xlsx.php';
$u = require_login(array('exam_officer', 'ict_admin'));
global $ROLE_LABELS;

function creatable_roles($u) {
    return array('student', 'lecturer', 'ict_admin');
}

// Returns an error text or null
function create_user($u, $regNo, $name, $role, $dept, $level, $email, $password = '') {
    $regNo = strtoupper(trim($regNo));
    if ($regNo === '' || trim($name) === '') {
        return 'missing number or name';
    }
    if (!in_array($role, creatable_roles($u), true)) {
        return "you cannot create role '" . $role . "'";
    }
    if (q1('SELECT id FROM users WHERE reg_no = ?', array($regNo))) {
        return 'already exists';
    }
    $pw = $password !== '' ? $password : cfg('default_password');
    ex('INSERT INTO users (reg_no, full_name, email, password_hash, role, department_id, level, must_change_password, created_at) VALUES (?,?,?,?,?,?,?,1,?)',
        array($regNo, trim($name), trim($email), password_hash($pw, PASSWORD_DEFAULT), $role, dept_id_by_name($dept), strtoupper(trim($level)), now_str()));
    return null;
}

if (get_str('template') === '1') {
    send_csv('users_template.csv', array(
        array('reg_no', 'full_name', 'role', 'department', 'level', 'email', 'password'),
        array('FPI/ND/CST/24/101', 'ADAMU Musa', 'student', 'Computer Science', 'ND1', '', ''),
        array('FPI/STAFF/050', 'OJO Adewale', 'lecturer', 'Computer Science', '', '', ''),
    ));
}

if (is_post()) {
    $action = post('action');
    if ($action === 'add') {
        $err = create_user($u, post('reg_no'), post('full_name'), post('role', 'student'), post('department'), post('level'), post('email'));
        if ($err) {
            flash('User not added: ' . $err . '.', 'error');
        } else {
            audit('user_added', strtoupper(post('reg_no')));
            flash('User added. They must change the default password at first login.', 'ok');
        }
    } elseif ($action === 'upload') {
        list($rows, $err) = read_table_upload(isset($_FILES['file']) ? $_FILES['file'] : array());
        if ($err) {
            flash($err, 'error');
        } else {
            $added = 0;
            $problems = array();
            foreach ($rows as $i => $r) {
                $role = strtolower(isset($r['role']) && $r['role'] !== '' ? $r['role'] : 'student');
                $e = create_user($u, isset($r['reg_no']) ? $r['reg_no'] : '', isset($r['full_name']) ? $r['full_name'] : '', $role,
                    isset($r['department']) ? $r['department'] : '', isset($r['level']) ? $r['level'] : '',
                    isset($r['email']) ? $r['email'] : '', isset($r['password']) ? $r['password'] : '');
                if ($e) {
                    $problems[] = 'Row ' . ($i + 2) . ' (' . (isset($r['reg_no']) ? $r['reg_no'] : '?') . '): ' . $e;
                } else {
                    $added++;
                }
            }
            audit('users_uploaded', 'added ' . $added . ', skipped ' . count($problems));
            flash($added . ' user(s) added, ' . count($problems) . ' skipped.', $added ? 'ok' : 'warn');
            foreach (array_slice($problems, 0, 8) as $p) {
                flash($p, 'warn');
            }
        }
    } elseif ($action === 'reset' || $action === 'toggle') {
        $t = q1('SELECT * FROM users WHERE id = ?', array((int) post('user_id')));
        if (!$t) {
            flash('User not found.', 'error');
        } elseif (in_array($t['role'], array('ict_admin', 'exam_officer'), true) && $u['role'] !== 'ict_admin') {
            flash('Only an Admin can change that account.', 'error');
        } elseif ($action === 'reset') {
            ex('UPDATE users SET password_hash = ?, must_change_password = 1, failed_attempts = 0, locked_until = NULL, active_token = NULL WHERE id = ?',
                array(password_hash(cfg('default_password'), PASSWORD_DEFAULT), $t['id']));
            audit('password_reset', $t['reg_no']);
            flash('Password for ' . $t['reg_no'] . ' reset to the default password.', 'ok');
        } elseif ((int) $t['id'] === (int) $u['id']) {
            flash('You cannot disable your own account.', 'error');
        } else {
            $new = $t['status'] === 'active' ? 'disabled' : 'active';
            ex('UPDATE users SET status = ?, active_token = NULL WHERE id = ?', array($new, $t['id']));
            audit('user_' . $new, $t['reg_no']);
            flash($t['reg_no'] . ' is now ' . $new . '.', 'ok');
        }
    }
    redirect('admin/users.php');
}

$search = get_str('q');
$role = get_str('role');
$sql = 'SELECT u.*, d.name AS dept FROM users u LEFT JOIN departments d ON d.id = u.department_id WHERE 1 = 1';
$params = array();
if ($search !== '') {
    $sql .= ' AND (u.reg_no LIKE ? OR u.full_name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if (isset($ROLE_LABELS[$role])) {
    $sql .= ' AND u.role = ?';
    $params[] = $role;
}
$users = q($sql . ' ORDER BY u.role, u.reg_no LIMIT 300', $params);
$depts = q('SELECT name FROM departments ORDER BY name');
page_header('Users');
?>
<h1>User Management</h1>
<div class="card"><b>Add one user</b>
<form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="add">
  <div class="row2">
    <div><label>Registration / Staff No.</label><input type="text" name="reg_no" required></div>
    <div><label>Full name (SURNAME Othernames)</label><input type="text" name="full_name" required></div>
    <div><label>Role</label><select name="role"><?php foreach (creatable_roles($u) as $r) { echo '<option value="' . h($r) . '">' . h($ROLE_LABELS[$r]) . '</option>'; } ?></select></div>
    <div><label>Department</label><input type="text" name="department" list="dl"><datalist id="dl"><?php foreach ($depts as $d) { echo '<option value="' . h($d['name']) . '">'; } ?></datalist></div>
    <div><label>Level (ND1, ND2, HND1...)</label><input type="text" name="level"></div>
    <div><label>Email (optional)</label><input type="email" name="email"></div>
  </div>
  <p><button type="submit">Add user</button> <small>Default password: <b><?php echo h(cfg('default_password')); ?></b> (must be changed at first login)</small></p>
</form></div>

<div class="card"><b>Bulk upload (Excel .xlsx or .csv)</b><br>
<small>Columns: reg_no, full_name, role, department, level, email, password (optional). <a href="<?php echo h(url('admin/users.php?template=1')); ?>">Download template</a></small>
<form method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?><input type="hidden" name="action" value="upload">
  <input type="file" name="file" accept=".csv,.xlsx" required><p><button type="submit">Upload</button></p></form></div>

<form method="get" class="row2" style="margin-bottom:10px">
  <input type="text" name="q" value="<?php echo h($search); ?>" placeholder="Search number or name">
  <select name="role" onchange="this.form.submit()"><option value="">All roles</option>
  <?php foreach ($ROLE_LABELS as $k => $v) { echo '<option value="' . h($k) . '"' . ($role === $k ? ' selected' : '') . '>' . h($v) . '</option>'; } ?></select>
</form>
<div class="tablewrap"><table>
<tr><th>Number</th><th>Name</th><th>Role</th><th>Dept</th><th>Level</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($users as $r) { ?>
<tr><td><?php echo h($r['reg_no']); ?></td><td><?php echo h($r['full_name']); ?></td><td><?php echo h(role_label($r['role'])); ?></td>
<td><?php echo h($r['dept']); ?></td><td><?php echo h($r['level']); ?></td>
<td><?php echo h($r['status']); echo $r['must_change_password'] ? ' <small>(default pw)</small>' : ''; ?></td>
<td style="white-space:nowrap" class="actions">
  <form method="post" onsubmit="return confirm('Reset password to the default?')"><?php echo csrf_field(); ?><input type="hidden" name="action" value="reset"><input type="hidden" name="user_id" value="<?php echo (int) $r['id']; ?>"><button class="small light" type="submit">Reset pw</button></form>
  <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="user_id" value="<?php echo (int) $r['id']; ?>"><button class="small <?php echo $r['status'] === 'active' ? 'red' : ''; ?>" type="submit"><?php echo $r['status'] === 'active' ? 'Disable' : 'Enable'; ?></button></form>
</td></tr>
<?php } ?>
</table></div>
<?php page_footer(); ?>
