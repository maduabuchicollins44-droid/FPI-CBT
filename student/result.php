<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('student'));
finalize_expired((int) $u['id']);
$a = q1('SELECT a.*, e.title, e.pass_mark, e.exam_type, c.code AS course_code, c.title AS course_title
         FROM attempts a JOIN exams e ON e.id = a.exam_id JOIN courses c ON c.id = e.course_id
         WHERE a.id = ? AND a.user_id = ?', array(get_int('attempt'), $u['id']));
if (!$a) {
    flash('Result not found.', 'error');
    redirect('student/dashboard.php');
}
if ($a['status'] === 'in_progress') {
    redirect('student/exam.php?attempt=' . (int) $a['id']);
}
page_header('Result');
if ($a['status'] === 'published') {
    ?>
    <div class="printhead"><h2><?php echo h(cfg('site_name')); ?></h2></div>
    <div class="score-card">
      <div class="muted">Test submitted successfully</div>
      <h2 style="margin:6px 0"><?php echo h($u['full_name']); ?></h2>
      <div><b><?php echo h($u['reg_no']); ?></b></div>
      <div class="big"><?php echo h(num($a['score'], 2) . ' / ' . num($a['total'], 2)); ?></div>
      <div class="muted">marks</div>
      <table>
        <tr><td class="muted">Course</td><td><?php echo h($a['course_code'] . ' - ' . $a['course_title']); ?></td></tr>
        <tr><td class="muted">Test</td><td><?php echo h($a['title']); ?></td></tr>
        <tr><td class="muted">Submitted</td><td><?php echo h(fmt_dt($a['submitted_at'])); ?></td></tr>
      </table>
    </div>
    <?php
} else {
    ?>
    <div class="score-card">
      <h2 style="margin:6px 0"><?php echo h($u['full_name']); ?></h2>
      <div><b><?php echo h($u['reg_no']); ?></b></div>
      <p>Your test <b><?php echo h($a['course_code'] . ' - ' . $a['title']); ?></b> was submitted successfully.<br>Your score will be released by your lecturer later.</p>
    </div>
    <?php
}
?>
<p style="text-align:center" class="noprint"><a class="btn" href="<?php echo h(url('student/dashboard.php')); ?>">Back to dashboard</a>
<?php if ($a['status'] === 'published') { echo ' <button class="light" type="button" onclick="window.print()">Print slip</button>'; } ?></p>
<?php page_footer(); ?>
