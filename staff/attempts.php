<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer'));
$exam = get_exam_for($u, get_int('exam'));
finalize_expired(null, (int) $exam['id']);

if (is_post()) {
    $aid = (int) post('attempt_id');
    $a = q1('SELECT a.id, a.status, a.ends_at, usr.reg_no FROM attempts a JOIN users usr ON usr.id = a.user_id WHERE a.id = ? AND a.exam_id = ?', array($aid, $exam['id']));
    if (!$a) {
        flash('Session not found.', 'error');
    } else {
        $action = post('action');
        if ($action === 'reset') {
            ex('DELETE FROM attempts WHERE id = ?', array($aid));
            audit('attempt_reset', $a['reg_no'] . ' test ' . $exam['id'] . ' (was ' . $a['status'] . ')');
            flash('Session for ' . $a['reg_no'] . ' was reset. The student can start again.', 'ok');
        } elseif ($action === 'extend' && $a['status'] === 'in_progress') {
            $mins = max(1, min(120, (int) post('minutes')));
            $new = date('Y-m-d H:i:s', max(time(), strtotime($a['ends_at'])) + $mins * 60);
            ex('UPDATE attempts SET ends_at = ? WHERE id = ?', array($new, $aid));
            audit('attempt_extended', $a['reg_no'] . ' +' . $mins . ' min');
            flash('Added ' . $mins . ' minutes for ' . $a['reg_no'] . '.', 'ok');
        } elseif ($action === 'submit' && $a['status'] === 'in_progress') {
            finalize_attempt($aid);
            audit('attempt_force_submitted', $a['reg_no']);
            flash('Submitted for ' . $a['reg_no'] . '.', 'ok');
        }
    }
    redirect('staff/attempts.php?exam=' . (int) $exam['id']);
}
$rows = q('SELECT a.id, a.status, a.started_at, a.ends_at, a.submitted_at, a.score, a.total, a.ip_address, usr.reg_no, usr.full_name
           FROM attempts a JOIN users usr ON usr.id = a.user_id WHERE a.exam_id = ? ORDER BY usr.reg_no', array($exam['id']));
page_header('Test sessions');
?>
<h1>Test sessions <small class="muted">(<?php echo h($exam['course_code'] . ' - ' . $exam['title']); ?>)</small></h1>
<p>Use this page when a student's computer or power failed. <b>Extend</b> adds time to a running session, <b>Submit now</b> ends it, <b>Reset</b> deletes the attempt so the student can start again.
 <a class="btn small light" href="<?php echo h(url('staff/exams.php')); ?>">Back to tests</a></p>
<?php if (!$rows) { echo '<div class="card">No student has started this test yet.</div>'; } else { ?>
<div class="tablewrap"><table>
<tr><th>Reg. number</th><th>Name</th><th>Status</th><th>Started</th><th>Ends / Submitted</th><th>Score</th><th>PC address</th><th>Actions</th></tr>
<?php foreach ($rows as $r) { ?>
<tr><td><?php echo h($r['reg_no']); ?></td><td><?php echo h($r['full_name']); ?></td>
<td><span class="tag <?php echo $r['status'] === 'in_progress' ? 'open' : 'done'; ?>"><?php echo h($r['status']); ?></span></td>
<td><?php echo h(fmt_dt($r['started_at'])); ?></td>
<td><?php echo h(fmt_dt($r['status'] === 'in_progress' ? $r['ends_at'] : $r['submitted_at'])); ?></td>
<td><?php echo $r['score'] !== null ? h(num($r['score']) . '/' . num($r['total'])) : '-'; ?></td>
<td class="small"><?php echo h($r['ip_address']); ?></td>
<td style="white-space:nowrap" class="actions">
<?php if ($r['status'] === 'in_progress') { ?>
  <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="attempt_id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="action" value="extend">
    <input type="number" name="minutes" value="10" min="1" max="120" style="width:70px;display:inline-block;padding:4px"><button class="small" type="submit">Extend</button></form>
  <form method="post" onsubmit="return confirm('Submit this session now?')"><?php echo csrf_field(); ?><input type="hidden" name="attempt_id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="action" value="submit"><button class="small light" type="submit">Submit now</button></form>
<?php } ?>
  <form method="post" onsubmit="return confirm('Delete this attempt so the student can start again? Their answers and score will be lost.')"><?php echo csrf_field(); ?><input type="hidden" name="attempt_id" value="<?php echo (int) $r['id']; ?>"><input type="hidden" name="action" value="reset"><button class="small red" type="submit">Reset</button></form>
</td></tr>
<?php } ?>
</table></div>
<?php } ?>
<?php page_footer(); ?>
