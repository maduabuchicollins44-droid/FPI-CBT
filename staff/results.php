<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer', 'exam_officer', 'ict_admin'));
$mgr = is_manager($u);
finalize_expired();
$examId = get_int('exam');

if (!$examId) {
    $sql = 'SELECT e.id, e.title, e.exam_type, e.session_name, c.code AS course_code, c.title AS course_title,
                   (SELECT COUNT(*) FROM attempts a WHERE a.exam_id = e.id AND a.status <> ?) AS nsub,
                   (SELECT COUNT(*) FROM attempts a WHERE a.exam_id = e.id AND a.status = ?) AS nheld
            FROM exams e JOIN courses c ON c.id = e.course_id';
    if ($mgr) {
        $list = q($sql . ' ORDER BY e.id DESC', array('in_progress', 'marked'));
    } else {
        $list = q($sql . ' WHERE c.lecturer_id = ? ORDER BY e.id DESC', array('in_progress', 'marked', $u['id']));
    }
    page_header('Results');
    echo '<h1>Results</h1>';
    if (!$list) {
        echo '<div class="card">No tests yet.</div>';
    } else {
        echo '<div class="tablewrap"><table><tr><th>Course</th><th>Test</th><th>Session</th><th>Submitted</th><th>Held</th><th></th></tr>';
        foreach ($list as $e) {
            echo '<tr><td><b>' . h($e['course_code']) . '</b><br><small>' . h($e['course_title']) . '</small></td><td>' . h($e['title']) . '</td><td>' . h($e['session_name']) . '</td>';
            echo '<td>' . (int) $e['nsub'] . '</td><td>' . ((int) $e['nheld'] > 0 ? '<span class="tag soon">' . (int) $e['nheld'] . ' not released</span>' : '-') . '</td>';
            echo '<td><a class="btn small" href="' . h(url('staff/results.php?exam=' . (int) $e['id'])) . '">Open</a></td></tr>';
        }
        echo '</table></div>';
    }
    page_footer();
    exit;
}

$exam = get_exam_for($u, $examId);
finalize_expired(null, $examId);
if (is_post() && post('action') === 'release' && $u['role'] === 'lecturer') {
    ex('UPDATE attempts SET status = ? WHERE exam_id = ? AND status = ?', array('published', $examId, 'marked'));
    audit('results_released', $exam['title']);
    flash('Results released. Students can now see their scores.', 'ok');
    redirect('staff/results.php?exam=' . $examId . (get_int('batch') ? '&batch=' . get_int('batch') : ''));
}
$batchId = get_int('batch');
$absentOn = get_str('absent', '1') !== '0';
$data = results_data($examId, $batchId, $absentOn);
$batches = q('SELECT id, venue, start_time FROM exam_batches WHERE exam_id = ? ORDER BY start_time', array($examId));
foreach ($batches as &$b) {
    $b['label'] = ($b['venue'] ?: 'Batch') . ' - ' . fmt_dt($b['start_time']);
}
unset($b);
$held = q1('SELECT COUNT(*) AS n FROM attempts WHERE exam_id = ? AND status = ?', array($examId, 'marked'));
$st = $data['stats'];
$qs = 'exam=' . $examId . ($batchId ? '&batch=' . $batchId : '') . '&absent=' . ($absentOn ? '1' : '0');
$analysis = question_analysis($examId);

page_header('Results');
?>
<h1><?php echo h($exam['course_code'] . ' - ' . $exam['title']); ?></h1>
<p class="muted" style="margin-top:-8px"><?php echo h($exam['session_name']); ?> &middot; <a href="<?php echo h(url('staff/results.php')); ?>">all tests</a></p>

<form method="get" class="card noprint" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
  <input type="hidden" name="exam" value="<?php echo $examId; ?>">
  <div style="flex:1;min-width:200px"><label>Batch</label><select name="batch"><option value="0">All batches</option><?php echo opts($batches, 'id', 'label', $batchId); ?></select></div>
  <div><label>Absent candidates</label><select name="absent"><option value="1" <?php echo $absentOn ? 'selected' : ''; ?>>Include (marked ABSENT)</option><option value="0" <?php echo !$absentOn ? 'selected' : ''; ?>>Leave out</option></select></div>
  <div><button type="submit">Apply</button></div>
