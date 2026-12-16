<?php
// Database access (PDO). Works with SQLite or MySQL depending on config.php.
function db() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $opts = array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    );
    if (cfg('db_driver') === 'mysql') {
        $dsn = 'mysql:host=' . cfg('mysql_host') . ';port=' . cfg('mysql_port') . ';dbname=' . cfg('mysql_name') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, cfg('mysql_user'), cfg('mysql_pass'), $opts);
    } else {
        $path = cfg('sqlite_path');
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $path, null, null, $opts);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }
    return $pdo;
}

// All rows
function q($sql, $params = array()) {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

// One row or null
function q1($sql, $params = array()) {
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    return $row === false ? null : $row;
}

// Run INSERT/UPDATE/DELETE; returns last insert id
function ex($sql, $params = array()) {
    $st = db()->prepare($sql);
    $st->execute($params);
    return (int) db()->lastInsertId();
}

function db_table_exists($name) {
    try {
        q('SELECT 1 FROM ' . $name . ' LIMIT 1');
        return true;
    } catch (Exception $e) {
        return false;
    }
}
