<?php
require_once 'includes/layout.php';
require_role('Trainer');
$uid = user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $map = array('complete' => 'Completed', 'cancel' => 'Cancelled');
    $status = $map[$_POST['do'] ?? ''] ?? null;
    if ($status) {
        q("UPDATE Personal_Training_Session SET status = ? WHERE personal_session_id = ? AND trainer = ? AND status = 'Scheduled'", array($status, (int)($_POST['id'] ?? 0), $uid));
        flash('Session updated.');
    }
    redirect('trainer.php');
}
$classes = q('SELECT c.class_id, c.name, ta.start_date FROM Trainer_Assignment ta JOIN Fitness_Class c ON c.class_id = ta.fitness_class WHERE ta.trainer = ? ORDER BY c.name', array($uid))->fetchAll();
$pts = q('SELECT p.personal_session_id AS id, p.date, p.start_time, p.end_time, p.status, u.name, u.email FROM Personal_Training_Session p
          JOIN User u ON u.id = p.member WHERE p.trainer = ? ORDER BY p.date DESC, p.start_time', array($uid))->fetchAll();
page_header('Trainer area');
?>
<h2>My classes</h2>
<?php foreach ($classes as $c): ?>
<h3><?= e($c['name']) ?> <span class="muted">(assigned since <?= e($c['start_date']) ?>)</span></h3>
<?php
    $sessions = q('SELECT session_id, date, start_time, end_time, status FROM Class_Session WHERE fitness_class = ? ORDER BY date, start_time', array($c['class_id']))->fetchAll();
    foreach ($sessions as $s):
        $members = q("SELECT u.name, u.email FROM Class_Enrollment e JOIN User u ON u.id = e.member WHERE e.class_session = ? AND e.status = 'Active' ORDER BY u.name", array($s['session_id']))->fetchAll(); ?>
  <p><strong><?= e($s['date']) ?> <?= e($s['start_time']) ?>–<?= e($s['end_time']) ?></strong> <span class="tag <?= e($s['status']) ?>"><?= e($s['status']) ?></span>
  — <?= count($members) ?> enrolled<?php if ($members): ?>: <?= e(implode(', ', array_column($members, 'name'))) ?><?php endif; ?></p>
<?php endforeach; endforeach; ?>
<?php if (!$classes): ?><p class="muted">You are not assigned to any class yet.</p><?php endif; ?>

<h2>My personal training sessions</h2>
<div class="table-wrap"><table>
<tr><th>Member</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr>
<?php foreach ($pts as $r): ?>
<tr><td><?= e($r['name']) ?></td><td><?= e($r['date']) ?></td><td><?= e($r['start_time']) ?>–<?= e($r['end_time']) ?></td><td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
<td><?php if ($r['status'] === 'Scheduled'): ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="small" name="do" value="complete">Complete</button> <button class="small danger" name="do" value="cancel">Cancel</button></form>
<?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$pts): ?><tr><td colspan="5">No sessions.</td></tr><?php endif; ?>
</table></div>
<p><a href="profile.php">Edit my specialization and biography</a></p>
<?php page_footer();
