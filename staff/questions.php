<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/question_functions.php';
require_once __DIR__ . '/../includes/exam_functions.php';
$u = require_login(array('lecturer'));
$course = get_course_for($u, get_int('course'));

if (is_post() && post('action') === 'delete') {
    $qid = (int) post('question_id');
    $q = q1('SELECT id, image_path FROM questions WHERE id = ? AND course_id = ?', array($qid, $course['id']));
    if (!$q) {
        flash('Question not found.', 'error');
    } elseif (question_in_use($qid)) {
        flash('This question has been used in a test and cannot be deleted.', 'error');
    } else {
        ex('DELETE FROM questions WHERE id = ?', array($qid));
        if ($q['image_path'] && is_file(ROOT . '/' . $q['image_path'])) {
            @unlink(ROOT . '/' . $q['image_path']);
        }
        audit('question_deleted', 'q ' . $qid);
        flash('Question deleted.', 'ok');
    }
    redirect('staff/questions.php?course=' . (int) $course['id']);
}

$search = get_str('q');
if ($search !== '') {
    $questions = q('SELECT id, question_text, q_type, image_path FROM questions WHERE course_id = ? AND question_text LIKE ? ORDER BY id DESC LIMIT 500', array($course['id'], '%' . $search . '%'));
} else {
    $questions = q('SELECT id, question_text, q_type, image_path FROM questions WHERE course_id = ? ORDER BY id DESC LIMIT 500', array($course['id']));
}
$total = questions_available((int) $course['id']);
page_header('Questions');
?>
<h1><?php echo h($course['code'] . ' - ' . $course['title']); ?></h1>
<p><b><?php echo (int) $total; ?></b> question(s) in the bank.
<a class="btn small" href="<?php echo h(url('staff/question_form.php?course=' . (int) $course['id'])); ?>">+ Add question</a>
<a class="btn small light" href="<?php echo h(url('staff/question_import.php?course=' . (int) $course['id'])); ?>">Import from Excel / CSV</a>
<a class="btn small light" href="<?php echo h(url('staff/courses.php')); ?>">Back to courses</a></p>
<form method="get" class="row2" style="margin-bottom:10px"><input type="hidden" name="course" value="<?php echo (int) $course['id']; ?>">
  <input type="text" name="q" value="<?php echo h($search); ?>" placeholder="Search question text"><button type="submit" style="width:auto">Search</button></form>
<?php if (!$questions) { echo '<div class="card">No questions yet.</div>'; } else { ?>
<div class="tablewrap"><table>
<tr><th>#</th><th>Question</th><th>Options</th><th>Actions</th></tr>
<?php foreach ($questions as $i => $qq) {
    $opts = q('SELECT option_text, is_correct FROM options WHERE question_id = ? ORDER BY id', array($qq['id'])); ?>
<tr>
  <td><?php echo (int) $qq['id']; ?></td>
  <td class="qtext"><?php echo h($qq['question_text']); if ($qq['image_path']) { echo ' <span class="pill">image</span>'; } ?></td>
  <td class="small"><?php foreach ($opts as $k => $o) { echo ($o['is_correct'] ? '<b>' : '') . chr(65 + $k) . '. ' . h($o['option_text']) . ($o['is_correct'] ? ' &#10003;</b>' : '') . '<br>'; } ?></td>
  <td style="white-space:nowrap">
    <a class="btn small light" href="<?php echo h(url('staff/question_form.php?course=' . (int) $course['id'] . '&id=' . (int) $qq['id'])); ?>">Edit</a>
    <form class="inline" method="post" onsubmit="return confirm('Delete this question?')"><?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="question_id" value="<?php echo (int) $qq['id']; ?>">
      <button class="small red" type="submit">Delete</button></form>
  </td>
</tr>
<?php } ?>
</table></div>
<?php } ?>
<?php page_footer(); ?>
