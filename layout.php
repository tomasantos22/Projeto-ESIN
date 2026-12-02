<?php
require_once __DIR__ . '/auth.php';

function page_header($title) {
    $f = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Gym Manager</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="top">
  <a class="brand" href="index.php">Gym Manager</a>
  <nav>
    <a href="classes.php">Classes</a>
    <a href="staff.php">Staff</a>
    <a href="equipment.php">Equipment</a>
<?php if (user()): ?>
    <a href="book_training.php">Book training</a>
    <a href="book_nutrition.php">Book nutrition</a>
    <a href="my.php">My bookings</a>
<?php if (has_role('Trainer')): ?><a href="trainer.php">Trainer area</a><?php endif; ?>
<?php if (has_role('Nutritionist')): ?><a href="nutritionist.php">Nutritionist area</a><?php endif; ?>
<?php if (has_role('Administrator')): ?><a href="admin.php">Admin</a><?php endif; ?>
    <a href="profile.php">Profile (<?= e(user()['name']) ?>)</a>
    <form method="post" action="logout.php" class="inline"><?= csrf_field() ?><button class="link">Log out</button></form>
<?php else: ?>
    <a href="login.php">Log in</a>
    <a href="register.php">Register</a>
<?php endif; ?>
  </nav>
</header>
<main>
<?php if ($f): ?><p class="flash <?= e($f[1]) ?>"><?= e($f[0]) ?></p><?php endif; ?>
<h1><?= e($title) ?></h1>
<?php
}

function page_footer() {
?>
</main>
<footer>Gym Manager &middot; ESIN 2026/27 &middot; Group A7</footer>
</body>
</html>
<?php
}

function admin_nav() {
    echo '<p class="subnav"><a href="admin.php">Users</a> <a href="admin_classes.php">Classes &amp; sessions</a> <a href="admin_equipment.php">Equipment</a></p>';
}

function errors_box($errors) {
    if ($errors) {
        echo '<ul class="flash err">';
        foreach ($errors as $er) echo '<li>' . e($er) . '</li>';
        echo '</ul>';
    }
}
