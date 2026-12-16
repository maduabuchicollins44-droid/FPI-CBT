<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/question_functions.php';
require_once __DIR__ . '/../includes/xlsx.php';
$u = require_login(array('lecturer'));
$course = get_course_for($u, get_int('course'));

$sample = array(
    array('question', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'correct'),
    array('Which keyword defines a function in Python?', 'function', 'def', 'func', 'define', '', 'B'),
    array('Python is an interpreted language.', 'True', 'False', '', '', '', 'A'),
);
if (get_str('template') === 'csv') {
    send_csv('questions_template.csv', $sample);
}
if (get_str('template') === 'xlsx') {
    $x = new XlsxWriter();
    $x->addSheet('Questions', $sample, array(60, 18, 18, 18, 18, 18, 10), array(0 => 2));
    $x->download('questions_template.xlsx');
}

if (is_post()) {
    list($rows, $err) = read_table_upload(isset($_FILES['file']) ? $_FILES['file'] : array());
    if ($err) {
        flash($err, 'error');
    } else {
        $added = 0;
        $problems = array();
        $rows = array_slice($rows, 0, 500);
        foreach ($rows as $i => $r) {
            $line = $i + 2;
            $options = array();
            foreach (array('option_a', 'option_b', 'option_c', 'option_d', 'option_e') as $k) {
                $options[] = isset($r[$k]) ? $r[$k] : '';
            }
            $c = strtoupper(isset($r['correct']) ? trim($r['correct']) : '');
            $pos = -1;
            if ($c !== '' && strpos('ABCDE', $c[0]) !== false && strlen($c) === 1) {
                $pos = strpos('ABCDE', $c[0]) + 1;
            } elseif (ctype_digit($c) && (int) $c >= 1 && (int) $c <= 5) {
                $pos = (int) $c;
            }
            $idx = -1;
            $n = 0;
            foreach ($options as $k => $o) {
                if (trim($o) !== '') {
                    if ($k + 1 === $pos) {
                        $idx = $n;
                    }
                    $n++;
                }
            }
            $e = save_question((int) $course['id'], isset($r['question']) ? $r['question'] : '', $options, $idx, (int) $u['id']);
            if ($e) {
                $problems[] = 'Row ' . $line . ': ' . $e;
            } else {
                $added++;
            }
        }
        audit('questions_imported', $course['code'] . ': ' . $added . ' added, ' . count($problems) . ' skipped');
        flash($added . ' question(s) imported, ' . count($problems) . ' skipped.', $added ? 'ok' : 'warn');
        foreach (array_slice($problems, 0, 8) as $p) {
            flash($p, 'warn');
        }
        redirect('staff/question_import.php?course=' . (int) $course['id']);
    }
}
page_header('Import questions');
?>
<h1>Import questions <small class="muted">(<?php echo h($course['code']); ?>)</small></h1>
<div class="card">
  <p>Upload an Excel (.xlsx) or CSV file. First row must be the headings:<br>
  <b>question, option_a, option_b, option_c, option_d, option_e, correct</b><br>
  <b>correct</b> is the letter of the right option (A to E). Use only two options for True/False. Up to 500 rows per upload.</p>
  <p>Template: <a href="<?php echo h(url('staff/question_import.php?course=' . (int) $course['id'] . '&template=xlsx')); ?>">Excel</a> &middot;
  <a href="<?php echo h(url('staff/question_import.php?course=' . (int) $course['id'] . '&template=csv')); ?>">CSV</a></p>
  <form method="post" enctype="multipart/form-data"><?php echo csrf_field(); ?>
    <input type="file" name="file" accept=".csv,.xlsx" required>
    <p><button type="submit">Import</button> <a class="btn light" href="<?php echo h(url('staff/questions.php?course=' . (int) $course['id'])); ?>">Back to questions</a></p>
  </form>
</div>
<?php page_footer(); ?>
