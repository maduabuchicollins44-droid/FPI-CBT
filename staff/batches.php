<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer'));
$mgr = true;   // only the course lecturer reaches this page
$exam = get_exam_for($u, get_int('exam'));

function parse_local_dt($v) {            // from <input type="datetime-local">
    $t = strtotime(str_replace('T', ' ', $v));
    return $t ? date('Y-m-d H:i:s', $t) : null;
}

if (is_post() && $mgr) {
    $action = post('action');
    if ($action === 'add') {
        $start = parse_local_dt(post('start_time'));
        $end = parse_local_dt(post('end_time'));
        $cap = (int) post('capacity');
        if (!$start || !$end || strtotime($end) <= strtotime($start)) {
            flash('Enter a valid start and a later end time.', 'error');
        } else {
            ex('INSERT INTO exam_batches (exam_id, venue, start_time, end_time, capacity) VALUES (?,?,?,?,?)',
                array($exam['id'], post('venue'), $start, $end, $cap > 0 ? $cap : null));
            audit('batch_added', $exam['title'] . ' ' . $start);
            flash('Batch added. Now add the candidates.', 'ok');
        }
    } elseif ($action === 'delete') {
        $bid = (int) post('batch_id');
        $used = q1('SELECT COUNT(*) AS n FROM attempts WHERE batch_id = ?', array($bid));
        if ((int) $used['n'] > 0) {
            flash('This batch already has test attempts and cannot be deleted.', 'error');
        } else {
            ex('DELETE FROM exam_batches WHERE id = ? AND exam_id = ?', array($bid, $exam['id']));
            audit('batch_deleted', 'batch ' . $bid);
            flash('Batch deleted.', 'ok');
        }
    }
    redirect('staff/batches.php?exam=' . (int) $exam['id']);
}
$batches = q('SELECT b.*, (SELECT COUNT(*) FROM batch_candidates bc WHERE bc.batch_id = b.id) AS ncand,
                     (SELECT COUNT(*) FROM attempts a WHERE a.batch_id = b.id) AS natt
              FROM exam_batches b WHERE b.exam_id = ? ORDER BY b.start_time', array($exam['id']));
page_header('Batches');
?>
<h1>Batches <small class="muted">(<?php echo h($exam['course_code'] . ' - ' . $exam['title']); ?>)</small></h1>
<p><a class="btn small light" href="<?php echo h(url('staff/exams.php')); ?>">Back to tests</a></p>
<?php if ($mgr) { ?>
<div class="card"><b>Add a batch (venue and time slot)</b>
<form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="add">
  <div class="row2">
    <div><label>Venue</label><input type="text" name="venue" placeholder="CBT Lab A"></div>
    <div><label>Capacity (optional)</label><input type="number" name="capacity" min="1"></div>
    <div><label>Opens</label><input type="datetime-local" name="start_time" required></div>
    <div><label>Closes (last time to start)</label><input type="datetime-local" name="end_time" required></div>
  </div>
  <p><button type="submit">Add batch</button></p>
</form></div>
<?php } else { echo '<div class="notice">Batches and candidates are set by the course lecturer.</div>'; } ?>
<?php if (!$batches) { echo '<div class="card">No batch yet.</div>'; } else { ?>
<div class="tablewrap"><table>
<tr><th>Venue</th><th>Opens</th><th>Closes</th><th>Capacity</th><th>Candidates</th><th>Attempts</th><th>Actions</th></tr>
<?php foreach ($batches as $b) { ?>
<tr><td><?php echo h($b['venue'] ?: '-'); ?></td><td><?php echo h(fmt_dt($b['start_time'])); ?></td><td><?php echo h(fmt_dt($b['end_time'])); ?></td>
<td><?php echo $b['capacity'] ? (int) $b['capacity'] : '-'; ?></td><td><b><?php echo (int) $b['ncand']; ?></b></td><td><?php echo (int) $b['natt']; ?></td>
<td style="white-space:nowrap" class="actions">
  <a class="btn small" href="<?php echo h(url('staff/batch_candidates.php?batch=' . (int) $b['id'])); ?>"><?php echo $mgr ? 'Candidates' : 'View candidates'; ?></a>
  <a class="btn small light" href="<?php echo h(url('staff/results.php?exam=' . (int) $exam['id'] . '&batch=' . (int) $b['id'])); ?>">Results</a>
  <?php if ($mgr) { ?><form method="post" onsubmit="return confirm('Delete this batch?')"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="batch_id" value="<?php echo (int) $b['id']; ?>"><button class="small red" type="submit">Delete</button></form><?php } ?>
</td></tr>
<?php } ?>
</table></div>
<?php } ?>
<?php page_footer(); ?>
