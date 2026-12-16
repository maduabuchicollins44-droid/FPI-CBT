<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer', 'exam_officer', 'ict_admin'));
$examId = get_int('exam');
$exam = get_exam_for($u, $examId);
finalize_expired(null, $examId);
$batchId = get_int('batch');
$absentOn = get_str('absent', '1') !== '0';
$data = results_data($examId, $batchId, $absentOn);
$table = result_table($exam, $data, $absentOn);
$lec = $exam['lecturer_id'] ? q1('SELECT full_name FROM users WHERE id = ?', array($exam['lecturer_id'])) : null;
$st = $data['stats'];
$logoFile = file_exists(ROOT . '/assets/img/logo.png') ? 'assets/img/logo.png' : 'assets/img/logo.svg';
audit('results_printed', $exam['title']);
page_header('Result sheet', array('head' => '<style>.printhead{display:block!important}</style>'));
?>
<p class="noprint"><button type="button" onclick="window.print()">Print / Save as PDF</button> <a class="btn light" href="<?php echo h(url('staff/results.php?exam=' . $examId)); ?>">Back</a></p>
<div class="printhead">
  <img src="<?php echo h(url($logoFile)); ?>" alt="">
  <h2>THE FEDERAL POLYTECHNIC, IDAH</h2>
  <h2 style="font-size:1.05rem">CBT RESULT SHEET</h2>
  <div class="small"><?php echo h($exam['course_code'] . ' - ' . $exam['course_title']); ?> &middot; <?php echo h($exam['title']); ?> &middot; Session <?php echo h($exam['session_name']); ?><br>
  Lecturer: <?php echo h($lec ? $lec['full_name'] : '-'); ?> &middot; Printed <?php echo h(date('d M Y, h:i A')); ?></div>
</div>
<div class="tablewrap"><table>
<tr><th>S/N</th><th>Reg. Number</th><th>Surname</th><th>Other Names</th><th>Score</th><th>Total</th></tr>
<?php foreach ($table as $r) { ?>
<tr><td><?php echo (int) $r[0]; ?></td><td><?php echo h($r[1]); ?></td><td><?php echo h($r[2]); ?></td><td><?php echo h($r[3]); ?></td>
<?php if ($r[4] === 'ABSENT') { echo '<td colspan="2">ABSENT</td>'; } else { ?>
<td><b><?php echo h(num($r[4], 2)); ?></b></td><td><?php echo h(num($r[5], 2)); ?></td>
<?php } ?></tr>
<?php } ?>
</table></div>
<p class="small"><b>Summary:</b> Submitted <?php echo (int) $st['count']; ?> &middot; Absent <?php echo count($data['absent']); ?> &middot; Highest <?php echo h(num($st['highest'], 2)); ?> &middot; Lowest <?php echo h(num($st['lowest'], 2)); ?> &middot; Average <?php echo h(num($st['average'], 2)); ?></p>
<div class="sign" style="display:flex;justify-content:space-between;margin-top:50px">
  <div style="width:30%;border-top:1px solid #000;text-align:center;padding-top:4px">Lecturer</div>
  <div style="width:30%;border-top:1px solid #000;text-align:center;padding-top:4px">Head of Department</div>
  <div style="width:30%;border-top:1px solid #000;text-align:center;padding-top:4px">Admin</div>
</div>
<?php page_footer(); ?>
