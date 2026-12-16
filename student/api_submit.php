<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = current_user();
if (!$u || $u['role'] !== 'student') {
    json_out(array('ok' => false, 'error' => 'Not logged in.', 'login' => true), 401);
}
if (!is_post()) {
    json_out(array('ok' => false, 'error' => 'POST only.'), 405);
}
list($allowed, $reason) = exam_actions_allowed();
if (!$allowed) {
    json_out(array('ok' => false, 'error' => $reason), 403);
}
$in = json_decode(file_get_contents('php://input'), true);
$attemptId = is_array($in) && isset($in['attempt_id']) ? (int) $in['attempt_id'] : 0;
$a = q1('SELECT id, status FROM attempts WHERE id = ? AND user_id = ?', array($attemptId, $u['id']));
if (!$a) {
    json_out(array('ok' => false, 'error' => 'Attempt not found.'), 404);
}
if ($a['status'] === 'in_progress') {
    finalize_attempt($attemptId);
    audit('exam_submitted', 'attempt ' . $attemptId);
}
json_out(array('ok' => true, 'redirect' => url('student/result.php?attempt=' . $attemptId)));
