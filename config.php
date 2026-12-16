<?php
// Federal Polytechnic Idah CBT Portal - settings. Edit this file, then reload the page.
return [
    'site_name' => 'Federal Polytechnic Idah CBT Portal',
    'motto'     => 'Technology for Self Reliance',
    'debug'     => true,                 // set to false on the real server

    // ---- Database: 'sqlite' (no setup, one file) or 'mysql' (XAMPP / phpMyAdmin) ----
    'db_driver'   => 'mysql',
    'sqlite_path' => __DIR__ . '/data/cbt.sqlite',
    'mysql_host'  => '127.0.0.1',
    'mysql_port'  => 3306,
    'mysql_name'  => 'fpi_cbt',          // create this empty database in phpMyAdmin first
    'mysql_user'  => 'root',
    'mysql_pass'  => '',

    'timezone'          => 'Africa/Lagos',
    'default_password'  => 'ChangeMe@123',   // given to new users; they must change it at first login
    'max_failed_logins' => 10,
    'lock_minutes'      => 15,
    'idle_timeout_minutes' => 30,

    // ---- Exams only on lab computers ----
    // false while developing. On the real lab server set true and list the lab network,
    // e.g. ['192.168.10.0/24']. Phones are always view-only whatever this says.
    'enforce_lab_only' => false,
    'lab_networks'     => ['127.0.0.0/8', '::1'],
    'trust_proxy'      => false,             // true only if behind a reverse proxy

    // Web path of the portal, e.g. '/cbt_portal'. null = detect automatically.
    'base_url' => null,

    // Grade scale: [minimum %, grade, remark]. Confirm with the school's approved scheme.
    'grade_scale' => [
        [75, 'A',  'Distinction'], [70, 'AB', 'Upper Credit'], [65, 'B', 'Credit'],
        [60, 'BC', 'Credit'],      [55, 'C',  'Merit'],        [50, 'CD', 'Merit'],
        [45, 'D',  'Pass'],        [40, 'E',  'Marginal Pass'], [0,  'F',  'Fail'],
    ],
];
