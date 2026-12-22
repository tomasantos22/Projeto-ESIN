<?php
// VISTA: membros inscritos nas aulas do treinador. Só MOSTRA dados.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('trainer');
$db = getDatabaseConnection();
$me = currentUserId();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro opcional por sessão: /trainer/members.php?session=4 (vem do botão "Ver inscritos").
// A query abaixo só devolve inscrições de aulas DESTE treinador, por isso, mesmo que alguém
// escreva o id de uma sessão de outra aula no URL, não vê nada que não lhe pertença.
$filterSession = filter_input(INPUT_GET, 'session', FILTER_VALIDATE_INT);
if ($filterSession === false) {
    $filterSession = null;
}

// Inscrições nas aulas do treinador. Juntamos 5 tabelas:
// inscrição, sessão, aula, atribuição (para limitar às aulas deste treinador) e utilizador (nome do membro).
$stmt = $db->prepare(
    'SELECT u.name, u.email, u.phone, c.name AS class_name,
            s.date, s.start_time, s.end_time, e.status
     FROM Class_Enrollment e
     JOIN Class_Session s      ON s.session_id = e.class_session
     JOIN Fitness_Class c      ON c.class_id = s.fitness_class
     JOIN Trainer_Assignment t ON t.fitness_class = c.class_id
     JOIN User u               ON u.id = e.member
     WHERE t.trainer = ?
       AND (? IS NULL OR s.session_id = ?)
     ORDER BY s.date DESC, s.start_time, u.name'
);
$stmt->execute([$me, $filterSession, $filterSession]);
$enrollments = $stmt->fetchAll();

// Classe CSS de cada estado da inscrição.
$statusBadges = ['Active' => 'badge-ok', 'Completed' => 'badge-info', 'Cancelled' => 'badge-muted'];

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Membros';
require __DIR__ . '/../templates/staff_header.php';
?>

<h1>Membros inscritos</h1>
<p class="admin-note">Membros inscritos nas sessões das tuas aulas.</p>

<?php if ($filterSession !== null): ?>
    <p><a class="admin-button admin-button-secondary" href="/trainer/members.php">Ver todas as sessões</a></p>
<?php endif; ?>

<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Membro</th><th>Email</th><th>Telefone</th><th>Aula</th><th>Data</th><th>Horário</th><th>Inscrição</th>
        </tr>
        <?php foreach ($enrollments as $enrollment): ?>
            <tr>
                <td><?= e($enrollment['name']) ?></td>
                <td><?= e($enrollment['email']) ?></td>
                <td><?= e($enrollment['phone']) ?></td>
                <td><?= e($enrollment['class_name']) ?></td>
                <td><?= e($enrollment['date']) ?></td>
                <td><?= e($enrollment['start_time']) ?> - <?= e($enrollment['end_time']) ?></td>
                <td>
                    <span class="admin-badge <?= $statusBadges[$enrollment['status']] ?? 'badge-muted' ?>">
                        <?= e($enrollment['status']) ?>
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$enrollments): ?>
            <tr><td colspan="7" class="admin-empty">Não há inscrições.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>