<?php
require_once 'includes/layout.php';
require_role('Member');
$uid = user()['id'];
$trainers = q('SELECT u.id, u.name, t.specialization FROM Trainer t JOIN User u ON u.id = t.id WHERE t.id != ? ORDER BY u.name', array($uid))->fetchAll();
$equipment = q('SELECT * FROM Equipment WHERE availability = 1 ORDER BY name')->fetchAll();
$trainerIds = array_column($trainers, 'id');
$equipIds = array_column($equipment, 'equipment_id');
$errors = array();
$v = array('trainer' => 0, 'date' => '', 'start' => '', 'end' => '', 'eq' => array());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $v['trainer'] = (int)($_POST['trainer'] ?? 0);
    $v['date'] = (string)($_POST['date'] ?? '');
    $v['start'] = (string)($_POST['start'] ?? '');
    $v['end'] = (string)($_POST['end'] ?? '');
    $v['eq'] = is_array($_POST['equipment'] ?? null) ? array_map('intval', $_POST['equipment']) : array();

    if (!in_array($v['trainer'], $trainerIds)) $errors[] = 'Choose a valid trainer.';
    if (!valid_date($v['date']) || $v['date'] < date('Y-m-d')) $errors[] = 'Choose a valid date (today or later).';
    if (!valid_time($v['start']) || !valid_time($v['end'])) $errors[] = 'Choose valid times.';
    elseif ($v['end'] <= $v['start']) $errors[] = 'The end time must be after the start time.';
    if (array_diff($v['eq'], $equipIds)) $errors[] = 'Some selected equipment is not available.';

    if (!$errors) {
        if (q("SELECT 1 FROM Personal_Training_Session WHERE (trainer = ? OR member = ?) AND date = ? AND status != 'Cancelled'
               AND start_time < ? AND end_time > ?", array($v['trainer'], $uid, $v['date'], $v['end'], $v['start']))->fetch())
            $errors[] = 'You or the trainer already have a session at that time.';
        foreach ($v['eq'] as $eid) {
            if (q("SELECT 1 FROM Session_Equipment se JOIN Personal_Training_Session p ON p.personal_session_id = se.personal_training_session
                   WHERE se.equipment = ? AND p.date = ? AND p.status != 'Cancelled' AND p.start_time < ? AND p.end_time > ?",
                   array($eid, $v['date'], $v['end'], $v['start']))->fetch())
                $errors[] = 'Some equipment is already booked at that time.';
        }
    }
    if (!$errors) {
        $db = db();
        $db->beginTransaction();
        q("INSERT INTO Personal_Training_Session(date, start_time, end_time, status, member, trainer) VALUES (?, ?, ?, 'Scheduled', ?, ?)",
          array($v['date'], $v['start'], $v['end'], $uid, $v['trainer']));
        $sid = $db->lastInsertId();
        foreach (array_unique($v['eq']) as $eid) q('INSERT INTO Session_Equipment(personal_training_session, equipment) VALUES (?, ?)', array($sid, $eid));
        $db->commit();
        flash('Personal training session booked.');
        redirect('my.php');
    }
}
page_header('Book a personal training session');
errors_box(array_unique($errors));
?>
<form method="post" class="box">
  <?= csrf_field() ?>
  <label for="trainer">Trainer</label>
  <select id="trainer" name="trainer" required>
<?php foreach ($trainers as $t): ?><option value="<?= (int)$t['id'] ?>"<?= $v['trainer'] === (int)$t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?> — <?= e($t['specialization']) ?></option><?php endforeach; ?>
  </select>
  <label for="date">Date</label><input type="date" id="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['date']) ?>" required>
  <label for="start">Start time</label><input type="time" id="start" name="start" value="<?= e($v['start']) ?>" required>
  <label for="end">End time</label><input type="time" id="end" name="end" value="<?= e($v['end']) ?>" required>
  <label>Equipment (optional)</label>
<?php foreach ($equipment as $q): ?>
  <label class="check"><input type="checkbox" name="equipment[]" value="<?= (int)$q['equipment_id'] ?>"<?= in_array((int)$q['equipment_id'], $v['eq']) ? ' checked' : '' ?>> <?= e($q['name']) ?></label>
<?php endforeach; ?>
  <button>Book session</button>
</form>
<?php page_footer();
