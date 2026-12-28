<?php
// PÁGINA DE CONFIRMAÇÃO do nutricionista: pergunta "Tens a certeza?" antes de cancelar uma consulta.
// Só MOSTRA a pergunta. Quem altera é action_consultation_status.php, chamado pelo botão "Sim".
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/confirm_page.php';

requireRole('nutritionist');
$db = getDatabaseConnection();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

// A consulta tem de ser DESTE nutricionista e estar ainda agendada; senão volta à lista.
$row = false;
if ($id !== false && $id !== null) {
    $stmt = $db->prepare(
        "SELECT u.name, n.date, n.start_time
         FROM Nutrition_Consultation n JOIN User u ON u.id = n.member
         WHERE n.consultation_id = ? AND n.nutritionist = ? AND n.status = 'Scheduled'"
    );
    $stmt->execute([$id, currentUserId()]);
    $row = $stmt->fetch();
}
if (!$row) {
    addMessage('error', 'Pedido inválido.');
    redirect('/nutritionist/consultations.php');
}

$pageTitle = 'Confirmar';
require __DIR__ . '/../templates/staff_header.php';

renderConfirmation(
    'Cancelar a consulta com ' . $row['name'] . ' de ' . $row['date'] . ' às ' . $row['start_time'] . '?',
    '',
    '/nutritionist/action_consultation_status.php',
    ['consultation_id' => $id, 'status' => 'Cancelled'],
    'Sim, cancelar',
    '/nutritionist/consultations.php'
);

require __DIR__ . '/../templates/staff_footer.php';