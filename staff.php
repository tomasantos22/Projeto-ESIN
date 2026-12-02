<?php
require_once 'includes/layout.php';
$trainers = q('SELECT u.name, t.specialization, t.biography FROM Trainer t JOIN User u ON u.id = t.id ORDER BY u.name')->fetchAll();
$nutris = q('SELECT u.name, n.specialization, n.biography FROM Nutritionist n JOIN User u ON u.id = n.id ORDER BY u.name')->fetchAll();
page_header('Our staff');
foreach (array('Trainers' => $trainers, 'Nutritionists' => $nutris) as $title => $list): ?>
<h2><?= e($title) ?></h2>
<div class="cards">
<?php foreach ($list as $p): ?>
  <div class="card"><h3><?= e($p['name']) ?></h3><p><strong><?= e($p['specialization']) ?></strong></p><p><?= nl2br(e($p['biography'])) ?></p></div>
<?php endforeach; ?>
</div>
<?php endforeach;
page_footer();
