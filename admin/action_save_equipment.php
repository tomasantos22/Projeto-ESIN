<?php
// AÇÃO: recebe o formulário de criar/editar equipamento, valida, guarda e redireciona.
// Nunca escreve HTML.
//ABRE PHP MODO ESTRITO CARREGA AUTH E CSRF, EXIGE ADM, GARANTE POST E VALIDA TOKEN CSRF
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/equipment.php');
}

verifyCsrf();

// Valores permitidos (têm de ser iguais ao CHECK da tabela Equipment).
//LISTA DE ESTADOS DE DISPONIBILIDADE PERMITIDOS
const AVAILABILITIES = ['Available', 'In use', 'Maintenance'];

// Se o formulário trouxe um equipment_id, estamos a EDITAR; senão, a CRIAR.
//DETETA A EDIÇAO, VALIDA ID COMO INTEIRO E LE O NAME TYPE E AVAILABILITY
$isUpdate    = isset($_POST['equipment_id']);
$equipmentId = filter_var($_POST['equipment_id'] ?? null, FILTER_VALIDATE_INT);

$name         = trim((string) ($_POST['name'] ?? ''));
$type         = trim((string) ($_POST['type'] ?? ''));
$availability = (string) ($_POST['availability'] ?? '');

// Se der erro ao editar, voltamos ao modo de edição do mesmo equipamento.
$backUrl = ($isUpdate && $equipmentId !== false)
    ? '/admin/equipment.php?edit=' . $equipmentId
    : '/admin/equipment.php';

// Juntamos todos os erros numa lista para mostrar tudo de uma vez.
$errors = [];

if ($isUpdate && $equipmentId === false) { //SE FOR ATUALIZAÇAO E ID NAO FOR INT VALIDO ADICIONA ERRO
    $errors[] = 'Equipamento inválido.';
}
if ($name === '' || mb_strlen($name) > 100) { //VERIFICA QUE O NAME NAO ESTA VAZIO E TEM NO MAXIMO 100 CARACTERES
    $errors[] = 'O nome é obrigatório (máximo 100 caracteres).';
}
if ($type === '' || mb_strlen($type) > 50) { //VERIFICA QUE O TYPE NAO ESTA VAZIO E TEM NO MAXIMO 50 CARACETRES
    $errors[] = 'O tipo é obrigatório (máximo 50 caracteres).';
}
if (!in_array($availability, AVAILABILITIES, true)) { //CONFIRMA QUE AVAILABILITY PERTENCE A AVAILABILITIES
    $errors[] = 'A disponibilidade é inválida.';
}

if ($errors) { //SE HOUVER ERROS REGISTA CADA MENSAGEM DE ERRO E REDIRECIONA
    foreach ($errors as $error) {
        addMessage('error', $error);
    }
    redirect($backUrl);
}

$db = getDatabaseConnection(); //LIGACAO A DATABASE

try {
    if ($isUpdate) { //SE IS UPDATE FOR VERDADEIRO, EXECUTA E REGISTA MENSAGEM DE SUCESSO
        $stmt = $db->prepare(
            'UPDATE Equipment SET name = ?, type = ?, availability = ? WHERE equipment_id = ?'
        );
        $stmt->execute([$name, $type, $availability, $equipmentId]);
        addMessage('success', 'Equipamento atualizado.');
    } else {  //SE NAO EXECUTAR FAZ INSERT E REGISTA MENSAGEM DE SUCESSO
        $stmt = $db->prepare('INSERT INTO Equipment (name, type, availability) VALUES (?, ?, ?)');
        $stmt->execute([$name, $type, $availability]);
        addMessage('success', 'Equipamento adicionado.');
    }
} catch (PDOException $ex) { //SE FALHAR NA BASE DE DADOS DA MENSAGEM DE ERRO E REDIRECIONA
    addMessage('error', 'Não foi possível guardar as alterações.');
    redirect($backUrl);
}

redirect('/admin/equipment.php');