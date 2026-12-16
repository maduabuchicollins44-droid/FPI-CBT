<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('student'));
finalize_expired((int) $u['id']);

list($allowed, $reason) = exam_actions_allowed();
if (!$allowed) {
    flash($reason, 'error');
    redirect('student/dashboard.php');
}
$batchId = get_int('batch');
$b = candidate_batch($batchId, (int) $u['id']);
if (!$b || $b['exam_status'] !== 'published') {
    flash('That test is not available to you.', 'error');
    redirect('student/dashboard.php');
}
$att = q1('SELECT id, status FROM attempts WHERE exam_id = ? AND user_id = ?', array($b['exam_id'], $u['id']));
$now = time();
if ($now < strtotime($b['start_time'])) {
    flash('This test has not opened yet. It opens ' . fmt_dt($b['start_time']) . '.', 'warn');
    redirect('student/dashboard.php');
}
if ($now > strtotime($b['end_time']) && !($att && $att['status'] === 'in_progress')) {
    flash('The time window for this test has closed.', 'error');
    redirect('student/dashboard.php');
}
$resume = $att && $att['status'] === 'in_progress';
$finished = $att && $att['status'] !== 'in_progress';
if ($finished && $b['exam_type'] !== 'practice') {
    flash('You have already submitted this test.', 'warn');
    redirect('student/dashboard.php');
}
$avail = questions_available((int) q1('SELECT course_id AS c FROM exams WHERE id = ?', array($b['exam_id']))['c']);
$nq = min((int) $b['total_questions'], $avail);

page_header('Test instructions');
?>
<h1>Test Instructions</h1>
<div class="card">
  <table style="width:auto">
    <tr><td class="muted">Candidate</td><td><b><?php echo h($u['full_name']); ?></b></td></tr>
    <tr><td class="muted">Reg. number</td><td><b><?php echo h($u['reg_no']); ?></b></td></tr>
    <tr><td class="muted">Course</td><td><?php echo h($b['course_code'] . ' - ' . $b['course_title']); ?></td></tr>
    <tr><td class="muted">Test</td><td><?php echo h($b['title']); ?><?php if ($b['exam_type'] === 'practice') { echo ' <span class="pill">Practice</span>'; } ?></td></tr>
    <tr><td class="muted">Questions</td><td><?php echo (int) $nq; ?></td></tr>
    <tr><td class="muted">Time allowed</td><td><?php echo (int) $b['duration_min']; ?> minutes</td></tr>
    <tr><td class="muted">Total marks</td><td><?php echo h(num($nq * (float) $b['marks_per_question'], 2)); ?></td></tr>
  </table>
</div>
<div class="card">
  <b>Rules</b>
  <ol>
    <li>The timer starts the moment you press <b>Start</b> and is controlled by the server. Refreshing the page does not add time.</li>
    <li>Choose one answer for each question. Your answer is saved as soon as you click it.</li>
    <li>Use <b>Flag</b> to mark a question to come back to. Use the question numbers on the right to jump around.</li>
    <li>If the power or network fails, log in again and press <b>Resume</b>. Your saved answers are kept, but the clock keeps running.</li>
    <li>When time ends your test is submitted automatically.</li>
    <li>Do not use phones, notes or other devices. Behave as you would in an test hall.</li>
  </ol>
  <?php if (!empty($b['instructions'])) { echo '<p class="qtext"><b>From your lecturer:</b><br>' . h($b['instructions']) . '</p>'; } ?>
</div>
<?php if ($nq < 1) { ?>
  <div class="flash error">This test has no questions yet. Please tell your lecturer.</div>
<?php } elseif ($resume) { ?>
  <form method="post" action="<?php echo h(url('student/start.php')); ?>">
    <?php echo csrf_field(); ?><input type="hidden" name="batch" value="<?php echo (int) $batchId; ?>">
    <button class="btn gold" type="submit">RESUME TEST</button>
  </form>
<?php } else { ?>
  <form method="post" action="<?php echo h(url('student/start.php')); ?>">
    <?php echo csrf_field(); ?><input type="hidden" name="batch" value="<?php echo (int) $batchId; ?>">
    <label style="font-weight:400"><input type="checkbox" name="agree" value="1" required> I have read the rules and I am ready to start.</label>
    <?php if ($finished) { echo '<p class="small muted">Starting again replaces your previous practice attempt.</p>'; } ?>
    <p><button class="btn gold" type="submit">START TEST</button> <a class="btn light" href="<?php echo h(url('student/dashboard.php')); ?>">Cancel</a></p>
  </form>
<?php } ?>
<?php page_footer(); ?>
