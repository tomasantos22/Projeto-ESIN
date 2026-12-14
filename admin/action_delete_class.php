<?php
// AÇÃO: elimina uma aula. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/classes.php');
}

// O token CSRF é o que impede que outro site faça este pedido em nome do admin.
verifyCsrf();

$classId = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
if ($classId === false) {
    addMessage('error', 'Aula inválida.');
    redirect('/admin/classes.php');
}

$db = getDatabaseConnection();

try {
    // O ON DELETE CASCADE do esquema apaga também as sessões, inscrições e avaliações.
    $stmt = $db->prepare('DELETE FROM Fitness_Class WHERE class_id = ?');
    $stmt->execute([$classId]);
    addMessage('success', 'Aula eliminada.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível eliminar a aula.');
}

redirect('/admin/classes.php');