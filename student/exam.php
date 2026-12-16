<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('student'));
list($allowed, $reason) = exam_actions_allowed();
if (!$allowed) {
    flash($reason, 'error');
    redirect('student/dashboard.php');
}
$attemptId = get_int('attempt');
$a = q1('SELECT a.id, a.status, a.ends_at, e.title, e.duration_min, c.code AS course_code, c.title AS course_title
         FROM attempts a JOIN exams e ON e.id = a.exam_id JOIN courses c ON c.id = e.course_id
         WHERE a.id = ? AND a.user_id = ?', array($attemptId, $u['id']));
if (!$a) {
    flash('Test session not found.', 'error');
    redirect('student/dashboard.php');
}
if ($a['status'] !== 'in_progress') {
    redirect('student/result.php?attempt=' . $attemptId);
}
$remaining = strtotime($a['ends_at']) - time();
if ($remaining <= 0) {
    finalize_attempt($attemptId);
    flash('Your time ended and the test was submitted automatically.', 'warn');
    redirect('student/result.php?attempt=' . $attemptId);
}

$aq = q('SELECT aq.question_id, aq.position, aq.option_order, q.question_text, q.image_path
         FROM attempt_questions aq JOIN questions q ON q.id = aq.question_id
         WHERE aq.attempt_id = ? ORDER BY aq.position', array($attemptId));
$questions = array();
foreach ($aq as $row) {
    $opts = q('SELECT id, option_text FROM options WHERE question_id = ?', array($row['question_id']));
    $byId = array();
    foreach ($opts as $o) {
        $byId[(int) $o['id']] = $o['option_text'];
    }
    $order = json_decode((string) $row['option_order'], true);
    if (!is_array($order)) {
        $order = array_keys($byId);
    }
    $list = array();
    foreach ($order as $oid) {
        if (isset($byId[(int) $oid])) {
            $list[] = array('id' => (int) $oid, 'text' => $byId[(int) $oid]);
        }
    }
    $questions[] = array('id' => (int) $row['question_id'], 'text' => $row['question_text'],
        'img' => $row['image_path'] ? url($row['image_path']) : null, 'options' => $list);
}
$answers = new stdClass();
$flags = new stdClass();
foreach (q('SELECT question_id, option_id, flagged FROM responses WHERE attempt_id = ?', array($attemptId)) as $r) {
    if ($r['option_id'] !== null) {
        $answers->{(string) $r['question_id']} = (int) $r['option_id'];
    }
    if ((int) $r['flagged'] === 1) {
        $flags->{(string) $r['question_id']} = 1;
    }
}
$payload = array(
    'attemptId' => $attemptId,
    'remaining' => $remaining,
    'questions' => $questions,
    'answers' => $answers,
    'flags' => $flags,
    'saveUrl' => url('student/api_save.php'),
    'submitUrl' => url('student/api_submit.php'),
    'resultUrl' => url('student/result.php?attempt=' . $attemptId),
    'csrf' => csrf_token(),
);
$json = json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
$css = url('assets/css/style.css') . '?v=' . @filemtime(ROOT . '/assets/css/style.css');
$js = url('assets/js/exam.js') . '?v=' . @filemtime(ROOT . '/assets/js/exam.js');
$logoFile = file_exists(ROOT . '/assets/img/logo.png') ? 'assets/img/logo.png' : 'assets/img/logo.svg';
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo h($a['course_code'] . ' - ' . $a['title']); ?></title>
<link rel="stylesheet" href="<?php echo h($css); ?>"></head>
<body>
<div class="exam-top">
  <img src="<?php echo h(url($logoFile)); ?>" alt="" style="height:38px;border-radius:5px;background:#fff;padding:2px">
  <div><div class="title"><?php echo h($a['course_code'] . ' - ' . $a['title']); ?></div>
  <div class="who"><?php echo h($u['full_name'] . '  |  ' . $u['reg_no']); ?></div></div>
  <div class="spacer"></div>
  <div class="timer" id="timer">--:--:--</div>
</div>
<div class="exam-wrap">
  <div class="qpanel" id="qpanel">Loading...</div>
  <div class="navpanel">
    <b>Question Navigator</b>
    <div class="navgrid" id="navgrid"></div>
    <div class="legend">Navy = answered &middot; Amber = flagged &middot; White = not answered</div>
    <div class="small" id="progress"></div>
    <p><button class="red" id="submitBtn" type="button" style="width:100%">SUBMIT TEST</button></p>
  </div>
</div>
<div class="modal" id="modal"><div class="box">
  <h2 style="margin-top:0">Submit test?</h2>
  <p id="modalText"></p>
  <p><button id="confirmSubmit" class="red" type="button">Yes, submit</button> <button id="cancelSubmit" class="light" type="button">Go back</button></p>
</div></div>
<script>window.EXAM = <?php echo $json; ?>;</script>
<script src="<?php echo h($js); ?>"></script>
</body></html>
