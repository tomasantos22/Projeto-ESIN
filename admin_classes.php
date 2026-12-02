<?php
require_once 'includes/layout.php';
require_role('Administrator');
$me = user()['id'];
$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? '';
    if ($do === 'class') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($name === '' || mb_strlen($name) > 100 || mb_strlen($desc) > 500) $errors[] = 'Class name is required (max. 100 characters); description up to 500.';
        else { q('INSERT INTO Fitness_Class(name, description, administrator) VALUES (?, ?, ?)', array($name, $desc, $me)); flash('Class created.'); redirect('admin_classes.php'); }
    } elseif ($do === 'session') {
        $cid = (int)($_POST['class'] ?? 0); $d = (string)($_POST['date'] ?? ''); $s = (string)($_POST['start'] ?? ''); $en = (string)($_POST['end'] ?? '');
        if (!q('SELECT 1 FROM Fitness_Class WHERE class_id = ?', array($cid))->fetch()) $errors[] = 'Choose a valid class.';
        if (!valid_date($d)) $errors[] = 'Invalid date.';
        if (!valid_time($s) || !valid_time($en) || $en <= $s) $errors[] = 'Invalid times (end must be after start).';
        if (!$errors) { q("INSERT INTO Class_Session(date, start_time, end_time, status, fitness_class) VALUES (?, ?, ?, 'Scheduled', ?)", array($d, $s, $en, $cid)); flash('Session created.'); redirect('admin_classes.php'); }
    } elseif ($do === 'assign') {
        $tid = (int)($_POST['trainer'] ?? 0); $cid = (int)($_POST['class'] ?? 0); $d = (string)($_POST['start_date'] ?? '');
        if (!q('SELECT 1 FROM Trainer WHERE id = ?', array($tid))->fetch() || !q('SELECT 1 FROM Fitness_Class WHERE class_id = ?', array($cid))->fetch()) $errors[] = 'Choose a valid trainer and class.';
        if (!valid_date($d)) $errors[] = 'Invalid start date.';
        if (!$errors && q('SELECT 1 FROM Trainer_Assignment WHERE trainer = ? AND fitness_class = ?', array($tid, $cid))->fetch()) $errors[] = 'This trainer is already assigned to that class.';
        if (!$errors) { q('INSERT INTO Trainer_Assignment(trainer, fitness_class, start_date, administrator) VALUES (?, ?, ?, ?)', array($tid, $cid, $d, $me)); flash('Trainer assigned.'); redirect('admin_classes.php'); }
    } elseif ($do === 'status') {
        $map = array('complete' => 'Completed', 'cancel' => 'Cancelled');
        if (isset($map[$_POST['to'] ?? ''])) { q("UPDATE Class_Session SET status = ? WHERE session_id = ?", array($map[$_POST['to']], (int)($_POST['id'] ?? 0))); flash('Session updated.'); }
        redirect('admin_classes.php');
    }
}
$classes = q('SELECT * FROM Fitness_Class ORDER BY name')->fetchAll();
$trainers = q('SELECT u.id, u.name FROM Trainer t JOIN User u ON u.id = t.id ORDER BY u.name')->fetchAll();
$sessions = q("SELECT s.*, c.name FROM Class_Session s JOIN Fitness_Class c ON c.class_id = s.fitness_class WHERE s.status = 'Scheduled' ORDER BY s.date, s.start_time")->fetchAll();
page_header('Administration — classes & sessions');
admin_nav();
errors_box($errors);
?>
<h2>New class</h2>
<form method="post" class="box"><?= csrf_field() ?><input type="hidden" name="do" value="class">
  <label for="name">Name</label><input type="text" id="name" name="name" required>
  <label for="description">Description</label><textarea id="description" name="description" rows="3"></textarea>
  <button>Create class</button></form>

<h2>New session</h2>
<form method="post" class="box"><?= csrf_field() ?><input type="hidden" name="do" value="session">
  <label for="sclass">Class</label><select id="sclass" name="class"><?php foreach ($classes as $c): ?><option value="<?= (int)$c['class_id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <label for="sdate">Date</label><input type="date" id="sdate" name="date" required>
  <label for="sstart">Start time</label><input type="time" id="sstart" name="start" required>
  <label for="send">End time</label><input type="time" id="send" name="end" required>
  <button>Create session</button></form>

<h2>Assign trainer to class</h2>
<form method="post" class="box"><?= csrf_field() ?><input type="hidden" name="do" value="assign">
  <label for="atrainer">Trainer</label><select id="atrainer" name="trainer"><?php foreach ($trainers as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?></select>
  <label for="aclass">Class</label><select id="aclass" name="class"><?php foreach ($classes as $c): ?><option value="<?= (int)$c['class_id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
  <label for="adate">Start date</label><input type="date" id="adate" name="start_date" value="<?= date('Y-m-d') ?>" required>
  <button>Assign</button></form>

<h2>Scheduled sessions</h2>
<div class="table-wrap"><table>
<tr><th>Class</th><th>Date</th><th>Time</th><th></th></tr>
<?php foreach ($sessions as $s): ?>
<tr><td><?= e($s['name']) ?></td><td><?= e($s['date']) ?></td><td><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="status"><input type="hidden" name="id" value="<?= (int)$s['session_id'] ?>">
<button class="small" name="to" value="complete">Complete</button> <button class="small danger" name="to" value="cancel">Cancel</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$sessions): ?><tr><td colspan="4">No scheduled sessions.</td></tr><?php endif; ?>
</table></div>
<?php page_footer();
