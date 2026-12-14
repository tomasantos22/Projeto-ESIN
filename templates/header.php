<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// Permite definir um título diferente em cada página
$pageTitle = $pageTitle ?? 'GRIND | Gym';
$mainClass = $mainClass ?? 'page-main';
?>

<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?></title>

    <link rel="stylesheet" href="/css/style.css">
</head>

<body>

    <?php require __DIR__ . '/navigation.php'; ?>

    <main class="<?= e($mainClass) ?>">
