<?php
// AÇÃO: adiciona um papel (membro, treinador, nutricionista ou administrador) a um utilizador.
// Nunca escreve HTML.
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

// O papel só pode ser um destes 4 valores (lista branca).
if (!in_array($role, ['member', 'trainer', 'nutritionist', 'admin'], true)) {
    addMessage('error', 'Papel inválido.');
    redirect($backUrl);
}

$db = getDatabaseConnection();

// O utilizador tem de existir.
$check = $db->prepare('SELECT 1 FROM User WHERE id = ?');
$check->execute([$userId]);
if ($check->fetchColumn() === false) {
    addMessage('error', 'O utilizador não existe.');
    redirect('/admin/roles.php');
}

// Se já tem o papel, não fazemos nada (userHasRole vem do auth.php).
if (userHasRole($userId, $role)) {
    addMessage('error', 'O utilizador já tem este papel.');
    redirect($backUrl);
}

try {
    if ($role === 'member') {
        // A data de registo é a de hoje.
        $stmt = $db->prepare('INSERT INTO Member (id, registration_date) VALUES (?, ?)');
        $stmt->execute([$userId, date('Y-m-d')]);

    } elseif ($role === 'admin') {
        $stmt = $db->prepare('INSERT INTO Administrator (id) VALUES (?)');
        $stmt->execute([$userId]);

    } else {
        // Treinador e nutricionista: especialização e biografia são obrigatórias (NOT NULL).
        $specialization = trim((string) ($_POST['specialization'] ?? ''));
        $biography      = trim((string) ($_POST['biography'] ?? ''));

        if ($specialization === '' || strlen($specialization) > 100
            || $biography === '' || strlen($biography) > 1000) {
            addMessage('error', 'Indique a especialização (máx. 100) e a biografia (máx. 1000).');
            redirect($backUrl);
        }

        // As duas tabelas têm as mesmas colunas, mas o nome da tabela não pode ir num "?",
        // por isso escrevemos as duas queries à mão (nunca juntamos texto do utilizador ao SQL).
        if ($role === 'trainer') {
            $stmt = $db->prepare('INSERT INTO Trainer (id, specialization, biography) VALUES (?, ?, ?)');
        } else {
            $stmt = $db->prepare('INSERT INTO Nutritionist (id, specialization, biography) VALUES (?, ?, ?)');
        }
        $stmt->execute([$userId, $specialization, $biography]);
    }
    addMessage('success', 'Papel adicionado.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível adicionar o papel.');
}

redirect($backUrl);