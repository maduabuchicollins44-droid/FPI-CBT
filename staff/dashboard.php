<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer', 'exam_officer', 'ict_admin'));
finalize_expired();
$mgr = is_manager($u);
if ($mgr) {
    $c = array(
        'Students' => q1('SELECT COUNT(*) AS n FROM users WHERE role = ?', array('student')),
        'Lecturers' => q1('SELECT COUNT(*) AS n FROM users WHERE role = ?', array('lecturer')),
        'Courses' => q1('SELECT COUNT(*) AS n FROM courses'),
        'Tests' => q1('SELECT COUNT(*) AS n FROM exams'),
        'Batches' => q1('SELECT COUNT(*) AS n FROM exam_batches'),
    );
    $held = q1('SELECT COUNT(*) AS n FROM attempts WHERE status = ?', array('marked'));
} else {
    $c = array(
        'My courses' => q1('SELECT COUNT(*) AS n FROM courses WHERE lecturer_id = ?', array($u['id'])),
        'Questions' => q1('SELECT COUNT(*) AS n FROM questions q JOIN courses c ON c.id = q.course_id WHERE c.lecturer_id = ?', array($u['id'])),
        'My tests' => q1('SELECT COUNT(*) AS n FROM exams e JOIN courses c ON c.id = e.course_id WHERE c.lecturer_id = ?', array($u['id'])),
    );
    $held = q1('SELECT COUNT(*) AS n FROM attempts a JOIN exams e ON e.id = a.exam_id JOIN courses c ON c.id = e.course_id WHERE a.status = ? AND c.lecturer_id = ?', array('marked', $u['id']));
}
page_header('Dashboard');
global $ROLE_LABELS;
?>
<h1><?php echo h(role_label($u['role'])); ?> Dashboard</h1>
<div class="cards">
<?php foreach ($c as $label => $row) { echo '<div class="stat"><b>' . (int) $row['n'] . '</b>' . h($label) . '</div>'; } ?>
</div>
<?php if ((int) $held['n'] > 0 && $u['role'] === 'lecturer') { ?>
<div class="notice"><b><?php echo (int) $held['n']; ?></b> marked result(s) are waiting to be released to students. Open <a href="<?php echo h(url('staff/results.php')); ?>">Results</a> and press <b>Release results</b>.</div>
<?php } ?>
<div class="card">
  <b>What would you like to do?</b>
  <?php if ($u['role'] === 'lecturer') { ?>
  <ul>
    <li><a href="<?php echo h(url('staff/courses.php')); ?>">Courses and questions</a>: add questions one by one or import them from Excel</li>
    <li><a href="<?php echo h(url('staff/exams.php')); ?>">Tests</a>: create a test, publish it, set the batch and add the candidates</li>
    <li><a href="<?php echo h(url('staff/results.php')); ?>">Results</a>: scores by name and registration number, release them, download Excel / CSV, print</li>
  </ul>
  <?php } else { ?>
  <ul>
    <li><a href="<?php echo h(url('admin/users.php')); ?>">Users</a>: add students and lecturers, bulk upload from Excel, reset passwords</li>
    <li><a href="<?php echo h(url('staff/courses.php')); ?>">Courses</a>: add courses and assign a lecturer to each</li>
    <li><a href="<?php echo h(url('staff/exams.php')); ?>">Tests</a> and <a href="<?php echo h(url('staff/results.php')); ?>">Results</a>: look only; the lecturer sets and publishes tests</li>
    <li><a href="<?php echo h(url('admin/audit.php')); ?>">Audit log</a>: who did what and when</li>
  </ul>
  <?php } ?>
</div>
<?php page_footer(); ?>
