<?php
// AÇÃO: elimina uma aula. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php'; //CARREGA AUTENTICAÇAO LIGACAO A BD E PROTECAO A CSRF
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin'); //SO ADM PODE APAGAR AULAS

//IMPEDE EXECUCAO DIRETA VIA GET E REDIRECIONA PARA CLASSES PHP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/classes.php');
}

// O token CSRF é o que impede que outro site faça este pedido em nome do admin.
verifyCsrf();

//VALIDA SE O CLASS ID RECEBIDO NO POST É INT VALIDO. SE FOR INVALIDO REGISTA AULA INVALIDA E REDIRECIONA PARA CLASSES PHP
$classId = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
if ($classId === false) {
    addMessage('error', 'Aula inválida.');
    redirect('/admin/classes.php');
}

$db = getDatabaseConnection(); //LIGACAO A BASE EDE DADOS

//TENTATIVA DE ELIMINAÇÃO
try {
    // O ON DELETE CASCADE do esquema apaga também as sessões, inscrições e avaliações.
    $stmt = $db->prepare('DELETE FROM Fitness_Class WHERE class_id = ?');
    $stmt->execute([$classId]); //APAGA A AULA COM O ID INDICADO E MANDA MENSAGEM DE SUCESSO AULA ELIMINADA
    addMessage('success', 'Aula eliminada.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível eliminar a aula.'); //SE FALHAR MANDA MENSAGEM DE ERRO
}

redirect('/admin/classes.php'); //REDIRECIONA PATA ATUALIZAR A JANELA DE AMOSTRAGEM