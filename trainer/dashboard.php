<?php
// PAINEL DO TREINADOR: resumo das aulas, membros e treinos. Só MOSTRA dados.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('trainer');
$db = getDatabaseConnection();

// O id do treinador é o do utilizador com sessão iniciada (cada treinador só vê os seus dados).
$me = currentUserId();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Nome do treinador.
$stmt = $db->prepare('SELECT name FROM User WHERE id = ?');
$stmt->execute([$me]);
$user = $stmt->fetch();

// Números do resumo (4 subqueries, cada uma com o seu "?" = id do treinador).
$stmt = $db->prepare(
    "SELECT (SELECT COUNT(*) FROM Trainer_Assignment WHERE trainer = ?) AS classes,
            (SELECT COUNT(*) FROM Class_Session s
               JOIN Trainer_Assignment t ON t.fitness_class = s.fitness_class
              WHERE t.trainer = ? AND s.status = 'Scheduled' AND s.date >= date('now')) AS sessions,
            (SELECT COUNT(DISTINCT e.member) FROM Class_Enrollment e
               JOIN Class_Session s ON s.session_id = e.class_session
               JOIN Trainer_Assignment t ON t.fitness_class = s.fitness_class
              WHERE t.trainer = ? AND e.status = 'Active') AS members,
            (SELECT COUNT(*) FROM Personal_Training_Session
              WHERE trainer = ? AND status = 'Scheduled' AND date >= date('now')) AS trainings"
);
$stmt->execute([$me, $me, $me, $me]);
$stats = $stmt->fetch();

// Próximas sessões das aulas que o treinador dá.
$stmt = $db->prepare(
    "SELECT s.date, s.start_time, s.end_time, s.capacity, c.name AS class_name,
            (SELECT COUNT(*) FROM Class_Enrollment e
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Fitness_Class c ON c.class_id = s.fitness_class
     JOIN Trainer_Assignment t ON t.fitness_class = c.class_id
     WHERE t.trainer = ? AND s.status = 'Scheduled' AND s.date >= date('now')
     ORDER BY s.date, s.start_time
     LIMIT 6"
);
$stmt->execute([$me]);
$sessions = $stmt->fetchAll();

// Próximos treinos pessoais.
$stmt = $db->prepare(
    "SELECT p.date, p.start_time, p.end_time, u.name AS member_name
     FROM Personal_Training_Session p
     JOIN User u ON u.id = p.member
     WHERE p.trainer = ? AND p.status = 'Scheduled' AND p.date >= date('now')
     ORDER BY p.date, p.start_time
     LIMIT 6"
);
$stmt->execute([$me]);
$trainings = $stmt->fetchAll();

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Painel do treinador';
require __DIR__ . '/../templates/staff_header.php';
?>

<h1>Olá, <?= e($user['name']) ?></h1>
<p class="admin-note">Painel do treinador.</p>

<div class="admin-stats">
    <div class="admin-stat"><strong><?= (int) $stats['classes'] ?></strong><span>Aulas atribuídas</span></div>
    <div class="admin-stat"><strong><?= (int) $stats['sessions'] ?></strong><span>Próximas sessões</span></div>
    <div class="admin-stat"><strong><?= (int) $stats['members'] ?></strong><span>Membros inscritos</span></div>
    <div class="admin-stat"><strong><?= (int) $stats['trainings'] ?></strong><span>Treinos pessoais agendados</span></div>
</div>

<section class="admin-section">
    <h2>Próximas sessões das minhas aulas</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <tr><th>Aula</th><th>Data</th><th>Horário</th><th>Inscritos</th></tr>
            <?php foreach ($sessions as $session): ?>
                <tr>
                    <td><?= e($session['class_name']) ?></td>
                    <td><?= e($session['date']) ?></td>
                    <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td>
                    <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$sessions): ?>
                <tr><td colspan="4" class="admin-empty">Não há sessões agendadas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<section class="admin-section">
    <h2>Próximos treinos pessoais</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <tr><th>Membro</th><th>Data</th><th>Horário</th></tr>
            <?php foreach ($trainings as $training): ?>
                <tr>
                    <td><?= e($training['member_name']) ?></td>
                    <td><?= e($training['date']) ?></td>
                    <td><?= e($training['start_time']) ?> - <?= e($training['end_time']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$trainings): ?>
                <tr><td colspan="3" class="admin-empty">Não há treinos agendados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>