<?php
require_once 'includes/layout.php';
require_role('Nutritionist');
$uid = user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $map = array('complete' => 'Completed', 'cancel' => 'Cancelled');
    $status = $map[$_POST['do'] ?? ''] ?? null;
    if ($status) {
        q("UPDATE Nutrition_Consultation SET status = ? WHERE consultation_id = ? AND nutritionist = ? AND status = 'Scheduled'", array($status, (int)($_POST['id'] ?? 0), $uid));
        flash('Consultation updated.');
    }
    redirect('nutritionist.php');
}
$rows = q('SELECT n.consultation_id AS id, n.date, n.start_time, n.end_time, n.status, u.name, u.email FROM Nutrition_Consultation n
           JOIN User u ON u.id = n.member WHERE n.nutritionist = ? ORDER BY n.date DESC, n.start_time', array($uid))->fetchAll();
page_header('Nutritionist area');
?>
<div class="table-wrap"><table>
<tr><th>Member</th><th>Date</th><th>Time</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['name']) ?></td><td><?= e($r['date']) ?></td><td><?= e($r['start_time']) ?>–<?= e($r['end_time']) ?></td><td><span class="tag <?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
<td><?php if ($r['status'] === 'Scheduled'): ?>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="small" name="do" value="complete">Complete</button> <button class="small danger" name="do" value="cancel">Cancel</button></form>
<?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="5">No consultations.</td></tr><?php endif; ?>
</table></div>
<p><a href="profile.php">Edit my specialization and biography</a></p>
<?php page_footer();
