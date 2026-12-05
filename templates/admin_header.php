<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$pageTitle = $pageTitle ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - Gym Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="/admin/dashboard.php">Gym Admin</a>
        <div class="navbar-nav">
            <a class="nav-link" href="/admin/classes.php">Aulas</a>
            <a class="nav-link" href="/admin/sessions.php">Sessões</a>
            <a class="nav-link" href="/admin/assignments.php">Treinadores</a>
            <a class="nav-link" href="/admin/equipment.php">Equipamento</a>
            <a class="nav-link" href="/admin/users.php">Utilizadores</a>
        </div>
    </div>
</nav>

<div class="container my-4">
<?php foreach (takeMessages() as $message): ?>
    <div class="alert alert-<?= $message['type'] === 'error' ? 'danger' : 'success' ?>">
        <?= e($message['text']) ?>
    </div>
<?php endforeach; ?>