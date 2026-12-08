
<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$error = '';
$email = '';

// If the user is already logged in, redirect according to their role.
if (isLoggedIn()) {
    if (currentUserHasRole('admin')) {
        redirect('/admin/dashboard.php');
    } elseif (currentUserHasRole('trainer')) {
        redirect('/trainer/dashboard.php');
    } elseif (currentUserHasRole('nutritionist')) {
        redirect('/nutritionist/dashboard.php');
    } elseif (currentUserHasRole('member')) {
        redirect('/member/dashboard.php');
    } else {
        logoutUser();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !is_string($password) ||
        $password === ''
    ) {
        $error = 'Invalid email or password.';
    } else {
        $userId = checkCredentials($email, $password);

        if ($userId !== null) {
            loginUser($userId);

            if (currentUserHasRole('admin')) {
                redirect('/admin/dashboard.php');
            } elseif (currentUserHasRole('trainer')) {
                redirect('/trainer/dashboard.php');
            } elseif (currentUserHasRole('nutritionist')) {
                redirect('/nutritionist/dashboard.php');
            } elseif (currentUserHasRole('member')) {
                redirect('/member/dashboard.php');
            } else {
                logoutUser();
                $error = 'Your account has no assigned role.';
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gym Management</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>

    <main>
        <h1>Login</h1>

        <?php if ($error !== ''): ?>
            <p class="error">
                <?= e($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="/login.php">
            <?php csrfField() ?>

            <div>
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= e($email) ?>"
                    required
                >
            </div>

            <div>
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >
            </div>

            <button type="submit">Login</button>
        </form>

        <p>
            Don't have an account?
            <a href="/register.php">Register here</a>
        </p>
    </main>

</body>
</html>
