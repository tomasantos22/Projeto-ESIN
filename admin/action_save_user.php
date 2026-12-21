<?php
// AÇÃO: cria ou atualiza um utilizador. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/users.php');
}

verifyCsrf();

// Se o formulário trouxe um user_id, estamos a EDITAR; senão, a CRIAR.
$isUpdate = isset($_POST['user_id']);
$userId   = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);

$name  = trim((string) ($_POST['name'] ?? ''));
// Emails em minúsculas, para "Ana@gym.pt" e "ana@gym.pt" não contarem como diferentes.
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$phone = trim((string) ($_POST['phone'] ?? ''));
// A password NÃO leva trim(): os espaços podem fazer parte dela.
$password = (string) ($_POST['password'] ?? '');

$backUrl = ($isUpdate && $userId !== false)
    ? '/admin/users.php?edit=' . $userId
    : '/admin/users.php';

$db = getDatabaseConnection();
$errors = [];

if ($isUpdate && $userId === false) {
    $errors[] = 'Utilizador inválido.';
}
if ($name === '' || strlen($name) > 100) {
    $errors[] = 'O nome é obrigatório (máximo 100 caracteres).';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors[] = 'O email é inválido.';
}
// Telefone é opcional; se existir, só dígitos, + e espaços (9 a 20 caracteres).
if ($phone !== '' && !preg_match('/^[0-9+ ]{9,20}$/', $phone)) {
    $errors[] = 'O telefone é inválido.';
}
// Ao criar a password é obrigatória; ao editar só se for para mudar.
if (!$isUpdate && strlen($password) < 8) {
    $errors[] = 'A password tem de ter pelo menos 8 caracteres.';
}
if ($isUpdate && $password !== '' && strlen($password) < 8) {
    $errors[] = 'A nova password tem de ter pelo menos 8 caracteres.';
}

// O email é UNIQUE no esquema. Verificamos antes para dar uma mensagem clara.
// Ao editar, ignoramos o próprio utilizador (senão o seu email contava como repetido).
if (!$errors) {
    $excludeId = $isUpdate ? $userId : 0;
    $check = $db->prepare('SELECT 1 FROM User WHERE email = ? AND id != ?');
    $check->execute([$email, $excludeId]);
    if ($check->fetchColumn() !== false) {
        $errors[] = 'Já existe um utilizador com este email.';
    }
}

if ($errors) {
    foreach ($errors as $error) {
        addMessage('error', $error);
    }
    redirect($backUrl);
}

$phoneValue = $phone !== '' ? $phone : null;

try {
    if ($isUpdate) {
        if ($password !== '') {
            // Nova password: guardamos o HASH, nunca a password em texto.
            $stmt = $db->prepare(
                'UPDATE User SET name = ?, email = ?, phone = ?, password_hash = ? WHERE id = ?'
            );
            $stmt->execute([$name, $email, $phoneValue, password_hash($password, PASSWORD_DEFAULT), $userId]);
        } else {
            $stmt = $db->prepare('UPDATE User SET name = ?, email = ?, phone = ? WHERE id = ?');
            $stmt->execute([$name, $email, $phoneValue, $userId]);
        }
        addMessage('success', 'Utilizador atualizado.');
    } else {
        // Criar utilizador = 2 inserts (User + Member). Se um falhar, o outro não deve ficar:
        // a transação garante que ou ficam os dois ou nenhum. Um utilizador sem papel
        // violaria o modelo ({overlapping and complete}).
        $db->beginTransaction();
        $stmt = $db->prepare('INSERT INTO User (name, phone, email, password_hash) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $phoneValue, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $newId = (int) $db->lastInsertId();

        $stmt = $db->prepare('INSERT INTO Member (id, registration_date) VALUES (?, ?)');
        $stmt->execute([$newId, date('Y-m-d')]);
        $db->commit();
        addMessage('success', 'Utilizador criado como Membro.');
    }
} catch (PDOException $ex) {
    // Se a transação ficou a meio, desfaz tudo.
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    addMessage('error', 'Não foi possível guardar o utilizador.');
    redirect($backUrl);
}

redirect('/admin/users.php');