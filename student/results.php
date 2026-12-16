<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('student'));
finalize_expired((int) $u['id']);
$rows = q('SELECT a.id, c.code, c.title AS course_title, e.title, e.exam_type, a.score, a.total, a.percentage, a.grade, a.submitted_at
           FROM attempts a JOIN exams e ON e.id = a.exam_id JOIN courses c ON c.id = e.course_id
           WHERE a.user_id = ? AND a.status = ? ORDER BY a.submitted_at DESC', array($u['id'], 'published'));
page_header('My Results');
?>
<h1>My Results</h1>
<p class="muted" style="margin-top:-8px"><?php echo h($u['full_name'] . ' - ' . $u['reg_no']); ?></p>
<?php if ($rows) { ?>
<div class="tablewrap"><table>
<tr><th>Course</th><th>Test</th><th>Submitted</th><th>Score</th><th></th></tr>
<?php foreach ($rows as $r) { ?>
<tr><td><?php echo h($r['code'] . ' - ' . $r['course_title']); ?></td>
<td><?php echo h($r['title']); if ($r['exam_type'] === 'practice') { echo ' <span class="pill">Practice</span>'; } ?></td>
<td><?php echo h(fmt_dt($r['submitted_at'])); ?></td>
<td><b><?php echo h(num($r['score'], 2) . ' / ' . num($r['total'], 2)); ?></b></td>
<td><a class="btn small" href="<?php echo h(url('student/result.php?attempt=' . (int) $r['id'])); ?>">Open</a></td></tr>
<?php } ?>
</table></div>
<?php } else { echo '<div class="card">No published results yet.</div>'; } ?>
<?php page_footer(); ?>
