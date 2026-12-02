<?php
require_once 'includes/layout.php';
require_role();
$uid = user()['id'];
$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'details') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Name is required (max. 100 characters).';
        if ($phone !== '' && !preg_match('/^[0-9+ ]{9,15}$/', $phone)) $errors[] = 'Invalid phone number.';
        if (!$errors) {
            q('UPDATE User SET name = ?, phone = ? WHERE id = ?', array($name, $phone === '' ? null : $phone, $uid));
            $_SESSION['user']['name'] = $name;
            flash('Profile updated.'); redirect('profile.php');
        }
    } elseif ($action === 'password') {
        $row = q('SELECT password FROM User WHERE id = ?', array($uid))->fetch();
        if (!password_verify((string)($_POST['current'] ?? ''), $row['password'])) $errors[] = 'Current password is wrong.';
        if (strlen((string)($_POST['new'] ?? '')) < 8) $errors[] = 'The new password must have at least 8 characters.';
        if (!$errors) {
            q('UPDATE User SET password = ? WHERE id = ?', array(password_hash($_POST['new'], PASSWORD_DEFAULT), $uid));
            flash('Password changed.'); redirect('profile.php');
        }
    } elseif ($action === 'Trainer' || $action === 'Nutritionist') {
        require_role($action);
        $spec = trim($_POST['specialization'] ?? '');
        $bio = trim($_POST['biography'] ?? '');
        if (mb_strlen($spec) > 100 || mb_strlen($bio) > 1000) $errors[] = 'Text is too long.';
        if (!$errors) {
            q("UPDATE $action SET specialization = ?, biography = ? WHERE id = ?", array($spec, $bio, $uid));
            flash('Professional profile updated.'); redirect('profile.php');
        }
    }
}
$u = q('SELECT name, phone, email FROM User WHERE id = ?', array($uid))->fetch();
page_header('My profile');
errors_box($errors);
?>
<p class="muted">Email: <?= e($u['email']) ?> &middot; Roles: <?= e(implode(', ', roles())) ?></p>
<form method="post" class="box"><?= csrf_field() ?><input type="hidden" name="action" value="details">
  <label for="name">Name</label><input type="text" id="name" name="name" value="<?= e($u['name']) ?>" required>
  <label for="phone">Phone</label><input type="text" id="phone" name="phone" value="<?= e($u['phone']) ?>">
  <button>Save</button></form>
<form method="post" class="box"><?= csrf_field() ?><input type="hidden" name="action" value="password">
  <label for="current">Current password</label><input type="password" id="current" name="current" required>
  <label for="new">New password</label><input type="password" id="new" name="new" required>
  <button>Change password</button></form>
<?php foreach (array('Trainer', 'Nutritionist') as $role): if (has_role($role)):
    $p = q("SELECT specialization, biography FROM $role WHERE id = ?", array($uid))->fetch(); ?>
<form method="post" class="box"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $role ?>">
  <h3><?= $role ?> profile</h3>
  <label for="spec_<?= $role ?>">Specialization</label><input type="text" id="spec_<?= $role ?>" name="specialization" value="<?= e($p['specialization']) ?>">
  <label for="bio_<?= $role ?>">Biography</label><textarea id="bio_<?= $role ?>" name="biography" rows="4"><?= e($p['biography']) ?></textarea>
  <button>Save</button></form>
<?php endif; endforeach; ?>
<?php page_footer();
