<?php
// VISTA: aulas atribuídas ao treinador e as suas próximas sessões. Só MOSTRA dados.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('trainer');
$db = getDatabaseConnection();
$me = currentUserId();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Aulas atribuídas a este treinador (Trainer_Assignment liga o treinador à aula).
$stmt = $db->prepare(
    'SELECT c.class_id, c.name, c.description, t.start_date
     FROM Trainer_Assignment t
     JOIN Fitness_Class c ON c.class_id = t.fitness_class
     WHERE t.trainer = ?
     ORDER BY c.name'
);
$stmt->execute([$me]);
$classes = $stmt->fetchAll();

// Próximas sessões de todas as aulas deste treinador, de uma só vez.
$stmt = $db->prepare(
    "SELECT s.session_id, s.fitness_class, s.date, s.start_time, s.end_time, s.capacity,
            (SELECT COUNT(*) FROM Class_Enrollment e
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Trainer_Assignment t ON t.fitness_class = s.fitness_class
     WHERE t.trainer = ? AND s.status = 'Scheduled' AND s.date >= date('now')
     ORDER BY s.date, s.start_time"
);
$stmt->execute([$me]);

// Agrupamos as sessões por aula: $sessionsByClass[id_da_aula] = lista de sessões.
$sessionsByClass = [];
foreach ($stmt->fetchAll() as $session) {
    $sessionsByClass[$session['fitness_class']][] = $session;
}

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Aulas';
require __DIR__ . '/../templates/staff_header.php';
?>

<h1>As minhas aulas</h1>
<p class="admin-note">As aulas que te foram atribuídas e as respetivas próximas sessões.</p>

<?php if (!$classes): ?>
    <p class="admin-warning">Ainda não tens aulas atribuídas. Fala com a administração.</p>
<?php endif; ?>

<?php foreach ($classes as $class): ?>
    <?php $sessions = $sessionsByClass[$class['class_id']] ?? []; ?>
    <section class="admin-card">
        <h2><?= e($class['name']) ?></h2>
        <p><?= e($class['description']) ?></p>
        <p class="admin-note">A dar esta aula desde <?= e($class['start_date']) ?></p>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <tr><th>Data</th><th>Horário</th><th>Inscritos</th><th></th></tr>
                <?php foreach ($sessions as $session): ?>
                    <tr>
                        <td><?= e($session['date']) ?></td>
                        <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td>
                        <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td>
                        <td class="admin-actions">
                            <a class="admin-button admin-button-small admin-button-secondary"
                               href="/trainer/members.php?session=<?= (int) $session['session_id'] ?>">Ver inscritos</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$sessions): ?>
                    <tr><td colspan="4" class="admin-empty">Não há sessões agendadas para esta aula.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </section>
<?php endforeach; ?>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>