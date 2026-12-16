<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('student'));
finalize_expired((int) $u['id']);

$rows = q('SELECT b.id AS batch_id, b.venue, b.start_time, b.end_time,
                  e.id AS exam_id, e.title, e.exam_type, e.duration_min, e.show_score,
                  c.code, c.title AS course_title,
                  a.id AS attempt_id, a.status AS attempt_status
           FROM batch_candidates bc
           JOIN exam_batches b ON b.id = bc.batch_id
           JOIN exams e ON e.id = b.exam_id
           JOIN courses c ON c.id = e.course_id
           LEFT JOIN attempts a ON a.exam_id = e.id AND a.user_id = bc.user_id
           WHERE bc.user_id = ? AND e.status = ?
           ORDER BY b.start_time', array($u['id'], 'published'));
list($allowed, $reason) = exam_actions_allowed();
$exams = array();
$upcoming = 0;
$done = 0;
foreach ($rows as $r) {
    $r['state'] = exam_state_for_batch($r, $r['attempt_status']);
    if ($r['state'] === 'done') {
        $done++;
    } elseif ($r['state'] === 'soon' || $r['state'] === 'open') {
        $upcoming++;
    }
    $exams[] = $r;
}
$results = q('SELECT a.id, c.code, c.title AS course_title, e.title, a.score, a.total, a.percentage, a.grade
              FROM attempts a JOIN exams e ON e.id = a.exam_id JOIN courses c ON c.id = e.course_id
              WHERE a.user_id = ? AND a.status = ? AND e.exam_type <> ?
              ORDER BY a.submitted_at DESC LIMIT 10', array($u['id'], 'published', 'practice'));
$dept = $u['department_id'] ? q1('SELECT name FROM departments WHERE id = ?', array($u['department_id'])) : null;

page_header('Dashboard');
?>
<h1>Welcome, <?php echo h($u['full_name']); ?></h1>
<p class="muted" style="margin-top:-8px"><?php echo h($u['reg_no']); if ($dept) { echo ' &middot; ' . h($dept['name']); } if ($u['level']) { echo ' &middot; ' . h($u['level']); } ?></p>

<?php if (is_mobile()) { ?>
<div class="notice"><b>Phone view:</b> you can see your timetable, instructions and results here. Tests must be written on a computer in the test lab.</div>
<?php } elseif (!$allowed) { ?>
<div class="notice"><?php echo h($reason); ?></div>
<?php } ?>

<div class="cards">
  <div class="stat"><b><?php echo (int) $upcoming; ?></b>Upcoming / open</div>
  <div class="stat"><b><?php echo (int) $done; ?></b>Completed</div>
  <div class="stat"><b><?php echo count($results); ?></b>Results available</div>
</div>

<h2>Scheduled tests and practice tests</h2>
<?php if ($exams) { ?>
<div class="tablewrap"><table>
<tr><th>Course</th><th>Test</th><th>Date / Time</th><th>Venue</th><th>Duration</th><th>Status</th><th></th></tr>
<?php
$labels = array('open' => 'Open now', 'soon' => 'Not open yet', 'closed' => 'Closed', 'done' => 'Submitted');
foreach ($exams as $x) { ?>
<tr>
  <td><b><?php echo h($x['code']); ?></b><br><small><?php echo h($x['course_title']); ?></small></td>
  <td><?php echo h($x['title']); ?><?php if ($x['exam_type'] === 'practice') { echo ' <span class="pill">Practice</span>'; } ?></td>
  <td><?php echo h(fmt_dt($x['start_time'])); ?><br><small>until <?php echo h(fmt_dt($x['end_time'])); ?></small></td>
  <td><?php echo h($x['venue'] ?: '-'); ?></td>
  <td><?php echo (int) $x['duration_min']; ?> min</td>
  <td><span class="tag <?php echo h($x['state']); ?>"><?php echo h($labels[$x['state']]); ?></span></td>
  <td>
  <?php
  if ($x['state'] === 'open' && $allowed) {
      echo '<a class="btn gold small" href="' . h(url('student/instructions.php?batch=' . (int) $x['batch_id'])) . '">' . ($x['attempt_status'] === 'in_progress' ? 'RESUME' : 'START') . '</a>';
  } elseif ($x['state'] === 'open') {
      echo '<span class="btn small disabled">Lab PC only</span>';
  } elseif ($x['state'] === 'done' && $x['attempt_status'] === 'published') {
      echo '<a class="btn small" href="' . h(url('student/result.php?attempt=' . (int) $x['attempt_id'])) . '">View score</a>';
      if ($x['exam_type'] === 'practice' && $allowed && time() <= strtotime($x['end_time'])) {
          echo ' <a class="btn light small" href="' . h(url('student/instructions.php?batch=' . (int) $x['batch_id'])) . '">Try again</a>';
      }
  } elseif ($x['state'] === 'done') {
      echo '<span class="small muted">Result not released yet</span>';
  }
  ?>
  </td>
</tr>
<?php } ?>
</table></div>
<?php } else { echo '<div class="card">No test has been scheduled for you yet.</div>'; } ?>

<h2>My results</h2>
<?php if ($results) { ?>
<div class="tablewrap"><table>
<tr><th>Course</th><th>Test</th><th>Score</th></tr>
<?php foreach ($results as $r) { ?>
<tr><td><?php echo h($r['code'] . ' - ' . $r['course_title']); ?></td><td><?php echo h($r['title']); ?></td>
<td><b><?php echo h(num($r['score'], 2) . ' / ' . num($r['total'], 2)); ?></b></td></tr>
<?php } ?>
</table></div>
<?php } else { echo '<div class="card">No published results yet.</div>'; } ?>
<?php page_footer(); ?>
