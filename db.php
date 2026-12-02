<?php
// Single PDO connection (SQLite). If the file does not exist yet, it is created from the SQL scripts.
function db() {
    static $db = null;
    if ($db === null) {
        $path = __DIR__ . '/../database/gym.db';
        $isNew = !file_exists($path);
        $db = new PDO('sqlite:' . $path);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys = ON');
        if ($isNew) {
            $db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
            $db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
        }
    }
    return $db;
}

// Prepared statement helper: always use placeholders, never concatenate user input.
function q($sql, $params = array()) {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
