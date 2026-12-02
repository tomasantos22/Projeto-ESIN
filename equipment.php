<?php
require_once 'includes/layout.php';
$items = q('SELECT * FROM Equipment ORDER BY type, name')->fetchAll();
page_header('Equipment');
?>
<div class="table-wrap"><table>
<tr><th>Name</th><th>Type</th><th>Availability</th></tr>
<?php foreach ($items as $i): ?>
<tr><td><?= e($i['name']) ?></td><td><?= e($i['type']) ?></td><td><?= $i['availability'] ? 'Available' : 'Unavailable' ?></td></tr>
<?php endforeach; ?>
</table></div>
<?php page_footer();
