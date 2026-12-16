<?php
// Exam engine helpers: access rules, marking, results data.

function exam_state_for_batch($batch, $attemptStatus) {
    $t = time();
    $start = strtotime($batch['start_time']);
    $end = strtotime($batch['end_time']);
    if (in_array($attemptStatus, array('submitted', 'marked', 'published'), true)) {
        return 'done';
    }
    if ($attemptStatus === 'in_progress' && $t <= $end + 86400) {
        return 'open';
    }
    if ($t < $start) {
        return 'soon';
    }
    if ($t > $end) {
        return 'closed';
    }
    return 'open';
}

// The batch row (with exam and course info) if this student is a candidate of it
function candidate_batch($batchId, $userId) {
    return q1('SELECT b.id AS batch_id, b.venue, b.start_time, b.end_time,
                      e.id AS exam_id, e.title, e.exam_type, e.duration_min, e.total_questions,
                      e.marks_per_question, e.pass_mark, e.instructions, e.shuffle, e.show_score,
                      e.status AS exam_status, c.code AS course_code, c.title AS course_title
               FROM exam_batches b
               JOIN exams e ON e.id = b.exam_id
               JOIN courses c ON c.id = e.course_id
               JOIN batch_candidates bc ON bc.batch_id = b.id
               WHERE b.id = ? AND bc.user_id = ?', array($batchId, $userId));
}

// Marks an attempt and stores the score out of the total marks of the test. Safe to call twice.
function finalize_attempt($attemptId) {
    $a = q1('SELECT a.id, a.ends_at, e.marks_per_question, e.show_score
             FROM attempts a JOIN exams e ON e.id = a.exam_id
             WHERE a.id = ? AND a.status = ?', array($attemptId, 'in_progress'));
    if (!$a) {
        return false;
    }
    $cnt = q1('SELECT COUNT(*) AS n FROM attempt_questions WHERE attempt_id = ?', array($attemptId));
    $nq = (int) $cnt['n'];
    $ok = q1('SELECT COUNT(*) AS n FROM responses r
              JOIN options o ON o.id = r.option_id
              WHERE r.attempt_id = ? AND o.question_id = r.question_id AND o.is_correct = 1', array($attemptId));
    $mpq = (float) $a['marks_per_question'];
    $score = round((int) $ok['n'] * $mpq, 2);
    $total = round($nq * $mpq, 2);
    $pct = $total > 0 ? round($score / $total * 100, 2) : 0;
    $status = ((int) $a['show_score'] === 1) ? 'published' : 'marked';
    $submitted = now_str();
    if ($a['ends_at'] && $a['ends_at'] < $submitted) {
        $submitted = $a['ends_at'];
    }
    ex('UPDATE attempts SET submitted_at = ?, status = ?, score = ?, total = ?, percentage = ?, grade = ?
        WHERE id = ? AND status = ?', array($submitted, $status, $score, $total, $pct, null, $attemptId, 'in_progress'));
    return true;
}

// Submits every attempt whose time has run out (students who closed the browser)
function finalize_expired($userId = null, $examId = null) {
    $sql = 'SELECT id FROM attempts WHERE status = ? AND ends_at < ?';
    $params = array('in_progress', now_str());
    if ($userId !== null) {
        $sql .= ' AND user_id = ?';
        $params[] = $userId;
    }
    if ($examId !== null) {
        $sql .= ' AND exam_id = ?';
        $params[] = $examId;
    }
    foreach (q($sql, $params) as $row) {
        finalize_attempt((int) $row['id']);
    }
}

// Picks random questions from the course bank and fixes their order for this attempt
function build_attempt_questions($attemptId, $exam) {
    $qs = q('SELECT id FROM questions WHERE course_id = ? ORDER BY id', array($exam['course_id']));
    $ids = array();
    foreach ($qs as $r) {
        $ids[] = (int) $r['id'];
    }
    if ((int) $exam['shuffle'] === 1) {
        shuffle($ids);
    }
    $ids = array_slice($ids, 0, (int) $exam['total_questions']);
    $pos = 1;
    foreach ($ids as $qid) {
        $opts = q('SELECT id FROM options WHERE question_id = ? ORDER BY id', array($qid));
        $oids = array();
        foreach ($opts as $o) {
            $oids[] = (int) $o['id'];
        }
        if ((int) $exam['shuffle'] === 1) {
            shuffle($oids);
        }
        ex('INSERT INTO attempt_questions (attempt_id, question_id, position, option_order) VALUES (?,?,?,?)',
            array($attemptId, $qid, $pos, json_encode($oids)));
        $pos++;
    }
    return count($ids);
}

function questions_available($courseId) {
    $r = q1('SELECT COUNT(*) AS n FROM questions WHERE course_id = ?', array($courseId));
    return (int) $r['n'];
}

// Everything needed for result sheets, exports and the print page.
function results_data($examId, $batchId = 0, $includeAbsent = true) {
    $statuses = "('submitted','marked','published')";
    if ($batchId > 0) {
        $rows = q("SELECT u.id AS uid, u.reg_no, u.full_name, a.status, a.score, a.total, a.percentage, a.grade, a.submitted_at, b.venue
                   FROM attempts a JOIN users u ON u.id = a.user_id LEFT JOIN exam_batches b ON b.id = a.batch_id
                   WHERE a.exam_id = ? AND a.batch_id = ? AND a.status IN $statuses ORDER BY u.reg_no", array($examId, $batchId));
    } else {
        $rows = q("SELECT u.id AS uid, u.reg_no, u.full_name, a.status, a.score, a.total, a.percentage, a.grade, a.submitted_at, b.venue
                   FROM attempts a JOIN users u ON u.id = a.user_id LEFT JOIN exam_batches b ON b.id = a.batch_id
                   WHERE a.exam_id = ? AND a.status IN $statuses ORDER BY u.reg_no", array($examId));
    }
    $absent = array();
    if ($includeAbsent) {
        if ($batchId > 0) {
            $absent = q("SELECT DISTINCT u.id AS uid, u.reg_no, u.full_name FROM batch_candidates bc
                         JOIN exam_batches b ON b.id = bc.batch_id JOIN users u ON u.id = bc.user_id
                         WHERE b.exam_id = ? AND b.id = ?
                         AND u.id NOT IN (SELECT user_id FROM attempts WHERE exam_id = ? AND status IN $statuses)
                         ORDER BY u.reg_no", array($examId, $batchId, $examId));
        } else {
            $absent = q("SELECT DISTINCT u.id AS uid, u.reg_no, u.full_name FROM batch_candidates bc
                         JOIN exam_batches b ON b.id = bc.batch_id JOIN users u ON u.id = bc.user_id
                         WHERE b.exam_id = ?
                         AND u.id NOT IN (SELECT user_id FROM attempts WHERE exam_id = ? AND status IN $statuses)
                         ORDER BY u.reg_no", array($examId, $examId));
        }
    }
    return array('rows' => $rows, 'absent' => $absent, 'stats' => result_stats($rows, $examId));
}

function result_stats($rows, $examId) {
    $n = count($rows);
    $st = array('count' => $n, 'highest' => 0, 'lowest' => 0, 'average' => 0);
    if ($n === 0) {
        return $st;
    }
    $sum = 0;
    $hi = null;
    $lo = null;
    foreach ($rows as $r) {
        $p = (float) $r['score'];
        $sum += $p;
        $hi = ($hi === null) ? $p : max($hi, $p);
        $lo = ($lo === null) ? $p : min($lo, $p);
    }
    $st['highest'] = $hi;
    $st['lowest'] = $lo;
    $st['average'] = round($sum / $n, 2);
    return $st;
}

function question_analysis($examId) {
    $rows = q("SELECT aq.question_id AS qid, q.question_text, COUNT(*) AS shown,
                      SUM(CASE WHEN o.is_correct = 1 THEN 1 ELSE 0 END) AS correct
               FROM attempt_questions aq
               JOIN attempts a ON a.id = aq.attempt_id
               JOIN questions q ON q.id = aq.question_id
               LEFT JOIN responses r ON r.attempt_id = aq.attempt_id AND r.question_id = aq.question_id
               LEFT JOIN options o ON o.id = r.option_id
               WHERE a.exam_id = ? AND a.status IN ('submitted','marked','published')
               GROUP BY aq.question_id, q.question_text", array($examId));
    foreach ($rows as &$r) {
        $r['pct'] = (int) $r['shown'] > 0 ? round((int) $r['correct'] / (int) $r['shown'] * 100, 1) : 0;
    }
    unset($r);
    usort($rows, function ($a, $b) {
        return $a['pct'] <=> $b['pct'];
    });
    return $rows;
}

// Builds the table used by the Excel, CSV and print outputs
function result_table($exam, $data, $includeAbsent) {
    $table = array();
    $i = 1;
    foreach ($data['rows'] as $r) {
        $n = split_name($r['full_name']);
        $table[] = array($i++, $r['reg_no'], $n[0], $n[1], (float) $r['score'], (float) $r['total'], $r['submitted_at']);
    }
    if ($includeAbsent) {
        foreach ($data['absent'] as $r) {
            $n = split_name($r['full_name']);
            $table[] = array($i++, $r['reg_no'], $n[0], $n[1], 'ABSENT', '', '');
        }
    }
    return $table;
}
