# Federal Polytechnic Idah CBT Portal (PHP version)

HTML + CSS + JavaScript front end, PHP back end, MySQL (or SQLite) database.
No framework and no Composer: copy the folder, set up, run.

## Features

**Departmental test system:** the portal is for continuous-assessment tests set by a department. A course belongs to a department and only students of that department can be added as candidates. The course lecturer creates the test, publishes it, sets the batch and adds the candidates. The Admin does not set questions or tests; the Admin manages users and courses, assigns lecturers, can look at tests and results, and reads the audit log.

* Login with registration / staff number, lock after 5 wrong passwords, one active session per user,
  30-minute idle logout, forced password change on first login
* Three roles: Student (takes tests), Lecturer (sets, publishes and marks results of tests), Admin (looks after people and courses)
* Users: add one, bulk upload (Excel .xlsx or CSV), reset password, disable
* Courses (assigned to lecturers) and a question bank: add / edit / delete, optional image, import from Excel or CSV
* Tests: Test (continuous assessment) or repeatable Practice test; duration, number of questions, marks, pass mark,
  random pick and shuffle per student, instant or held score release
* Batches: venue + time slot, add candidates by department/level or by pasting registration numbers
* Test screen: server-controlled timer, autosave on every click, question navigator, flag, resume after
  power or network failure, auto-submit when time ends
* Automatic marking, then the student sees full name, registration number, score out of the total marks
* Result sheets per test / batch: S/N, reg. number, surname, other names, score, total;
  **Excel (.xlsx) download**, CSV, **print / Save as PDF**; highest, lowest and average score, and per-question analysis
* Failure tools for the lecturer or Admin: extend time, submit now, reset a session
* Audit log (Admin)
* Tests only on lab computers: phones can log in and view timetable and results but cannot start an test

## Set up on Windows with XAMPP (recommended for the lab)

1. Install XAMPP. Start **Apache** (and **MySQL** if you will use MySQL).
2. Copy the `cbt_portal` folder to `C:\xampp\htdocs\`.
3. Open http://localhost/cbt_portal/check.php  - every line should say OK. If "ZIP extension" shows a
   problem: open `C:\xampp\php\php.ini`, remove the `;` before `extension=zip`, restart Apache.
4. Open http://localhost/cbt_portal/install.php, choose the admin password, keep "demo data" ticked, press Install.
5. Delete `install.php` (and later `check.php`), then log in at http://localhost/cbt_portal/

### Use MySQL instead of SQLite
In phpMyAdmin create an empty database called `fpi_cbt`. In `config.php` set `'db_driver' => 'mysql'`
(and the user/password if you changed them). Then run install.php.

## Quick try without XAMPP (also works in Termux: `pkg install php`)

    cd cbt_portal
    php -S 0.0.0.0:8000

Open http://localhost:8000/check.php then /install.php. (The built-in server does not read .htaccess, so use it for testing only; do not use it for real tests.) Other computers on the same network use
http://YOUR-IP:8000/ (find the IP with `ipconfig` / `ifconfig`).

## Demo logins (password Demo@12345) if demo data was installed

| Role         | Number                                   |
|--------------|------------------------------------------|
| Lecturer     | FPI/STAFF/001                            |
| Students     | FPI/ND/CST/24/001 ... 006                |
| Admin        | the number and password you chose at install |

Demo data contains CSC 211 (12 questions) with an test open all day today, and GNS 201 with a practice test.
Delete demo users before real use.

## Try the whole flow in 5 minutes

1. Log in as student `FPI/ND/CST/24/001` on a computer browser -> Dashboard -> START on CSC 211 -> answer -> Submit -> see score.
2. Log out. Log in as lecturer `FPI/STAFF/001` -> Results -> CSC 211 -> Download Excel / Print.
3. Log in as the Admin -> Tests -> Sessions to reset a student; Courses to add a course.
4. Open the portal from a phone: you can log in and view, but START is disabled.

## Settings (config.php)

| Setting            | Meaning |
|--------------------|---------|
| db_driver          | `sqlite` or `mysql` |
| enforce_lab_only   | `true` on the real server: test actions only from `lab_networks` |
| lab_networks       | e.g. `['192.168.10.0/24']` = the lab's network |
| default_password   | password for newly created users |
| grade_scale        | grade bands; confirm with the school's approved scheme |
| debug              | set `false` when live |
| base_url           | only if the web path is not detected, e.g. `/cbt_portal` |

## Logo and colours

Logo: `assets/img/logo.png` (replace with a larger copy for sharper print).
Colours: top of `assets/css/style.css` (the `:root` block), sampled from the school logo (navy #2D2B65).

## Security notes

* Delete `install.php` and `check.php` after setup.
* Keep `includes/` and `data/` closed to the web (the .htaccess files do this on Apache).
* Use HTTPS if the portal is reachable outside the lab.
* Passwords are hashed; answer keys never go to the browser; marking happens only on the server.

## Folder map

    index.php login.php logout.php change_password.php   install.php check.php   config.php
    student/   dashboard, instructions, start, test, api_save, api_submit, result, results
    staff/     dashboard, courses, questions, question_form, question_import, tests, exam_form,
               batches, batch_candidates, attempts, results, results_export, results_print
    admin/     users, audit
    includes/  bootstrap (settings, security), db, layout, exam_functions, question_functions, xlsx, demo, schema_*.sql
    assets/    css, js/exam.js, img    uploads/   question images    data/   SQLite file
"# FPI-CBT1" 
"# FPI-CBT1" 
"# FPI-CBT" 
"# FPI-CBT" 
"# FPI-CBT" 