</form>

<p class="noprint">
  <a class="btn" href="<?php echo h(url('staff/results_export.php?' . $qs . '&format=xlsx')); ?>">Download Excel (.xlsx)</a>
  <a class="btn light" href="<?php echo h(url('staff/results_export.php?' . $qs . '&format=csv')); ?>">Download CSV</a>
  <a class="btn light" href="<?php echo h(url('staff/results_print.php?' . $qs)); ?>" target="_blank">Print / Save as PDF</a>
</p>

<?php if ((int) $held['n'] > 0) { ?>
<div class="notice"><b><?php echo (int) $held['n']; ?></b> result(s) are marked but <b>not yet released</b> to students.
  <?php if ($u['role'] === 'lecturer') { ?>
  <form method="post" class="inline" onsubmit="return confirm('Release all marked results to students?')"><?php echo csrf_field(); ?><input type="hidden" name="action" value="release"><button class="small gold" type="submit" style="background:#F2B705;color:#1B1A42">Release results</button></form>
  <?php } ?></div>
<?php } ?>

<div class="cards">
  <div class="stat"><b><?php echo (int) $st['count']; ?></b>Submitted</div>
  <div class="stat"><b><?php echo count($data['absent']); ?></b>Absent</div>
  <div class="stat"><b><?php echo h(num($st['highest'], 2)); ?></b>Highest score</div>
  <div class="stat"><b><?php echo h(num($st['lowest'], 2)); ?></b>Lowest score</div>
  <div class="stat"><b><?php echo h(num($st['average'], 2)); ?></b>Average score</div>
</div>

<div class="tablewrap"><table>
<tr><th>S/N</th><th>Reg. number</th><th>Surname</th><th>Other names</th><th>Score</th><th>Total</th><th>Status</th><th>Submitted</th></tr>
<?php
$i = 1;
foreach ($data['rows'] as $r) {
    $n = split_name($r['full_name']); ?>
<tr><td><?php echo $i++; ?></td><td><?php echo h($r['reg_no']); ?></td><td><?php echo h($n[0]); ?></td><td><?php echo h($n[1]); ?></td>
<td><b><?php echo h(num($r['score'], 2)); ?></b></td><td><?php echo h(num($r['total'], 2)); ?></td>
<td><?php echo $r['status'] === 'published' ? 'Released' : 'Held'; ?></td><td><?php echo h(fmt_dt($r['submitted_at'])); ?></td></tr>
<?php }
foreach ($data['absent'] as $r) {
    $n = split_name($r['full_name']); ?>
<tr><td><?php echo $i++; ?></td><td><?php echo h($r['reg_no']); ?></td><td><?php echo h($n[0]); ?></td><td><?php echo h($n[1]); ?></td>
<td colspan="3"><span class="tag closed">ABSENT</span></td><td></td></tr>
<?php } ?>
<?php if (!$data['rows'] && !$data['absent']) { echo '<tr><td colspan="10">No results yet.</td></tr>'; } ?>
</table></div>

<?php if ($analysis) { ?>
<h2>Question analysis</h2>
<p class="small muted">Questions sorted from hardest to easiest (share of students who answered correctly).</p>
<div class="tablewrap"><table>
<tr><th>Question</th><th>Shown</th><th>Correct</th><th>% correct</th></tr>
<?php foreach ($analysis as $a) { ?>
<tr><td class="qtext"><?php echo h(short_text($a['question_text'], 120)); ?></td><td><?php echo (int) $a['shown']; ?></td><td><?php echo (int) $a['correct']; ?></td>
<td><div class="bar"><span style="width:<?php echo (int) $a['pct']; ?>%"></span></div> <?php echo h(num($a['pct'])); ?>%</td></tr>
<?php } ?>
</table></div>
<?php } ?>
<?php page_footer(); ?>
