<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
require_once __DIR__ . '/../includes/xlsx.php';
$u = require_login(array('lecturer'));
$mgr = true;   // only the course lecturer reaches this page
$batch = q1('SELECT * FROM exam_batches WHERE id = ?', array(get_int('batch')));
if (!$batch) {
    abort_page(404, 'Batch not found.');
}
$exam = get_exam_for($u, (int) $batch['exam_id']);
$course = q1('SELECT c.department_id, c.level, d.name AS dept_name FROM courses c LEFT JOIN departments d ON d.id = c.department_id WHERE c.id = ?', array($exam['course_id']));
$courseDept = $course && $course['department_id'] ? (int) $course['department_id'] : 0;

// Adds one student to this batch unless already placed in a batch of the same exam. Returns a message or null.
function add_candidate($batch, $userId, $courseDept) {
    $stu = q1('SELECT id, role, status, department_id FROM users WHERE id = ?', array($userId));
    if (!$stu || $stu['role'] !== 'student' || $stu['status'] !== 'active') {
        return 'not an active student';
    }
    if ($courseDept > 0 && (int) $stu['department_id'] !== $courseDept) {
        return 'not in the department of this course';
    }
    $already = q1('SELECT bc.batch_id FROM batch_candidates bc JOIN exam_batches b ON b.id = bc.batch_id WHERE b.exam_id = ? AND bc.user_id = ?',
        array($batch['exam_id'], $userId));
    if ($already) {
        return ((int) $already['batch_id'] === (int) $batch['id']) ? 'already in this batch' : 'already in another batch of this test';
    }
    if ($batch['capacity']) {
        $n = q1('SELECT COUNT(*) AS n FROM batch_candidates WHERE batch_id = ?', array($batch['id']));
        if ((int) $n['n'] >= (int) $batch['capacity']) {
            return 'batch is full';
        }
    }
    ex('INSERT INTO batch_candidates (batch_id, user_id) VALUES (?,?)', array($batch['id'], $userId));
    return null;
}

if (is_post() && $mgr) {
    $action = post('action');
    $added = 0;
    $problems = array();
    if ($action === 'add_group') {
        $dept = $courseDept > 0 ? $courseDept : (int) post('department_id');
        $level = strtoupper(post('level'));
        $sql = 'SELECT id, reg_no FROM users WHERE role = ? AND status = ?';
        $params = array('student', 'active');
        if ($dept > 0) {
            $sql .= ' AND department_id = ?';
            $params[] = $dept;
        }
        if ($level !== '') {
            $sql .= ' AND level = ?';
            $params[] = $level;
        }
        foreach (q($sql . ' ORDER BY reg_no', $params) as $s) {
            $m = add_candidate($batch, (int) $s['id'], $courseDept);
            if ($m === null) {
                $added++;
            } elseif ($m === 'batch is full') {
                $problems[] = 'Stopped: batch is full.';
                break;
            }
        }
    } elseif ($action === 'add_list') {
        $list = preg_split('/[\s,;]+/', strtoupper((string) (isset($_POST['reg_list']) ? $_POST['reg_list'] : '')));
        foreach ($list as $no) {
            $no = trim($no);
            if ($no === '') {
                continue;
            }
            $s = q1('SELECT id FROM users WHERE reg_no = ?', array($no));
            $m = $s ? add_candidate($batch, (int) $s['id'], $courseDept) : 'not found';
            if ($m === null) {
                $added++;
            } else {
                $problems[] = $no . ': ' . $m;
            }
        }
    } elseif ($action === 'remove') {
        $uid = (int) post('user_id');
        $has = q1('SELECT COUNT(*) AS n FROM attempts WHERE batch_id = ? AND user_id = ?', array($batch['id'], $uid));
        if ((int) $has['n'] > 0) {
            flash('That student has already started this test and cannot be removed.', 'error');
        } else {
            ex('DELETE FROM batch_candidates WHERE batch_id = ? AND user_id = ?', array($batch['id'], $uid));
            flash('Candidate removed.', 'ok');
        }
        redirect('staff/batch_candidates.php?batch=' . (int) $batch['id']);
    }
    audit('candidates_added', 'batch ' . $batch['id'] . ': ' . $added);
    flash($added . ' candidate(s) added.', $added ? 'ok' : 'warn');
    foreach (array_slice($problems, 0, 8) as $p) {
        flash($p, 'warn');
    }
    redirect('staff/batch_candidates.php?batch=' . (int) $batch['id']);
}
$cands = q('SELECT u.id, u.reg_no, u.full_name, u.level, d.name AS dept_name
            FROM batch_candidates bc JOIN users u ON u.id = bc.user_id LEFT JOIN departments d ON d.id = u.department_id
            WHERE bc.batch_id = ? ORDER BY u.reg_no', array($batch['id']));
$depts = q('SELECT id, name FROM departments ORDER BY name');
page_header('Candidates');
?>
<h1>Candidates <small class="muted">(<?php echo h($exam['course_code'] . ' - ' . $exam['title']); ?>)</small></h1>
<p>Venue: <b><?php echo h($batch['venue'] ?: '-'); ?></b> &middot; <?php echo h(fmt_dt($batch['start_time'])); ?> to <?php echo h(fmt_dt($batch['end_time'])); ?>
 &middot; <b><?php echo count($cands); ?></b> candidate(s) <a class="btn small light" href="<?php echo h(url('staff/batches.php?exam=' . (int) $exam['id'])); ?>">Back to batches</a></p>
<?php if ($mgr) { ?>
<div class="row2">
<div class="card"><b>Add a whole group</b>
<form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="add_group">
  <?php if ($courseDept > 0) { echo '<p class="small">Department: <b>' . h($course['dept_name']) . '</b> (only students of the course department can sit this test)</p>'; } else { ?>
  <label>Department</label><select name="department_id"><option value="0">- any -</option><?php echo opts($depts, 'id', 'name'); ?></select>
  <?php } ?>
  <label>Level (e.g. ND1, leave empty for any)</label><input type="text" name="level" value="<?php echo h($course ? $course['level'] : ''); ?>">
  <p><button type="submit">Add students</button></p></form></div>
<div class="card"><b>Add by registration numbers</b>
<form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="add_list">
  <label>One per line (or separated by commas)</label><textarea name="reg_list" rows="4" placeholder="FPI/ND/CST/24/001"></textarea>
  <p><button type="submit">Add</button></p></form></div>
</div>
<?php } ?>
<?php if ($cands) { ?>
<div class="tablewrap"><table>
<tr><th>#</th><th>Reg. number</th><th>Name</th><th>Dept</th><th>Level</th><?php if ($mgr) { echo '<th></th>'; } ?></tr>
<?php foreach ($cands as $i => $c) { ?>
<tr><td><?php echo $i + 1; ?></td><td><?php echo h($c['reg_no']); ?></td><td><?php echo h($c['full_name']); ?></td><td><?php echo h($c['dept_name']); ?></td><td><?php echo h($c['level']); ?></td>
<?php if ($mgr) { ?><td><form method="post" class="inline"><?php echo csrf_field(); ?><input type="hidden" name="action" value="remove"><input type="hidden" name="user_id" value="<?php echo (int) $c['id']; ?>"><button class="small red" type="submit">Remove</button></form></td><?php } ?></tr>
<?php } ?>
</table></div>
<?php } else { echo '<div class="card">No candidates yet.</div>'; } ?>
<?php page_footer(); ?>
