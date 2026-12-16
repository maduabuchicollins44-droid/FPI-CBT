<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer'));
$examId = get_int('id');
$exam = null;
if ($examId > 0) {
    $exam = get_exam_for($u, $examId);
    $used = q1('SELECT COUNT(*) AS n FROM attempts WHERE exam_id = ?', array($examId));
    if ((int) $used['n'] > 0) {
        flash('This test already has attempts, so it can no longer be edited.', 'error');
        redirect('staff/exams.php');
    }
}
$courseId = $exam ? (int) $exam['course_id'] : get_int('course');
if (is_manager($u)) {
    $courses = q('SELECT id, code, title FROM courses ORDER BY code');
} else {
    $courses = q('SELECT id, code, title FROM courses WHERE lecturer_id = ? ORDER BY code', array($u['id']));
}
foreach ($courses as &$c) {
    $c['label'] = $c['code'] . ' - ' . $c['title'];
}
unset($c);

if (is_post()) {
    $cid = (int) post('course_id');
    $course = get_course_for($u, $cid);
    $title = post('title');
    $type = post('exam_type') === 'practice' ? 'practice' : 'ca';
    $dur = (int) post('duration_min');
    $nq = (int) post('total_questions');
    $totalMarks = (float) post('total_marks');
    $mpq = $nq > 0 ? round($totalMarks / $nq, 4) : 0;   // marks for each question
    $pass = 0;
    $shuffle = post('shuffle') === '1' ? 1 : 0;
    $show = ($type === 'practice' || post('show_score') === '1') ? 1 : 0;
    if ($title === '' || $dur < 1 || $nq < 1 || $mpq <= 0) {
        flash('Fill in the title, duration, number of questions and total marks.', 'error');
        redirect('staff/exam_form.php?' . ($examId ? 'id=' . $examId : 'course=' . $cid));
    }
    if ($examId) {
        ex('UPDATE exams SET course_id = ?, title = ?, exam_type = ?, duration_min = ?, total_questions = ?, marks_per_question = ?, pass_mark = ?, instructions = ?, shuffle = ?, show_score = ?, session_name = ? WHERE id = ?',
            array($cid, $title, $type, $dur, $nq, $mpq, $pass, post('instructions'), $shuffle, $show, post('session_name'), $examId));
        audit('exam_edited', $title);
    } else {
        $examId = ex('INSERT INTO exams (course_id, title, exam_type, duration_min, total_questions, marks_per_question, pass_mark, instructions, shuffle, show_score, status, session_name, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
            array($cid, $title, $type, $dur, $nq, $mpq, $pass, post('instructions'), $shuffle, $show, 'draft', post('session_name'), $u['id']));
        audit('exam_created', $title);
    }
    $have = questions_available($cid);
    flash('Test saved as a draft. The question bank has ' . $have . ' question(s); this test needs ' . $nq . ' before it can be published.', $have >= $nq ? 'ok' : 'warn');
    redirect('staff/exams.php');
}
$e = $exam ? $exam : array('title' => '', 'exam_type' => 'ca', 'duration_min' => 20, 'total_questions' => 20, 'marks_per_question' => 1,
    'pass_mark' => 0, 'instructions' => '', 'shuffle' => 1, 'show_score' => 1, 'session_name' => '2026/2027');
page_header($exam ? 'Edit test' : 'New test');
?>
<h1><?php echo $exam ? 'Edit test' : 'Create test'; ?></h1>
<div class="card">
<form method="post"><?php echo csrf_field(); ?>
  <div class="row2">
    <div><label>Course</label><select name="course_id" required><?php echo opts($courses, 'id', 'label', $courseId); ?></select></div>
    <div><label>Test title</label><input type="text" name="title" value="<?php echo h($e['title']); ?>" required></div>
    <div><label>Type</label><select name="exam_type">
      <option value="ca" <?php echo $e['exam_type'] !== 'practice' ? 'selected' : ''; ?>>Test (continuous assessment)</option>
      <option value="practice" <?php echo $e['exam_type'] === 'practice' ? 'selected' : ''; ?>>Practice (can be repeated)</option></select></div>
    <div><label>Session</label><input type="text" name="session_name" value="<?php echo h($e['session_name']); ?>"></div>
    <div><label>Duration (minutes)</label><input type="number" name="duration_min" min="1" value="<?php echo (int) $e['duration_min']; ?>" required></div>
    <div><label>Number of questions per student</label><input type="number" name="total_questions" min="1" value="<?php echo (int) $e['total_questions']; ?>" required></div>
    <div><label>Total marks for the test (e.g. 10 or 20)</label><input type="number" name="total_marks" min="1" step="0.5" value="<?php echo h(num((float) $e['marks_per_question'] * (int) $e['total_questions'], 2)); ?>" required></div>
  </div>
  <label>Instructions shown to students (optional)</label>
  <textarea name="instructions" rows="3"><?php echo h($e['instructions']); ?></textarea>
  <label style="font-weight:400"><input type="checkbox" name="shuffle" value="1" <?php echo $e['shuffle'] ? 'checked' : ''; ?>> Randomly pick and shuffle questions and options for each student</label>
  <label style="font-weight:400"><input type="checkbox" name="show_score" value="1" <?php echo $e['show_score'] ? 'checked' : ''; ?>> Show the score to the student immediately after submitting (untick to release results later yourself)</label>
  <p><button type="submit">Save test</button> <a class="btn light" href="<?php echo h(url('staff/exams.php')); ?>">Cancel</a></p>
</form></div>
<?php page_footer(); ?>
