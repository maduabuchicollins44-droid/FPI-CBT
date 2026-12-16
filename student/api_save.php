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
if (!is_array($in)) {
    json_out(array('ok' => false, 'error' => 'Bad request.'), 400);
}
$attemptId = isset($in['attempt_id']) ? (int) $in['attempt_id'] : 0;
$a = q1('SELECT id, ends_at, status FROM attempts WHERE id = ? AND user_id = ?', array($attemptId, $u['id']));
if (!$a) {
    json_out(array('ok' => false, 'error' => 'Attempt not found.'), 404);
}
if ($a['status'] !== 'in_progress') {
    json_out(array('ok' => false, 'finished' => true));
}
$remaining = strtotime($a['ends_at']) - time();
if ($remaining < -3) {
    finalize_attempt($attemptId);
    json_out(array('ok' => false, 'expired' => true));
}
if (!isset($in['question_id'])) {          // simple time check
    json_out(array('ok' => true, 'remaining' => max(0, $remaining)));
}
$qid = (int) $in['question_id'];
$in_attempt = q1('SELECT id FROM attempt_questions WHERE attempt_id = ? AND question_id = ?', array($attemptId, $qid));
if (!$in_attempt) {
    json_out(array('ok' => false, 'error' => 'Question not in this test.'), 400);
}
$optionId = (isset($in['option_id']) && $in['option_id'] !== null) ? (int) $in['option_id'] : null;
if ($optionId !== null) {
    $okOpt = q1('SELECT id FROM options WHERE id = ? AND question_id = ?', array($optionId, $qid));
    if (!$okOpt) {
        json_out(array('ok' => false, 'error' => 'Invalid option.'), 400);
    }
}
$flagged = !empty($in['flagged']) ? 1 : 0;
$exists = q1('SELECT id FROM responses WHERE attempt_id = ? AND question_id = ?', array($attemptId, $qid));
if ($exists) {
    ex('UPDATE responses SET option_id = ?, flagged = ?, saved_at = ? WHERE id = ?', array($optionId, $flagged, now_str(), $exists['id']));
} else {
    ex('INSERT INTO responses (attempt_id, question_id, option_id, flagged, saved_at) VALUES (?,?,?,?,?)',
        array($attemptId, $qid, $optionId, $flagged, now_str()));
}
json_out(array('ok' => true, 'remaining' => max(0, $remaining)));
