<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('student'));
if (!is_post()) {
    redirect('student/dashboard.php');
}
list($allowed, $reason) = exam_actions_allowed();
if (!$allowed) {
    flash($reason, 'error');
    redirect('student/dashboard.php');
}
$batchId = (int) post('batch');
$b = candidate_batch($batchId, (int) $u['id']);
if (!$b || $b['exam_status'] !== 'published') {
    flash('That test is not available to you.', 'error');
    redirect('student/dashboard.php');
}
$att = q1('SELECT id, status FROM attempts WHERE exam_id = ? AND user_id = ?', array($b['exam_id'], $u['id']));
if ($att && $att['status'] === 'in_progress') {
    redirect('student/exam.php?attempt=' . (int) $att['id']);
}
$now = time();
if ($now < strtotime($b['start_time']) || $now > strtotime($b['end_time'])) {
    flash('This test is not open right now.', 'error');
    redirect('student/dashboard.php');
}
if ($att) {
    if ($b['exam_type'] !== 'practice') {
        flash('You have already submitted this test.', 'warn');
        redirect('student/dashboard.php');
    }
    ex('DELETE FROM attempts WHERE id = ?', array($att['id']));   // practice tests can be repeated
}
$exam = q1('SELECT id, course_id, total_questions, shuffle, marks_per_question, duration_min FROM exams WHERE id = ?', array($b['exam_id']));
if (questions_available((int) $exam['course_id']) < 1) {
    flash('This test has no questions yet.', 'error');
    redirect('student/dashboard.php');
}
try {
    db()->beginTransaction();
    $attemptId = ex('INSERT INTO attempts (exam_id, user_id, batch_id, started_at, ends_at, status, ip_address) VALUES (?,?,?,?,?,?,?)',
        array($exam['id'], $u['id'], $batchId, now_str(), date('Y-m-d H:i:s', time() + (int) $exam['duration_min'] * 60), 'in_progress', client_ip()));
    $n = build_attempt_questions($attemptId, $exam);
    ex('UPDATE attempts SET total = ? WHERE id = ?', array($n * (float) $exam['marks_per_question'], $attemptId));
    db()->commit();
} catch (Exception $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    $again = q1('SELECT id, status FROM attempts WHERE exam_id = ? AND user_id = ?', array($b['exam_id'], $u['id']));
    if ($again && $again['status'] === 'in_progress') {
        redirect('student/exam.php?attempt=' . (int) $again['id']);
    }
    flash('Could not start the test. Please try again or tell your lecturer.', 'error');
    redirect('student/dashboard.php');
}
audit('exam_started', 'test ' . $exam['id'] . ' attempt ' . $attemptId);
redirect('student/exam.php?attempt=' . $attemptId);
