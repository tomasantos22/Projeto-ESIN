<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/utils.php';

$users = getDatabaseConnection()->query('SELECT name, email FROM User')->fetchAll();
foreach ($users as $user) {
    echo '<p>' . e($user['name']) . ' — ' . e($user['email']) . '</p>';
}