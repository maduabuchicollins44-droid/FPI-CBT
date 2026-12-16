<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer', 'exam_officer', 'ict_admin'));
$mgr = is_manager($u);

if (is_post()) {
    if ($u['role'] !== 'lecturer') {
        abort_page(403, 'Only the course lecturer can publish or change a test.');
    }
    $exam = get_exam_for($u, (int) post('exam_id'));
    $action = post('action');
    if ($action === 'publish') {
        $have = questions_available((int) $exam['course_id']);
        $batches = q1('SELECT COUNT(*) AS n FROM exam_batches WHERE exam_id = ?', array($exam['id']));
        if ($have < (int) $exam['total_questions']) {
            flash('Cannot publish: the test needs ' . (int) $exam['total_questions'] . ' questions but the bank has ' . $have . '.', 'error');
        } elseif ((int) $batches['n'] === 0) {
            flash('Cannot publish yet: schedule at least one batch first (Admin or the course lecturer).', 'error');
        } else {
            ex('UPDATE exams SET status = ? WHERE id = ?', array('published', $exam['id']));
            audit('exam_published', $exam['title']);
            flash('Test published. Candidates can now see it on their dashboard.', 'ok');
        }
    } elseif ($action === 'draft') {
        ex('UPDATE exams SET status = ? WHERE id = ?', array('draft', $exam['id']));
        audit('exam_unpublished', $exam['title']);
        flash('Test moved back to draft.', 'ok');
    } elseif ($action === 'close') {
        ex('UPDATE exams SET status = ? WHERE id = ?', array('closed', $exam['id']));
        audit('exam_closed', $exam['title']);
        flash('Test closed.', 'ok');
    } elseif ($action === 'delete') {
        $used = q1('SELECT COUNT(*) AS n FROM attempts WHERE exam_id = ?', array($exam['id']));
        if ((int) $used['n'] > 0) {
            flash('This test has attempts and cannot be deleted. Close it instead.', 'error');
        } else {
            ex('DELETE FROM exams WHERE id = ?', array($exam['id']));
            audit('exam_deleted', $exam['title']);
            flash('Test deleted.', 'ok');
        }
    }
    redirect('staff/exams.php');
}

$sql = 'SELECT e.*, c.code AS course_code, c.title AS course_title,
               (SELECT COUNT(*) FROM exam_batches b WHERE b.exam_id = e.id) AS nbatches,
               (SELECT COUNT(*) FROM attempts a WHERE a.exam_id = e.id) AS nattempts,
               (SELECT COUNT(*) FROM questions q WHERE q.course_id = e.course_id) AS nquestions
        FROM exams e JOIN courses c ON c.id = e.course_id';
if ($mgr) {
    $exams = q($sql . ' ORDER BY e.id DESC');
} else {
    $exams = q($sql . ' WHERE c.lecturer_id = ? ORDER BY e.id DESC', array($u['id']));
}
page_header('Tests');
?>
<h1>Tests</h1>
<?php if ($u['role'] === 'lecturer') { ?><p><a class="btn small" href="<?php echo h(url('staff/exam_form.php')); ?>">+ Create test</a></p>
<?php } else { ?><p class="muted small">You can see every test and its results. Only the course lecturer creates, publishes and schedules a test.</p><?php } ?>
<?php if (!$exams) { echo '<div class="card">No tests yet.</div>'; } else { ?>
<div class="tablewrap"><table>
<tr><th>Course</th><th>Test</th><th>Setup</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($exams as $e) {
    $enough = (int) $e['nquestions'] >= (int) $e['total_questions']; ?>
<tr>
  <td><b><?php echo h($e['course_code']); ?></b><br><small><?php echo h($e['course_title']); ?></small></td>
  <td><?php echo h($e['title']); ?><br><span class="pill"><?php echo h($e['exam_type'] === 'practice' ? 'Practice' : 'Test'); ?></span> <small class="muted"><?php echo h($e['session_name']); ?></small></td>
  <td class="small"><?php echo (int) $e['duration_min']; ?> min &middot; <?php echo (int) $e['total_questions']; ?> questions &middot; <b><?php echo h(num((float) $e['marks_per_question'] * (int) $e['total_questions'], 2)); ?></b> marks<br>
    Bank: <span style="color:<?php echo $enough ? '#2e7d32' : '#B3261E'; ?>"><b><?php echo (int) $e['nquestions']; ?></b></span> &middot; Batches: <b><?php echo (int) $e['nbatches']; ?></b> &middot; Attempts: <b><?php echo (int) $e['nattempts']; ?></b><br>
    Score: <?php echo $e['show_score'] ? 'shown immediately' : 'released by lecturer'; ?></td>
  <td><span class="tag <?php echo $e['status'] === 'published' ? 'open' : ($e['status'] === 'closed' ? 'closed' : 'soon'); ?>"><?php echo h($e['status']); ?></span></td>
  <td style="white-space:nowrap" class="actions">
    <?php if ($u['role'] === 'lecturer') { ?>
    <?php if ((int) $e['nattempts'] === 0) { echo '<a class="btn small light" href="' . h(url('staff/exam_form.php?id=' . (int) $e['id'])) . '">Edit</a> '; } ?>
    <a class="btn small light" href="<?php echo h(url('staff/batches.php?exam=' . (int) $e['id'])); ?>">Batches</a>
    <a class="btn small light" href="<?php echo h(url('staff/attempts.php?exam=' . (int) $e['id'])); ?>">Sessions</a>
    <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="exam_id" value="<?php echo (int) $e['id']; ?>">
      <?php if ($e['status'] !== 'published') { ?><button class="small gold" name="action" value="publish" type="submit" style="background:#F2B705;color:#1B1A42">Publish</button>
      <?php } else { ?><button class="small light" name="action" value="draft" type="submit">Unpublish</button> <button class="small" name="action" value="close" type="submit">Close</button><?php } ?>
      <?php if ((int) $e['nattempts'] === 0) { ?><button class="small red" name="action" value="delete" type="submit" onclick="return confirm('Delete this test?')">Delete</button><?php } ?>
    </form>
    <?php } ?>
    <a class="btn small light" href="<?php echo h(url('staff/results.php?exam=' . (int) $e['id'])); ?>">Results</a>
  </td>
</tr>
<?php } ?>
</table></div>
<?php } ?>
<?php page_footer(); ?>
