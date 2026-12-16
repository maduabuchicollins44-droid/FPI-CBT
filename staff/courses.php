<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
$u = require_login(array('lecturer', 'exam_officer', 'ict_admin'));
$mgr = is_manager($u);

if (is_post() && $mgr) {
    $action = post('action');
    if ($action === 'add_course') {
        $code = strtoupper(preg_replace('/\s+/', ' ', post('code')));
        $title = post('title');
        if ($code === '' || $title === '' || post('department') === '') {
            flash('Enter the course code, title and department.', 'error');
        } elseif (q1('SELECT id FROM courses WHERE code = ?', array($code))) {
            flash('A course with that code already exists.', 'error');
        } else {
            $lec = (int) post('lecturer_id');
            ex('INSERT INTO courses (code, title, department_id, level, semester, lecturer_id) VALUES (?,?,?,?,?,?)',
                array($code, $title, dept_id_by_name(post('department')), strtoupper(post('level')), post('semester'), $lec > 0 ? $lec : null));
            audit('course_added', $code);
            flash('Course added.', 'ok');
        }
    } elseif ($action === 'assign') {
        $lec = (int) post('lecturer_id');
        ex('UPDATE courses SET lecturer_id = ? WHERE id = ?', array($lec > 0 ? $lec : null, (int) post('course_id')));
        audit('course_assigned', 'course ' . (int) post('course_id') . ' to ' . $lec);
        flash('Lecturer updated.', 'ok');
    }
    redirect('staff/courses.php');
}

if ($mgr) {
    $courses = q('SELECT c.*, d.name AS dept_name, l.full_name AS lecturer_name,
                         (SELECT COUNT(*) FROM questions q WHERE q.course_id = c.id) AS qcount
                  FROM courses c LEFT JOIN departments d ON d.id = c.department_id LEFT JOIN users l ON l.id = c.lecturer_id
                  ORDER BY c.code');
} else {
    $courses = q('SELECT c.*, d.name AS dept_name, l.full_name AS lecturer_name,
                         (SELECT COUNT(*) FROM questions q WHERE q.course_id = c.id) AS qcount
                  FROM courses c LEFT JOIN departments d ON d.id = c.department_id LEFT JOIN users l ON l.id = c.lecturer_id
                  WHERE c.lecturer_id = ? ORDER BY c.code', array($u['id']));
}
$lecturers = q('SELECT id, full_name, reg_no FROM users WHERE role = ? AND status = ? ORDER BY full_name', array('lecturer', 'active'));
foreach ($lecturers as &$l) {
    $l['label'] = $l['full_name'] . ' (' . $l['reg_no'] . ')';
}
unset($l);
$depts = q('SELECT name FROM departments ORDER BY name');
page_header('Courses and Questions');
?>
<h1>Courses and Question Bank</h1>
<?php if ($mgr) { ?>
<div class="card"><b>Add a course</b>
<form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="add_course">
  <div class="row3">
    <div><label>Course code</label><input type="text" name="code" placeholder="CSC 211" required></div>
    <div><label>Course title</label><input type="text" name="title" required></div>
    <div><label>Lecturer</label><select name="lecturer_id"><option value="0">- not assigned -</option><?php echo opts($lecturers, 'id', 'label'); ?></select></div>
    <div><label>Department</label><input type="text" name="department" list="dl" required><datalist id="dl"><?php foreach ($depts as $d) { echo '<option value="' . h($d['name']) . '">'; } ?></datalist></div>
    <div><label>Level</label><input type="text" name="level" placeholder="ND1"></div>
    <div><label>Semester</label><input type="text" name="semester" placeholder="First"></div>
  </div>
  <p><button type="submit">Add course</button></p>
</form></div>
<?php } ?>
<?php if (!$courses) { echo '<div class="card">No course is assigned to you yet. Ask the Admin to assign your courses.</div>'; } else { ?>
<div class="tablewrap"><table>
<tr><th>Code</th><th>Title</th><th>Dept / Level</th><th>Lecturer</th><th>Questions</th><th>Actions</th></tr>
<?php foreach ($courses as $c) { ?>
<tr>
  <td><b><?php echo h($c['code']); ?></b></td><td><?php echo h($c['title']); ?></td>
  <td><?php echo h(trim(($c['dept_name'] ?: '') . ' ' . ($c['level'] ?: ''))); ?></td>
  <td><?php if ($mgr) { ?>
    <form method="post" class="inline"><?php echo csrf_field(); ?><input type="hidden" name="action" value="assign"><input type="hidden" name="course_id" value="<?php echo (int) $c['id']; ?>">
      <select name="lecturer_id" style="width:auto" onchange="this.form.submit()"><option value="0">- none -</option><?php echo opts($lecturers, 'id', 'label', $c['lecturer_id']); ?></select></form>
    <?php } else { echo h($c['lecturer_name']); } ?></td>
  <td><?php echo (int) $c['qcount']; ?></td>
  <td style="white-space:nowrap">
    <?php if ($u['role'] === 'lecturer') { ?>
    <a class="btn small" href="<?php echo h(url('staff/questions.php?course=' . (int) $c['id'])); ?>">Questions</a>
    <a class="btn small light" href="<?php echo h(url('staff/question_import.php?course=' . (int) $c['id'])); ?>">Import</a>
    <a class="btn small gold" href="<?php echo h(url('staff/exam_form.php?course=' . (int) $c['id'])); ?>">New test</a>
    <?php } else { echo '<span class="small muted">Questions are set by the lecturer</span>'; } ?>
  </td>
</tr>
<?php } ?>
</table></div>
<?php } ?>
<?php page_footer(); ?>
