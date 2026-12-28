<?php
// PÁGINA DE CONFIRMAÇÃO do treinador: pergunta "Tens a certeza?" antes de cancelar um treino.
// Só MOSTRA a pergunta. Quem altera é action_training_status.php, chamado pelo botão "Sim".
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/confirm_page.php';

requireRole('trainer');
$db = getDatabaseConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// O treino tem de ser DESTE treinador e estar ainda agendado; senão volta à lista.
$row = false;
if ($id !== false && $id !== null) {
    $stmt = $db->prepare(
        "SELECT u.name, p.date, p.start_time
         FROM Personal_Training_Session p JOIN User u ON u.id = p.member
         WHERE p.personal_session_id = ? AND p.trainer = ? AND p.status = 'Scheduled'"
    );
    $stmt->execute([$id, currentUserId()]);
    $row = $stmt->fetch();
}
if (!$row) {
    addMessage('error', 'Pedido inválido.');
    redirect('/trainer/sessions.php');
}

$pageTitle = 'Confirmar';
require __DIR__ . '/../templates/staff_header.php';

renderConfirmation(
    'Cancelar o treino com ' . $row['name'] . ' de ' . $row['date'] . ' às ' . $row['start_time'] . '?',
    '',
    '/trainer/action_training_status.php',
    ['session_id' => $id, 'status' => 'Cancelled'],
    'Sim, cancelar',
    '/trainer/sessions.php'
);

require __DIR__ . '/../templates/staff_footer.php';