<?php
// PAINEL DO ADMINISTRADOR: resumo do ginásio. Só MOSTRA dados.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Números do resumo: cada subquery conta uma coisa. date('now') é a data de hoje no SQLite.
$stats = $db->query(
    "SELECT (SELECT COUNT(*) FROM User) AS users,
            (SELECT COUNT(*) FROM Fitness_Class) AS classes,
            (SELECT COUNT(*) FROM Class_Session
              WHERE status = 'Scheduled' AND date >= date('now')) AS upcoming_sessions,
            (SELECT COUNT(*) FROM Equipment WHERE availability = 'Maintenance') AS maintenance"
)->fetch();

// Próximas sessões de aulas, com o nome da aula e as inscrições ativas.
$sessions = $db->query(
    "SELECT s.date, s.start_time, s.end_time, s.capacity, c.name AS class_name,
            (SELECT COUNT(*) FROM Class_Enrollment e
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Fitness_Class c ON c.class_id = s.fitness_class
     WHERE s.status = 'Scheduled' AND s.date >= date('now')
     ORDER BY s.date, s.start_time
     LIMIT 8"
)->fetchAll();

// Próximos treinos pessoais: o membro e o treinador estão na tabela User (dois aliases).
$trainings = $db->query(
    "SELECT p.date, p.start_time, p.end_time, m.name AS member_name, t.name AS trainer_name
     FROM Personal_Training_Session p
     JOIN User m ON m.id = p.member
     JOIN User t ON t.id = p.trainer
     WHERE p.status = 'Scheduled' AND p.date >= date('now')
     ORDER BY p.date, p.start_time
     LIMIT 8"
)->fetchAll();

// Próximas consultas de nutrição.
$consultations = $db->query(
    "SELECT n.date, n.start_time, n.end_time, m.name AS member_name, u.name AS nutritionist_name
     FROM Nutrition_Consultation n
     JOIN User m ON m.id = n.member
     JOIN User u ON u.id = n.nutritionist
     WHERE n.status = 'Scheduled' AND n.date >= date('now')
     ORDER BY n.date, n.start_time
     LIMIT 8"
)->fetchAll();

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Painel';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Painel do administrador</h1>
<p class="admin-note">Resumo do ginásio e atalhos para a gestão.</p>

<div class="admin-stats">
    <div class="admin-stat"><strong><?= (int) $stats['users'] ?></strong><span>Utilizadores</span></div>
    <div class="admin-stat"><strong><?= (int) $stats['classes'] ?></strong><span>Aulas</span></div>
    <div class="admin-stat"><strong><?= (int) $stats['upcoming_sessions'] ?></strong><span>Sessões agendadas</span></div>
    <div class="admin-stat"><strong><?= (int) $stats['maintenance'] ?></strong><span>Equipamento em manutenção</span></div>
</div>

<section class="admin-section">
    <h2>Próximas sessões de aulas</h2>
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
            <tr><th>Membro</th><th>Treinador</th><th>Data</th><th>Horário</th></tr>
            <?php foreach ($trainings as $training): ?>
                <tr>
                    <td><?= e($training['member_name']) ?></td>
                    <td><?= e($training['trainer_name']) ?></td>
                    <td><?= e($training['date']) ?></td>
                    <td><?= e($training['start_time']) ?> - <?= e($training['end_time']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$trainings): ?>
                <tr><td colspan="4" class="admin-empty">Não há treinos agendados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<section class="admin-section">
    <h2>Próximas consultas de nutrição</h2>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <tr><th>Membro</th><th>Nutricionista</th><th>Data</th><th>Horário</th></tr>
            <?php foreach ($consultations as $consultation): ?>
                <tr>
                    <td><?= e($consultation['member_name']) ?></td>
                    <td><?= e($consultation['nutritionist_name']) ?></td>
                    <td><?= e($consultation['date']) ?></td>
                    <td><?= e($consultation['start_time']) ?> - <?= e($consultation['end_time']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$consultations): ?>
                <tr><td colspan="4" class="admin-empty">Não há consultas agendadas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>