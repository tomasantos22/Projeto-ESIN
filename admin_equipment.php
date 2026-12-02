<?php
require_once 'includes/layout.php';
require_role('Administrator');
$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['do'] ?? '') === 'add') {
        $name = trim($_POST['name'] ?? ''); $type = trim($_POST['type'] ?? '');
        if ($name === '' || $type === '' || mb_strlen($name) > 100 || mb_strlen($type) > 50) $errors[] = 'Name and type are required.';
        else { q('INSERT INTO Equipment(name, type, availability) VALUES (?, ?, 1)', array($name, $type)); flash('Equipment added.'); redirect('admin_equipment.php'); }
    } elseif (($_POST['do'] ?? '') === 'toggle') {
        q('UPDATE Equipment SET availability = 1 - availability WHERE equipment_id = ?', array((int)($_POST['id'] ?? 0)));
        redirect('admin_equipment.php');
    }
}
$items = q('SELECT * FROM Equipment ORDER BY type, name')->fetchAll();
page_header('Administration — equipment');
admin_nav();
errors_box($errors);
?>
<form method="post" class="box"><?= csrf_field() ?><input type="hidden" name="do" value="add">
  <label for="name">Name</label><input type="text" id="name" name="name" required>
  <label for="type">Type</label><input type="text" id="type" name="type" required>
  <button>Add equipment</button></form>
<div class="table-wrap"><table>
<tr><th>Name</th><th>Type</th><th>Availability</th><th></th></tr>
<?php foreach ($items as $i): ?>
<tr><td><?= e($i['name']) ?></td><td><?= e($i['type']) ?></td><td><?= $i['availability'] ? 'Available' : 'Unavailable' ?></td>
<td><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= (int)$i['equipment_id'] ?>"><button class="small">Toggle</button></form></td></tr>
<?php endforeach; ?>
</table></div>
<?php page_footer();
