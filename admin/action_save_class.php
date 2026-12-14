<?php
// AÇÃO: recebe o formulário de criar/editar uma aula, guarda na base de dados
// e redireciona de volta. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// 1. Só administradores.
requireRole('admin');

// 2. Este script só aceita POST. Se alguém o abrir diretamente (GET),
//    volta para a página das aulas.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/classes.php');
}

// 3. Confirma o token CSRF antes de olhar para os dados.
verifyCsrf();

// 4. Ler e limpar os dados do formulário.
//    Se o formulário trouxe um class_id, estamos a EDITAR; senão, a CRIAR.
$isUpdate    = isset($_POST['class_id']);
$classId     = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
$name        = trim((string) ($_POST['name'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));

// Se der erro ao editar, voltamos ao modo de edição da mesma aula.
$backUrl = ($isUpdate && $classId !== false)
    ? '/admin/classes.php?edit=' . $classId
    : '/admin/classes.php';

// 5. Validar no servidor (nunca confiar só no HTML do browser).
if ($name === '' || mb_strlen($name) > 100) {
    addMessage('error', 'O nome é obrigatório (máximo 100 caracteres).');
    redirect($backUrl);
}
if ($isUpdate && $classId === false) {
    addMessage('error', 'Aula inválida.');
    redirect('/admin/classes.php');
}

// 6. Guardar com prepared statements. Descrição vazia fica NULL na base de dados.
$db = getDatabaseConnection();
$descriptionValue = $description !== '' ? $description : null;

try {
    if ($isUpdate) {
        $stmt = $db->prepare('UPDATE Fitness_Class SET name = ?, description = ? WHERE class_id = ?');
        $stmt->execute([$name, $descriptionValue, $classId]);
        addMessage('success', 'Aula atualizada.');
    } else {
        // A coluna "administrator" é NOT NULL: guardamos o admin que criou a aula.
        $stmt = $db->prepare(
            'INSERT INTO Fitness_Class (name, description, administrator) VALUES (?, ?, ?)'
        );
        $stmt->execute([$name, $descriptionValue, currentUserId()]);
        addMessage('success', 'Aula criada.');
    }
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível guardar as alterações.');
    redirect($backUrl);
}

// 7. Sucesso: volta à lista (a mensagem flash aparece lá).
redirect('/admin/classes.php');