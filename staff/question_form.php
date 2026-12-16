<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/question_functions.php';
$u = require_login(array('lecturer'));
$course = get_course_for($u, get_int('course'));
$qid = get_int('id');
$q = null;
$opts = array();
if ($qid > 0) {
    $q = q1('SELECT * FROM questions WHERE id = ? AND course_id = ?', array($qid, $course['id']));
    if (!$q) {
        abort_page(404, 'Question not found.');
    }
    $opts = q('SELECT option_text, is_correct FROM options WHERE question_id = ? ORDER BY id', array($qid));
}

if (is_post()) {
    $options = array();
    for ($i = 1; $i <= 5; $i++) {
        $options[] = isset($_POST['opt' . $i]) ? (string) $_POST['opt' . $i] : '';
    }
    $correctPos = (int) post('correct');                 // 1..5 position in the form
    // map the chosen form position to the index among the non-empty options
    $idx = -1;
    $n = 0;
    foreach ($options as $i => $o) {
        if (trim($o) !== '') {
            if ($i + 1 === $correctPos) {
                $idx = $n;
            }
            $n++;
        }
    }
    list($img, $imgErr) = store_question_image(isset($_FILES['image']) ? $_FILES['image'] : array());
    if ($imgErr) {
        flash($imgErr, 'error');
    } else {
        $err = save_question((int) $course['id'], isset($_POST['question_text']) ? (string) $_POST['question_text'] : '', $options, $idx, (int) $u['id'], $img, $qid);
        if ($err) {
            flash($err, 'error');
        } else {
            audit($qid ? 'question_edited' : 'question_added', 'course ' . $course['code']);
            flash('Question saved.', 'ok');
            redirect($qid ? 'staff/questions.php?course=' . (int) $course['id'] : 'staff/question_form.php?course=' . (int) $course['id']);
        }
    }
    redirect('staff/question_form.php?course=' . (int) $course['id'] . ($qid ? '&id=' . $qid : ''));
}
$vals = array('', '', '', '', '');
$correctPos = 1;
foreach ($opts as $i => $o) {
    $vals[$i] = $o['option_text'];
    if ($o['is_correct']) {
        $correctPos = $i + 1;
    }
}
page_header($qid ? 'Edit question' : 'Add question');
?>
<h1><?php echo $qid ? 'Edit question' : 'Add question'; ?> <small class="muted">(<?php echo h($course['code']); ?>)</small></h1>
<div class="card">
<form method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?>
  <label>Question</label>
  <textarea name="question_text" rows="4" required><?php echo h($q ? $q['question_text'] : ''); ?></textarea>
  <label>Options (leave unused ones empty; two options = True/False style). Tick the correct one.</label>
  <?php for ($i = 1; $i <= 5; $i++) { ?>
    <div style="display:flex;gap:8px;align-items:center;margin-bottom:6px">
      <input type="radio" name="correct" value="<?php echo $i; ?>" <?php echo $correctPos === $i ? 'checked' : ''; ?> style="width:auto">
      <b><?php echo chr(64 + $i); ?>.</b>
      <input type="text" name="opt<?php echo $i; ?>" value="<?php echo h($vals[$i - 1]); ?>">
    </div>
  <?php } ?>
  <label>Image (optional, JPG/PNG/GIF up to 1 MB)</label>
  <input type="file" name="image" accept="image/*">
  <?php if ($q && $q['image_path']) { echo '<p class="small muted">Current image: <img src="' . h(url($q['image_path'])) . '" style="max-height:60px;vertical-align:middle"> (upload a new one to replace)</p>'; } ?>
  <p><button type="submit">Save question</button> <a class="btn light" href="<?php echo h(url('staff/questions.php?course=' . (int) $course['id'])); ?>">Back</a></p>
</form></div>
<?php page_footer(); ?>
