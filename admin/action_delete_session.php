<?php
// AÇÃO: elimina uma sessão. Nunca escreve HTML.
//ABRE PHP CARRREGA AUTH E CSRF EXIGE ADMINISTRADOS E CONFIRMA O METODO DO POSTO E VALIDA O TOKEN CSRF
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/sessions.php');
}

verifyCsrf();

//LE E VALIDA SESSION ID COMO INTEIRO
//ERRO, ADICIONA MENSAGEM E REDIRECIONA PARA SESSIONS PHP
$sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
if ($sessionId === false) {
    addMessage('error', 'Sessão inválida.');
    redirect('/admin/sessions.php');
}

$db = getDatabaseConnection(); //LIGACAO A BASE DE DADOS

try {
    // O ON DELETE CASCADE apaga também as inscrições desta sessão.
    $stmt = $db->prepare('DELETE FROM Class_Session WHERE session_id = ?');
    $stmt->execute([$sessionId]);
    addMessage('success', 'Sessão eliminada.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível eliminar a sessão.');
}

redirect('/admin/sessions.php');