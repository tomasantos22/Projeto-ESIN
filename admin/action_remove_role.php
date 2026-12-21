<?php
// AÇÃO: remove um papel de um utilizador. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/roles.php');
}

verifyCsrf();

$userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
$role   = (string) ($_POST['role'] ?? '');

if ($userId === false) {
    addMessage('error', 'Utilizador inválido.');
    redirect('/admin/roles.php');
}

$backUrl = '/admin/roles.php?user=' . $userId;

// Uma query fixa por papel. O papel recebido tem de ser uma das chaves deste array,
// por isso nunca entra texto do utilizador no SQL.
$deleteSql = [
    'member'       => 'DELETE FROM Member WHERE id = ?',
    'trainer'      => 'DELETE FROM Trainer WHERE id = ?',
    'nutritionist' => 'DELETE FROM Nutritionist WHERE id = ?',
    'admin'        => 'DELETE FROM Administrator WHERE id = ?',
];
if (!isset($deleteSql[$role])) {
    addMessage('error', 'Papel inválido.');
    redirect($backUrl);
}

// Um admin não pode retirar o seu próprio papel de administrador (ficava sem acesso a esta área).
if ($role === 'admin' && $userId === currentUserId()) {
    addMessage('error', 'Não pode retirar o seu próprio papel de administrador.');
    redirect($backUrl);
}

$db = getDatabaseConnection();

// Todo o utilizador tem de ter pelo menos um papel ({overlapping and complete} no UML).
// Contamos quantos papéis tem agora: se só tiver este, recusamos.
$stmt = $db->prepare(
    'SELECT (SELECT COUNT(*) FROM Member       WHERE id = ?)
          + (SELECT COUNT(*) FROM Trainer      WHERE id = ?)
          + (SELECT COUNT(*) FROM Nutritionist WHERE id = ?)
          + (SELECT COUNT(*) FROM Administrator WHERE id = ?)'
);
$stmt->execute([$userId, $userId, $userId, $userId]);
$totalRoles = (int) $stmt->fetchColumn();

if (!userHasRole($userId, $role)) {
    addMessage('error', 'O utilizador não tem este papel.');
    redirect($backUrl);
}
if ($totalRoles <= 1) {
    addMessage('error', 'Cada utilizador tem de ter pelo menos um papel. Para o remover por completo, elimine o utilizador.');
    redirect($backUrl);
}

try {
    // O ON DELETE CASCADE apaga os dados que dependem do papel (por exemplo, as atribuições de
    // um treinador ou as inscrições de um membro). Mas os treinos de um treinador e as consultas
    // de um nutricionista NÃO têm CASCADE: se existirem, a base de dados recusa.
    $stmt = $db->prepare($deleteSql[$role]);
    $stmt->execute([$userId]);
    addMessage('success', 'Papel removido.');
} catch (PDOException $ex) {
    // Falha típica: administrador com aulas ou atribuições, treinador com treinos ou
    // nutricionista com consultas registados em seu nome.
    addMessage('error', 'Não foi possível remover o papel. Pode ter aulas, atribuições, treinos ou consultas registados em seu nome.');
}

redirect($backUrl);