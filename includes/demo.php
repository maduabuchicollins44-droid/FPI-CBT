<?php
// Demo data so the portal can be tried straight away. Password for all demo users: Demo@12345
function install_demo_data() {
    $pw = password_hash('Demo@12345', PASSWORD_DEFAULT);
    $now = now_str();
    $cs = ex('INSERT INTO departments (name, school) VALUES (?,?)', array('Computer Science', 'School of Technology'));
    ex('INSERT INTO departments (name, school) VALUES (?,?)', array('Statistics', 'School of Technology'));
    $mk = function ($no, $name, $role, $dept, $level) use ($pw, $now) {
        return ex('INSERT INTO users (reg_no, full_name, password_hash, role, department_id, level, must_change_password, created_at) VALUES (?,?,?,?,?,?,0,?)',
            array($no, $name, $pw, $role, $dept, $level, $now));
    };
    $lec = $mk('FPI/STAFF/001', 'OJO Adewale', 'lecturer', $cs, null);
    $studs = array();
    $names = array('ADAMU Musa', 'OCHE Grace', 'IBRAHIM Aisha', 'ENEOJO David', 'ATTAH Blessing', 'USMAN Halima');
    foreach ($names as $i => $n) {
        $studs[] = $mk('FPI/ND/CST/24/00' . ($i + 1), $n, 'student', $cs, 'ND1');
    }
    $c1 = ex('INSERT INTO courses (code, title, department_id, level, semester, lecturer_id) VALUES (?,?,?,?,?,?)', array('CSC 211', 'Programming II', $cs, 'ND1', 'First', $lec));
    $c2 = ex('INSERT INTO courses (code, title, department_id, level, semester, lecturer_id) VALUES (?,?,?,?,?,?)', array('GNS 201', 'Use of English', $cs, 'ND1', 'First', $lec));

    $csc = array(
        array('Which keyword defines a function in Python?', array('function', 'def', 'func', 'define'), 1),
        array('Which symbol starts a comment in Python?', array('//', '#', '/*', '--'), 1),
        array('What is the output of print(2 ** 3)?', array('6', '8', '9', '23'), 1),
        array('Which data type stores True or False?', array('int', 'str', 'bool', 'float'), 2),
        array('Which function returns the length of a list?', array('size()', 'count()', 'len()', 'length()'), 2),
        array('Which loop repeats while a condition is true?', array('for', 'while', 'foreach', 'repeat'), 1),
        array('How do you start a list in Python?', array('( )', '{ }', '[ ]', '< >'), 2),
        array('Which keyword is used to handle errors?', array('catch', 'try', 'error', 'handle'), 1),
        array('What does the input() function do?', array('Prints text', 'Reads text typed by the user', 'Opens a file', 'Ends the program'), 1),
        array('Python is an interpreted language.', array('True', 'False'), 0),
        array('Which operator checks if two values are equal?', array('=', '==', '!=', '=>'), 1),
        array('Which keyword exits a loop early?', array('stop', 'exit', 'break', 'return loop'), 2),
    );
    foreach ($csc as $q) {
        save_question($c1, $q[0], $q[1], $q[2], $lec);
    }
    $gns = array(
        array('Choose the correct word: She ___ to school every day.', array('go', 'goes', 'going', 'gone'), 1),
        array('The plural of "child" is ___.', array('childs', 'children', 'childrens', 'childes'), 1),
        array('Which sentence is correct?', array('He have a book.', 'He has a book.', 'He having a book.', 'He haves a book.'), 1),
        array('The opposite of "ancient" is ___.', array('old', 'modern', 'historic', 'past'), 1),
        array('A noun names a person, place or thing.', array('True', 'False'), 0),
        array('Choose the correct spelling.', array('Recieve', 'Receive', 'Receve', 'Receeve'), 1),
        array('Which word is a verb?', array('Quickly', 'Run', 'Happy', 'Table'), 1),
        array('"Beautiful" is a(n) ___.', array('noun', 'adjective', 'verb', 'adverb'), 1),
    );
    foreach ($gns as $q) {
        save_question($c2, $q[0], $q[1], $q[2], $lec);
    }

    $e1 = ex('INSERT INTO exams (course_id, title, exam_type, duration_min, total_questions, marks_per_question, pass_mark, instructions, shuffle, show_score, status, session_name, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        array($c1, 'CSC 211 First Semester Test', 'ca', 20, 10, 2, 40, 'Answer all questions.', 1, 1, 'published', '2026/2027', $lec));
    $e2 = ex('INSERT INTO exams (course_id, title, exam_type, duration_min, total_questions, marks_per_question, pass_mark, instructions, shuffle, show_score, status, session_name, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
        array($c2, 'GNS 201 Practice Test', 'practice', 10, 6, 1, 40, 'This is a practice test. You may repeat it.', 1, 1, 'published', '2026/2027', $lec));
    $day = date('Y-m-d');
    $b1 = ex('INSERT INTO exam_batches (exam_id, venue, start_time, end_time, capacity) VALUES (?,?,?,?,?)',
        array($e1, 'CBT Lab A', $day . ' 06:00:00', $day . ' 23:59:00', 100));
    $b2 = ex('INSERT INTO exam_batches (exam_id, venue, start_time, end_time, capacity) VALUES (?,?,?,?,?)',
        array($e2, 'CBT Lab B', $day . ' 06:00:00', date('Y-m-d', strtotime('+7 days')) . ' 23:59:00', 100));
    foreach ($studs as $s) {
        ex('INSERT INTO batch_candidates (batch_id, user_id) VALUES (?,?)', array($b1, $s));
        ex('INSERT INTO batch_candidates (batch_id, user_id) VALUES (?,?)', array($b2, $s));
    }
}
