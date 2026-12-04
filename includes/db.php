<?php
declare(strict_types=1);

/**
 * Returns the single PDO connection to the SQLite database.
 * The connection is created once per request and reused.
 */
function getDatabaseConnection(): PDO
{
    static $db = null;

    if ($db === null) {
        $db = new PDO('sqlite:' . __DIR__ . '/../database/gym.db');

        // Throw exceptions on SQL errors (including trigger RAISE messages)
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Rows come back as associative arrays: $row['name']
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // SQLite only enforces foreign keys if this is set on every connection
        $db->exec('PRAGMA foreign_keys = ON');
    }

    return $db;
}