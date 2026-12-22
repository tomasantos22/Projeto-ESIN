<?php
// AÇÃO: guarda a especialização e a biografia do treinador. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/trainer/profile.php');
}

verifyCsrf();

$specialization = trim((string) ($_POST['specialization'] ?? ''));
$biography      = trim((string) ($_POST['biography'] ?? ''));

// Os dois campos são NOT NULL no esquema; limitamos o tamanho.
if ($specialization === '' || strlen($specialization) > 100) {
    addMessage('error', 'A especialização é obrigatória (máximo 100 caracteres).');
    redirect('/trainer/profile.php');
}
if ($biography === '' || strlen($biography) > 1000) {
    addMessage('error', 'A biografia é obrigatória (máximo 1000 caracteres).');
    redirect('/trainer/profile.php');
}

try {
    // O WHERE usa o id da SESSÃO: um treinador nunca consegue alterar o perfil de outro,
    // mesmo que forje o pedido.
    $stmt = getDatabaseConnection()->prepare(
        'UPDATE Trainer SET specialization = ?, biography = ? WHERE id = ?'
    );
    $stmt->execute([$specialization, $biography, currentUserId()]);
    addMessage('success', 'Perfil atualizado.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível guardar o perfil.');
}

redirect('/trainer/profile.php');