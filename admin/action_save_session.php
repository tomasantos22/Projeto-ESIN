<?php
// AÇÃO: recebe o formulário de criar/editar uma sessão, valida, guarda e redireciona.
// declara, carrega e exige perfil administrador e confirma que o pedido veio do post e se nao vier redireciona para sessions php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/sessions.php');
}

verifyCsrf(); //VALIDA TOKEN CSRF

// Estados permitidos (têm de ser iguais ao CHECK da tabela Class_Session).
const SESSION_STATUSES = ['Scheduled', 'Completed', 'Cancelled'];

// Verifica se o texto é uma data válida YYYY-MM-DD. O PHP "corrige" datas
// impossíveis (31 de fevereiro passa a março), por isso comparamos com o original.
function isValidDate(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

// O mesmo para horas HH:MM (24 horas).
function isValidTime(string $value): bool
{
    $d = DateTime::createFromFormat('H:i', $value);
    return $d !== false && $d->format('H:i') === $value;
}

// Se o formulário trouxe um session_id, estamos a EDITAR; senão, a CRIAR.
// DETETA SE É ATUALIZAÇÃO
// VALIDA SESSION ID, FITNESS CLASS E CAPACITY COM O FILTER VALIDATE E LIMPA E CONVERTE DATE START TIME END TIME E STATUS
$isUpdate  = isset($_POST['session_id']);
$sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);

$classId  = filter_var($_POST['fitness_class'] ?? null, FILTER_VALIDATE_INT);
$date     = trim((string) ($_POST['date'] ?? ''));
$start    = trim((string) ($_POST['start_time'] ?? ''));
$end      = trim((string) ($_POST['end_time'] ?? ''));
$capacity = filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT);
$status   = (string) ($_POST['status'] ?? '');

// Se der erro ao editar, voltamos ao modo de edição da mesma sessão.
$backUrl = ($isUpdate && $sessionId !== false)
    ? '/admin/sessions.php?edit=' . $sessionId
    : '/admin/sessions.php';

$db = getDatabaseConnection(); //LIGACAO A BASE DE DADOS

// Juntamos todos os erros numa lista para mostrar tudo de uma vez.
$errors = [];

if ($isUpdate && $sessionId === false) {  //VALIDA SE SESSION ID É INTEIRO QUANDO ISUPDATE É VERDADEIRO
    $errors[] = 'Sessão inválida.';
}

// A aula tem de ser um número e existir na base de dados.
if ($classId === false) {  //VERIFICA SE CLASS ID É INTEIRO VALIDO E SE ESSA AULA EXISTE NA TABELA
    $errors[] = 'Escolha uma aula.';
} else {
    $check = $db->prepare('SELECT 1 FROM Fitness_Class WHERE class_id = ?');
    $check->execute([$classId]);
    if ($check->fetchColumn() === false) {
        $errors[] = 'A aula escolhida não existe.';
    }
}

if (!isValidDate($date)) {  //VALIDA DATA, HORAS DE INICIO E FIM E GARANTE QUE END>START
    $errors[] = 'A data é inválida.';
}
if (!isValidTime($start) || !isValidTime($end)) {
    $errors[] = 'As horas são inválidas.';
} elseif ($end <= $start) {
    // Horas HH:MM com zeros à esquerda comparam-se bem como texto.
    $errors[] = 'A hora de fim tem de ser depois da hora de início.';
}
if ($capacity === false || $capacity < 1) {  //GARANTE QUE A CAPACIDADE É UM INTEIRO MAIOR QUE ZERO
    $errors[] = 'A capacidade tem de ser um número maior que 0.';
}
if (!in_array($status, SESSION_STATUSES, true)) { //GARANTE QUE O STATUS ESTA EM SESSIONS STATUSES
    $errors[] = 'O estado é inválido.';
}

// Ao editar, a capacidade não pode ficar abaixo das inscrições ativas.
// (O trigger da base de dados só impede NOVAS inscrições numa sessão cheia.)
//CONTA QUANTAS INSCRICOES ACTIVE EXISTEM NO CLASS ENROLLMENT PARA A SESSAO X E IMPEDE QUE A CAPACIDADE FIQUE INFERIOR A ESSE NUMERO
if ($isUpdate && $sessionId !== false && $capacity !== false && $capacity >= 1) {
    $count = $db->prepare(
        "SELECT COUNT(*) FROM Class_Enrollment WHERE class_session = ? AND status = 'Active'"
    );
    $count->execute([$sessionId]);
    $active = (int) $count->fetchColumn();
    if ($capacity < $active) {
        $errors[] = "Esta sessão já tem $active inscrições ativas; a capacidade não pode ser menor.";
    }
}

// Se houve erros, mostramos todos e voltamos ao formulário.
if ($errors) {
    foreach ($errors as $error) {
        addMessage('error', $error);
    }
    redirect($backUrl);
}

// Tudo válido: guardar com prepared statements.
// SE ISUPDATE FOR VERDADEIRO EXECUTA O UPDATE E GUARDA MENSAGEM DE SUCESSO
// CASO CONTRARIO EXECUTA INSERT INTO E GUARDA MENSAGEM DE SUCESSO
try {
    if ($isUpdate) {
        $stmt = $db->prepare(
            'UPDATE Class_Session
             SET date = ?, start_time = ?, end_time = ?, capacity = ?, status = ?, fitness_class = ?
             WHERE session_id = ?'
        );
        $stmt->execute([$date, $start, $end, $capacity, $status, $classId, $sessionId]);
        addMessage('success', 'Sessão atualizada.');
    } else {
        $stmt = $db->prepare(
            'INSERT INTO Class_Session (date, start_time, end_time, capacity, status, fitness_class)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$date, $start, $end, $capacity, $status, $classId]);
        addMessage('success', 'Sessão criada.');
    }
} catch (PDOException $ex) {    //SE HOUVER ERRO NA BASE DE DADOS, REGISTA O ERRO E VOLTA
    addMessage('error', 'Não foi possível guardar as alterações.');
    redirect($backUrl);
}

redirect('/admin/sessions.php');  //REDIRECIONA PARA A LOISTA DE SESSOES