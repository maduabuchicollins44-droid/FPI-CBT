<?php
// Question bank helpers shared by the forms, the importer and the demo data.

function question_in_use($questionId) {
    $r = q1('SELECT COUNT(*) AS n FROM attempt_questions WHERE question_id = ?', array($questionId));
    return (int) $r['n'] > 0;
}

// Returns an error message, or null on success. $options = list of strings; $correct = 0-based index.
function save_question($courseId, $text, $options, $correct, $createdBy, $imagePath = null, $questionId = 0) {
    $text = trim($text);
    if ($text === '') {
        return 'The question text is empty.';
    }
    $clean = array();
    foreach ($options as $o) {
        $o = trim((string) $o);
        if ($o !== '') {
            $clean[] = $o;
        }
    }
    if (count($clean) < 2) {
        return 'A question needs at least two options.';
    }
    if (count($clean) > 5) {
        return 'A question can have at most five options.';
    }
    if ($correct < 0 || $correct >= count($clean)) {
        return 'Choose which option is correct.';
    }
    $type = (count($clean) === 2) ? 'truefalse' : 'mcq';
    if ($questionId > 0) {
        if (question_in_use($questionId)) {
            return 'This question has already been used in a test and can no longer be edited.';
        }
        if ($imagePath !== null) {
            ex('UPDATE questions SET question_text = ?, q_type = ?, image_path = ? WHERE id = ?', array($text, $type, $imagePath, $questionId));
        } else {
            ex('UPDATE questions SET question_text = ?, q_type = ? WHERE id = ?', array($text, $type, $questionId));
        }
        ex('DELETE FROM options WHERE question_id = ?', array($questionId));
        $qid = $questionId;
    } else {
        $qid = ex('INSERT INTO questions (course_id, q_type, question_text, image_path, created_by) VALUES (?,?,?,?,?)',
            array($courseId, $type, $text, $imagePath, $createdBy));
    }
    foreach ($clean as $i => $o) {
        ex('INSERT INTO options (question_id, option_text, is_correct) VALUES (?,?,?)', array($qid, $o, $i === $correct ? 1 : 0));
    }
    return null;
}

// Validates and stores an uploaded question image. Returns array(path|null, error|null).
function store_question_image($file) {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array(null, null);
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return array(null, 'The image could not be uploaded.');
    }
    if ($file['size'] > 1024 * 1024) {
        return array(null, 'The image is larger than 1 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif');
    if (!$info || !isset($types[$info[2]])) {
        return array(null, 'Only JPG, PNG or GIF images are allowed.');
    }
    $dir = ROOT . '/uploads/questions';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return array(null, 'The image could not be saved.');
    }
    return array('uploads/questions/' . $name, null);
}
