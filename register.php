<?php
require_once 'includes/layout.php';
$errors = array();
$name = $email = $phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pw = (string)($_POST['password'] ?? '');
    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Name is required (max. 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if ($phone !== '' && !preg_match('/^[0-9+ ]{9,15}$/', $phone)) $errors[] = 'Invalid phone number.';
    if (strlen($pw) < 8) $errors[] = 'The password must have at least 8 characters.';
    if (!$errors && q('SELECT 1 FROM User WHERE email = ?', array($email))->fetch()) $errors[] = 'This email is already registered.';
    if (!$errors) {
        $db = db();
        $db->beginTransaction();
        q('INSERT INTO User(name, phone, email, password) VALUES (?, ?, ?, ?)',
          array($name, $phone === '' ? null : $phone, $email, password_hash($pw, PASSWORD_DEFAULT)));
        q('INSERT INTO Member(id) VALUES (?)', array($db->lastInsertId()));
        $db->commit();
        flash('Account created. You can now log in.');
        redirect('login.php');
    }
}
page_header('Register');
errors_box($errors);
?>
<form method="post" class="box">
  <?= csrf_field() ?>
  <label for="name">Name</label><input type="text" id="name" name="name" value="<?= e($name) ?>" required>
  <label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($email) ?>" required>
  <label for="phone">Phone (optional)</label><input type="text" id="phone" name="phone" value="<?= e($phone) ?>">
  <label for="password">Password (min. 8 characters)</label><input type="password" id="password" name="password" required>
  <button>Create account</button>
</form>
<?php page_footer();
