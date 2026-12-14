<?php
// AÇÃO: atribui um treinador a uma aula. Nunca escreve HTML.
//ABRE PHP EM MODO ESTRITO, CARREGA AUTH E CSRF, EXIGE ADMINISTRADOR, GARANTE O POST E VALIDA TOKEN CSRF
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/assignments.php');
}

verifyCsrf();

// Verifica se o texto é uma data válida YYYY-MM-DD (o PHP "corrige" datas impossíveis,
// por isso comparamos o resultado com o texto original).
function isValidDate(string $value): bool //VALIDA A DATA COMPRANDO COM STRING ORIGINAL
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

//LE TRAINER E FITNESS CLASS COMO INTEIROS COM O FILTRO E O START DATE
$trainerId = filter_var($_POST['trainer'] ?? null, FILTER_VALIDATE_INT);
$classId   = filter_var($_POST['fitness_class'] ?? null, FILTER_VALIDATE_INT);
$startDate = trim((string) ($_POST['start_date'] ?? ''));

$db = getDatabaseConnection(); //LIGACAO A BASE DE DADOS
$errors = []; //ARRAY DE ERROS

// O treinador tem de ser um número E existir na tabela Trainer.
// (Um utilizador que não seja treinador não pode ser atribuído a uma aula.)
//VERIFICA SE É INTEIRO E SE EXISTE MESMO NA TABELA TRAINER
if ($trainerId === false) {
    $errors[] = 'Escolha um treinador.';
} else {
    $check = $db->prepare('SELECT 1 FROM Trainer WHERE id = ?');
    $check->execute([$trainerId]);
    if ($check->fetchColumn() === false) {
        $errors[] = 'O treinador escolhido não existe.';
    }
}

// A aula tem de existir.
//VERIFICA SE É INTEIRO E SE EXISTE NA TABELA DE FITNESS CLASS
if ($classId === false) {
    $errors[] = 'Escolha uma aula.';
} else {
    $check = $db->prepare('SELECT 1 FROM Fitness_Class WHERE class_id = ?');
    $check->execute([$classId]);
    if ($check->fetchColumn() === false) {
        $errors[] = 'A aula escolhida não existe.';
    }
}

//CONFIRMA QUE A DATA É VALIDA
if (!isValidDate($startDate)) {
    $errors[] = 'A data de início é inválida.';
}

// Só guarda um registo por par treinador-aula (chave primária composta do esquema).
// Verificamos antes para dar uma mensagem clara em vez de um erro técnico da base de dados.
//VERIFICA SE JA EXISTE UMA LINHA EM TRAINER ASSIGNMENT COM O MESMO PAR TRAINER+FITNESS CLASS
//SE JA EXISTIR GUARDA MENSAGEM
if (!$errors) {
    $check = $db->prepare('SELECT 1 FROM Trainer_Assignment WHERE trainer = ? AND fitness_class = ?');
    $check->execute([$trainerId, $classId]);
    if ($check->fetchColumn() !== false) {
        $errors[] = 'Este treinador já está atribuído a esta aula.';
    }
}

//SE HOUVER ERROS GUARDA A MENSAGEM E REDIRECIONA PARA ASSIGNMENTES PHP
if ($errors) {
    foreach ($errors as $error) {
        addMessage('error', $error);
    }
    redirect('/admin/assignments.php');
}

//INSERE NA TABELA TRAINER ASSIGNMENT PASSANDO CURRENTUSERID COMO ADM RESPONSAVEL E DEFINE MENSAGEM DE SUCESSO OU ERRO
try {
    // A coluna "administrator" é NOT NULL: regista quem fez a atribuição (o admin atual),
    // como o enunciado pede ("registar os administradores responsáveis").
    $stmt = $db->prepare(
        'INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$trainerId, $classId, $startDate, currentUserId()]);
    addMessage('success', 'Treinador atribuído à aula.');
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível guardar a atribuição.');
}

redirect('/admin/assignments.php'); //REDIRECIONA