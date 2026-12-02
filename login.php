<?php
require_once 'includes/layout.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $u = q('SELECT id, name, password FROM User WHERE email = ?', array(trim($_POST['email'] ?? '')))->fetch();
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = array('id' => (int)$u['id'], 'name' => $u['name']);
        flash('Welcome, ' . $u['name'] . '!');
        redirect('index.php');
    }
    $error = 'Wrong email or password.';
}
page_header('Log in');
errors_box($error ? array($error) : array());
?>
<form method="post" class="box">
  <?= csrf_field() ?>
  <label for="email">Email</label><input type="email" id="email" name="email" required>
  <label for="password">Password</label><input type="password" id="password" name="password" required>
  <button>Log in</button>
</form>
<p class="muted">Demo: admin@gym.pt, rita@gym.pt, sofia@gym.pt, joao@gym.pt (password: demo1234)</p>
<?php page_footer();
