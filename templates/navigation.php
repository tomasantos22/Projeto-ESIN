<nav>
    <a href="/index.php">Home</a>

    <?php if (isLoggedIn()): ?>

        <?php if (currentUserHasRole('admin')): ?>
            <a href="/admin/dashboard.php">Dashboard</a>

        <?php elseif (currentUserHasRole('trainer')): ?>
            <a href="/trainer/dashboard.php">Dashboard</a>

        <?php elseif (currentUserHasRole('nutritionist')): ?>
            <a href="/nutritionist/dashboard.php">Dashboard</a>

        <?php elseif (currentUserHasRole('member')): ?>
            <a href="/member/dashboard.php">Dashboard</a>
        <?php endif; ?>

        <form method="POST" action="/logout.php">
            <?php csrfField(); ?>
            <button type="submit">Logout</button>
        </form>

    <?php else: ?>

        <a href="/login.php">Login</a>
        <a href="/register.php">Register</a>

    <?php endif; ?>
</nav>