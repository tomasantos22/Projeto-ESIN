<?php
require_once 'includes/layout.php';
$next = q("SELECT s.date, s.start_time, s.end_time, c.class_id, c.name FROM Class_Session s
           JOIN Fitness_Class c ON c.class_id = s.fitness_class
           WHERE s.status = 'Scheduled' AND s.date >= date('now') ORDER BY s.date, s.start_time LIMIT 6")->fetchAll();
page_header('Welcome to Gym Manager');
?>
<p>Browse our fitness classes, enroll in sessions, book personal training and nutrition consultations — all in one place.</p>
<?php if (!user()): ?><p><a class="btn" href="register.php">Join now</a></p><?php endif; ?>
<h2>Upcoming class sessions</h2>
<div class="table-wrap"><table>
<tr><th>Class</th><th>Date</th><th>Time</th></tr>
<?php foreach ($next as $s): ?>
<tr><td><a href="class.php?id=<?= (int)$s['class_id'] ?>"><?= e($s['name']) ?></a></td><td><?= e($s['date']) ?></td><td><?= e($s['start_time']) ?>–<?= e($s['end_time']) ?></td></tr>
<?php endforeach; ?>
<?php if (!$next): ?><tr><td colspan="3">No upcoming sessions.</td></tr><?php endif; ?>
</table></div>
<?php page_footer();
