<?php
// VISTA: treinos pessoais do treinador. Só MOSTRA dados.
// Quem altera o estado é action_training_status.php.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');
$db = getDatabaseConnection();
$me = currentUserId();

// Estados permitidos (iguais ao CHECK da tabela Personal_Training_Session).
const TRAINING_STATUSES = ['Scheduled', 'Completed', 'Cancelled'];

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro opcional por estado: /trainer/sessions.php?status=Completed
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, TRAINING_STATUSES, true)) {
    $filterStatus = null;
}

// Treinos deste treinador, com o nome do membro e o equipamento usado em cada um.
// O GROUP_CONCAT junta os nomes do equipamento (tabela Session_Equipment) numa só linha.
$stmt = $db->prepare(
    "SELECT p.personal_session_id, p.date, p.start_time, p.end_time, p.status,
            u.name AS member_name,
            (SELECT GROUP_CONCAT(q.name, ', ')
               FROM Session_Equipment se
               JOIN Equipment q ON q.equipment_id = se.equipment
              WHERE se.personal_training_session = p.personal_session_id) AS equipment
     FROM Personal_Training_Session p
     JOIN User u ON u.id = p.member
     WHERE p.trainer = ?
       AND (? IS NULL OR p.status = ?)
     ORDER BY p.date DESC, p.start_time"
);
$stmt->execute([$me, $filterStatus, $filterStatus]);
$trainings = $stmt->fetchAll();

$statusBadges = ['Scheduled' => 'badge-info', 'Completed' => 'badge-ok', 'Cancelled' => 'badge-muted'];
$today = date('Y-m-d');

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Treinos pessoais';
require __DIR__ . '/../templates/staff_header.php';
?>

<h1>Treinos pessoais</h1>
<p class="admin-note">Marca como concluído um treino que já aconteceu, ou cancela um treino agendado.</p>

<?php /* Filtro: GET, porque só lê dados */ ?>
<form method="get" class="admin-filters">
    <select name="status">
        <option value="">Todos os estados</option>
        <?php foreach (TRAINING_STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Filtrar</button>
    <?php if ($filterStatus !== null): ?>
        <a class="admin-button admin-button-secondary" href="/trainer/sessions.php">Limpar</a>
    <?php endif; ?>
</form>

<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Membro</th><th>Data</th><th>Horário</th><th>Equipamento</th><th>Estado</th><th></th>
        </tr>
        <?php foreach ($trainings as $training): ?>
            <tr>
                <td><?= e($training['member_name']) ?></td>
                <td><?= e($training['date']) ?></td>
                <td><?= e($training['start_time']) ?> - <?= e($training['end_time']) ?></td>
                <td><?= e($training['equipment']) ?></td>
                <td>
                    <span class="admin-badge <?= $statusBadges[$training['status']] ?? 'badge-muted' ?>">
                        <?= e($training['status']) ?>
                    </span>
                </td>
                <td class="admin-actions">
                    <?php if ($training['status'] === 'Scheduled'): ?>
                        <?php /* Só se pode concluir um treino que já começou (data de hoje ou anterior) */ ?>
                        <?php if ($training['date'] <= $today): ?>
                            <form method="post" action="/trainer/action_training_status.php" class="admin-inline">
                                <?php csrfField(); ?>
                                <input type="hidden" name="session_id" value="<?= (int) $training['personal_session_id'] ?>">
                                <input type="hidden" name="status" value="Completed">
                                <button class="admin-button admin-button-small" type="submit">Concluir</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="/trainer/action_training_status.php" class="admin-inline"
                              onsubmit="return confirm('Cancelar este treino?');">
                            <?php csrfField(); ?>
                            <input type="hidden" name="session_id" value="<?= (int) $training['personal_session_id'] ?>">
                            <input type="hidden" name="status" value="Cancelled">
                            <button class="admin-button admin-button-small admin-button-danger" type="submit">Cancelar</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$trainings): ?>
            <tr><td colspan="6" class="admin-empty">Não há treinos pessoais.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>