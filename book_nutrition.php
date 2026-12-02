<?php
require_once 'includes/layout.php';
require_role('Member');
$uid = user()['id'];
$nutris = q('SELECT u.id, u.name, n.specialization FROM Nutritionist n JOIN User u ON u.id = n.id WHERE n.id != ? ORDER BY u.name', array($uid))->fetchAll();
$ids = array_column($nutris, 'id');
$errors = array();
$v = array('nutritionist' => 0, 'date' => '', 'start' => '', 'end' => '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $v['nutritionist'] = (int)($_POST['nutritionist'] ?? 0);
    $v['date'] = (string)($_POST['date'] ?? '');
    $v['start'] = (string)($_POST['start'] ?? '');
    $v['end'] = (string)($_POST['end'] ?? '');
    if (!in_array($v['nutritionist'], $ids)) $errors[] = 'Choose a valid nutritionist.';
    if (!valid_date($v['date']) || $v['date'] < date('Y-m-d')) $errors[] = 'Choose a valid date (today or later).';
    if (!valid_time($v['start']) || !valid_time($v['end'])) $errors[] = 'Choose valid times.';
    elseif ($v['end'] <= $v['start']) $errors[] = 'The end time must be after the start time.';
    if (!$errors && q("SELECT 1 FROM Nutrition_Consultation WHERE (nutritionist = ? OR member = ?) AND date = ? AND status != 'Cancelled'
                       AND start_time < ? AND end_time > ?", array($v['nutritionist'], $uid, $v['date'], $v['end'], $v['start']))->fetch())
        $errors[] = 'You or the nutritionist already have a consultation at that time.';
    if (!$errors) {
        q("INSERT INTO Nutrition_Consultation(date, start_time, end_time, status, member, nutritionist) VALUES (?, ?, ?, 'Scheduled', ?, ?)",
          array($v['date'], $v['start'], $v['end'], $uid, $v['nutritionist']));
        flash('Consultation booked.');
        redirect('my.php');
    }
}
page_header('Book a nutrition consultation');
errors_box($errors);
?>
<form method="post" class="box">
  <?= csrf_field() ?>
  <label for="nutritionist">Nutritionist</label>
  <select id="nutritionist" name="nutritionist" required>
<?php foreach ($nutris as $n): ?><option value="<?= (int)$n['id'] ?>"<?= $v['nutritionist'] === (int)$n['id'] ? ' selected' : '' ?>><?= e($n['name']) ?> — <?= e($n['specialization']) ?></option><?php endforeach; ?>
  </select>
  <label for="date">Date</label><input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['date']) ?>" required>
  <label for="start">Start time</label><input type="time" id="start" name="start" value="<?= e($v['start']) ?>" required>
  <label for="end">End time</label><input type="time" id="end" name="end" value="<?= e($v['end']) ?>" required>
  <button>Book consultation</button>
</form>
<?php page_footer();
