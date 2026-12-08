<?php
declare(strict_types=1);

// Include required files
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';

$errors = [];

$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token
    verifyCsrf();

    // Get form data
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validate name
    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Please enter a valid name.';
    }

    // Validate email
    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 254
    ) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Validate phone
    if (strlen($phone) > 30) {
        $errors[] = 'Phone number is too long.';
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = 'Password must have at least 8 characters.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    // Register user if there are no validation errors
    if (empty($errors)) {

        $db = getDatabaseConnection();

        try {

            // Check if email already exists
            $stmt = $db->prepare(
                'SELECT id FROM User WHERE email = ?'
            );

            $stmt->execute([$email]);

            if ($stmt->fetch()) {

                $errors[] = 'This email is already registered.';

            } else {

                // Hash password
                $passwordHash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Start transaction
                $db->beginTransaction();

                // Insert user
                $stmt = $db->prepare(
                    'INSERT INTO User (name, phone, email, password_hash)
                     VALUES (?, ?, ?, ?)'
                );

                $stmt->execute([
                    $name,
                    $phone !== '' ? $phone : null,
                    $email,
                    $passwordHash
                ]);

                // Get new user ID
                $userId = (int) $db->lastInsertId();

                // Create Member profile
                $stmt = $db->prepare(
                    'INSERT INTO Member (id, registration_date)
                     VALUES (?, ?)'
                );

                $stmt->execute([
                    $userId,
                    date('Y-m-d')
                ]);

                // Confirm transaction
                $db->commit();

                // Success message
                addMessage(
                    'success',
                    'Registration successful! You can now log in.'
                );

                redirect('/login.php');
            }

        } catch (PDOException $e) {

            // Undo changes if something goes wrong
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            // Save error in server log
            error_log($e->getMessage());

            $errors[] = 'Registration could not be completed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | Gym Management</title>

    <link rel="stylesheet" href="/css/style.css">
</head>

<body>

<main class="auth-container">

    <h1>Create an Account</h1>

    <p>Join our gym community!</p>

    <!-- Display errors -->
    <?php if (!empty($errors)): ?>

        <div class="error">

            <?php foreach ($errors as $error): ?>

                <p><?= e($error) ?></p>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <!-- Registration form -->
    <form method="POST" action="/register.php">

        <?php csrfField(); ?>

        <label for="name">Full Name</label>

        <input
            type="text"
            id="name"
            name="name"
            value="<?= e($name) ?>"
            maxlength="100"
            required
        >


        <label for="email">Email</label>

        <input
            type="email"
            id="email"
            name="email"
            value="<?= e($email) ?>"
            maxlength="254"
            required
        >


        <label for="phone">Phone Number</label>

        <input
            type="tel"
            id="phone"
            name="phone"
            value="<?= e($phone) ?>"
            maxlength="30"
        >


        <label for="password">Password</label>

        <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            required
        >


        <label for="confirm_password">Confirm Password</label>

        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            minlength="8"
            required
        >


        <button type="submit">
            Register
        </button>

    </form>


    <p>
        Already have an account?
        <a href="/login.php">Log in</a>
    </p>

</main>

</body>
</html>
