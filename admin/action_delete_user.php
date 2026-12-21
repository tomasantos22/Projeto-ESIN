<?php
// AÇÃO: elimina um utilizador. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/users.php');
}

verifyCsrf();

$userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
if ($userId === false) {
    addMessage('error', 'Utilizador inválido.');
    redirect('/admin/users.php');
}

// Um admin não pode eliminar a própria conta (ficava sem sessão e podia deixar o site sem admins).
// O botão já vem desativado na vista, mas validamos aqui porque o pedido pode ser forjado.
if ($userId === currentUserId()) {
    addMessage('error', 'Não pode eliminar a sua própria conta.');
    redirect('/admin/users.php');
}

$db = getDatabaseConnection();

try {
    // O ON DELETE CASCADE apaga os papéis do utilizador e os dados que dependem deles
    // (inscrições, treinos, consultas, avaliações, atribuições).
    $stmt = $db->prepare('DELETE FROM User WHERE id = ?');
    $stmt->execute([$userId]);
    addMessage('success', 'Utilizador eliminado.');
} catch (PDOException $ex) {
    // Falha típica: o utilizador tem registos em seu nome cujas chaves estrangeiras não têm
    // ON DELETE CASCADE (aulas e atribuições de um administrador, treinos de um treinador,
    // consultas de um nutricionista).
    addMessage('error', 'Não foi possível eliminar. O utilizador pode ter aulas, atribuições, treinos ou consultas registados em seu nome.');
}

redirect('/admin/users.php');