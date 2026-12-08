<?php

$dbPath = __DIR__ . '/../database/gym.sqlite';

$pdo = new PDO('sqlite:' . $dbPath);

$pdo->setAttribute(
    PDO::ATTR_ERRMODE,
    PDO::ERRMODE_EXCEPTION
);

$pdo->exec('PRAGMA foreign_keys = ON');
