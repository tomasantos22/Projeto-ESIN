<?php
// AÇÃO: remove a atribuição de um treinador a uma aula. Nunca escreve HTML.
//ABRE PHP CARREGA AUTH E CSRF, EXIGE ADM, CONFIRMA METODO POST E VALIDA TOKEN CSRF
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/assignments.php');
}

verifyCsrf();

// A chave da atribuição é composta: precisamos dos dois ids.
//LE A VALIDA OS 2 IDS TRAINER E FITNESS CLASS COMO INTEIROS
//SE ALGUM FALHAR, REGISTA ERRO E REDIRECIONA
$trainerId = filter_var($_POST['trainer'] ?? null, FILTER_VALIDATE_INT);
$classId   = filter_var($_POST['fitness_class'] ?? null, FILTER_VALIDATE_INT);

if ($trainerId === false || $classId === false) {
    addMessage('error', 'Atribuição inválida.');
    redirect('/admin/assignments.php');
}

$db = getDatabaseConnection(); //LIGACAOO A DATABASE

//APAGA APENAS A LIGACAO EM TRAINER ASSIGNMENT (TRAINER+FITNESS CLASS)
//O TREINADOR E A AULA CONTINUAM A EXISTIR NA BASE DE DADOS SO NAO COMO LIGAÇAO
try {
    // Só apaga a ligação treinador-aula. O treinador e a aula continuam a existir.
    $stmt = $db->prepare('DELETE FROM Trainer_Assignment WHERE trainer = ? AND fitness_class = ?');
    $stmt->execute([$trainerId, $classId]);
    addMessage('success', 'Atribuição removida.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível remover a atribuição.');
}

redirect('/admin/assignments.php'); //REDIRECIONA PARA ASSIGNMENTS PHP