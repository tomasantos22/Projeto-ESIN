<?php
require_once 'includes/layout.php';
require_role('Member');
$uid = user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)($_POST['id'] ?? 0);
    switch ($_POST['type'] ?? '') {
        case 'class':
            q("UPDATE Class_Enrollment SET status = 'Cancelled' WHERE member = ? AND class_session = ? AND status = 'Active'", array($uid, $id)); break;
        case 'pt':
            q("UPDATE Personal_Training_Session SET status = 'Cancelled' WHERE personal_session_id = ? AND member = ? AND status = 'Scheduled'", array($id, $uid)); break;
        case 'nutrition':
            q("UPDATE Nutrition_Consultation SET status = 'Cancelled' WHERE consultation_id = ? AND member = ? AND status = 'Scheduled'", array($id, $uid)); break;
    }
    flash('Booking cancelled.');
    redirect('my.php');
}
$classes = q('SELECT e.class_session AS id, e.status, s.date, s.start_time, s.end_time, s.status AS sstatus, c.name, c.class_id
              FROM Class_Enrollment e JOIN Class_Session s ON s.session_id = e.class_session JOIN Fitness_Class c ON c.class_id = s.fitness_class
              WHERE e.member = ? ORDER BY s.date DESC, s.start_time', array($uid))->fetchAll();
$pts = q('SELECT p.personal_session_id AS id, p.date, p.start_time, p.end_time, p.status, u.name,
          (SELECT GROUP_CONCAT(q.name) FROM Session_Equipment se JOIN Equipment q ON q.equipment_id = se.equipment WHERE se.personal_training_session = p.personal_session_id) AS equipment
          FROM Personal_Training_Session p JOIN User u ON u.id = p.trainer WHERE p.member = ? ORDER BY p.date DESC, p.start_time', array($uid))->fetchAll();
$nuts = q('SELECT n.consultation_id AS id, n.date, n.start_time, n.end_time, n.status, u.name
           FROM Nutrition_Consultation n JOIN User u ON u.id = n.nutritionist WHERE n.member = ? ORDER BY n.date DESC, n.start_time', array($uid))->fetchAll();

function cancel_form($type, $id) {
    return '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="type" value="' . e($type) . '"><input type="hidden" name="id" value="' . (int)$id . '"><button class="small danger">Cancel</button></form>';
}
page_header('My bookings');
?>
<h2>Class enrollments</h2>
<div class="table-wrap"><table>
<tr><th>Class</th><th>Date</th><th>Time</th><th>Enrollment</th><th></th></tr>
<?php foreach ($classes as $r): ?>
<tr><td><a href="class.php?id=<?= (int)$r['class_id'] ?>"><?= e($r['name']) ?></a></td><td><?= e($r['date']) ?></td><td><?= e($r['start_time']) ?>–<?= e($r['end_time']) ?></td>
<td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td><?= ($r['status'] === 'Active' && $r['sstatus'] === 'Scheduled') ? cancel_form('class', $r['id']) : '' ?></td></tr>
<?php endforeach; ?>
<?php if (!$classes): ?><tr><td colspan="5">Nothing yet. <a href="classes.php">Browse classes</a>.</td></tr><?php endif; ?>
</table></div>

<h2>Personal training</h2>
<div class="table-wrap"><table>
<tr><th>Trainer</th><th>Date</th><th>Time</th><th>Equipment</th><th>Status</th><th></th></tr>
<?php foreach ($pts as $r): ?>
<tr><td><?= e($r['name']) ?></td><td><?= e($r['date']) ?></td><td><?= e($r['start_time']) ?>–<?= e($r['end_time']) ?></td><td><?= e($r['equipment']) ?></td>
<td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td><?= $r['status'] === 'Scheduled' ? cancel_form('pt', $r['id']) : '' ?></td></tr>
<?php endforeach; ?>
<?php if (!$pts): ?><tr><td colspan="6">No sessions booked.</td></tr><?php endif; ?>
</table></div>

<h2>Nutrition consultations</h2>
<div class="table-wrap"><table>
<tr><th>Nutritionist</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr>
<?php foreach ($nuts as $r): ?>
<tr><td><?= e($r['name']) ?></td><td><?= e($r['date']) ?></td><td><?= e($r['start_time']) ?>–<?= e($r['end_time']) ?></td>
<td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td><?= $r['status'] === 'Scheduled' ? cancel_form('nutrition', $r['id']) : '' ?></td></tr>
<?php endforeach; ?>
<?php if (!$nuts): ?><tr><td colspan="5">No consultations booked.</td></tr><?php endif; ?>
</table></div>
<?php page_footer();
