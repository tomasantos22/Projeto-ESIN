<?php
// AÇÃO: o treinador marca um treino pessoal como concluído ou cancelado. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/trainer/sessions.php');
}

verifyCsrf();

$sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
$status    = (string) ($_POST['status'] ?? '');

// Só se pode mudar para estes dois estados (lista branca).
if ($sessionId === false || !in_array($status, ['Completed', 'Cancelled'], true)) {
    addMessage('error', 'Pedido inválido.');
    redirect('/trainer/sessions.php');
}

$db = getDatabaseConnection();

try {
    // O WHERE garante 3 coisas: o treino é DESTE treinador (id da sessão), ainda está
    // 'Scheduled' (não se mexe em treinos já concluídos ou cancelados) e, para concluir,
    // já começou (data de hoje ou anterior). Se alguma falhar, nenhuma linha é alterada.
    if ($status === 'Completed') {
        $stmt = $db->prepare(
            "UPDATE Personal_Training_Session SET status = 'Completed'
             WHERE personal_session_id = ? AND trainer = ?
               AND status = 'Scheduled' AND date <= date('now')"
        );
    } else {
        $stmt = $db->prepare(
            "UPDATE Personal_Training_Session SET status = 'Cancelled'
             WHERE personal_session_id = ? AND trainer = ?
               AND status = 'Scheduled'"
        );
    }
    $stmt->execute([$sessionId, currentUserId()]);

    // rowCount() diz quantas linhas foram alteradas: 0 = a condição do WHERE não se verificou.
    if ($stmt->rowCount() === 1) {
        addMessage('success', $status === 'Completed' ? 'Treino concluído.' : 'Treino cancelado.');
    } else {
        addMessage('error', 'Não foi possível alterar este treino.');
    }
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível alterar este treino.');
}

redirect('/trainer/sessions.php');