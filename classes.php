<?php
require_once 'includes/layout.php';
$classes = q('SELECT c.class_id, c.name, c.description, ROUND(AVG(r.rating), 1) AS avg, COUNT(r.review_id) AS n
              FROM Fitness_Class c LEFT JOIN Review r ON r.fitness_class = c.class_id
              GROUP BY c.class_id ORDER BY c.name')->fetchAll();
page_header('Fitness classes');
?>
<div class="cards">
<?php foreach ($classes as $c): ?>
  <div class="card">
    <h3><a href="class.php?id=<?= (int)$c['class_id'] ?>"><?= e($c['name']) ?></a></h3>
    <p><?= e($c['description']) ?></p>
    <p class="muted"><?= $c['n'] ? e($c['avg']) . ' / 5 (' . (int)$c['n'] . ' reviews)' : 'No reviews yet' ?></p>
  </div>
<?php endforeach; ?>
</div>
<?php page_footer();
