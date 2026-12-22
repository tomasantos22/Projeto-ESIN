<?php
// AÇÃO: cria ou atualiza um utilizador. Nunca escreve HTML.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E PROTEÇAO CSRF, EXIGE ROLE ADMINITRADOR, BLOQUEIA ACESSOS DIRETOS POR GET E VALIDA TOKEN CSRF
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
$userId   = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT); //TENTA CORVERTER USER ID PARA INTEIRO VALIDO

$name  = trim((string) ($_POST['name'] ?? '')); //LIMPA ESPAÇOS NAS EXTREMIDADES
// Emails em minúsculas, para "Ana@gym.pt" e "ana@gym.pt" não contarem como diferentes.
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$phone = trim((string) ($_POST['phone'] ?? ''));
// A password NÃO leva trim(): os espaços podem fazer parte dela.
$password = (string) ($_POST['password'] ?? '');

//DEFINE O DESTINO EM CASO DE ERRO
$backUrl = ($isUpdate && $userId !== false)
    ? '/admin/users.php?edit=' . $userId
    : '/admin/users.php';

$db = getDatabaseConnection(); //LIGACAO DB
$errors = []; //ACUMULA MENSAGENS DE VALIDACAO

if ($isUpdate && $userId === false) { //REJEITA ID MAL FORMADOS EM EDICAO
    $errors[] = 'Utilizador inválido.';
}
if ($name === '' || strlen($name) > 100) { //NOME OBRIGATORIO MAX 100 CARACTERES
    $errors[] = 'O nome é obrigatório (máximo 100 caracteres).';
}
//VALIDA FORMATO DE EMAIL E LIMITE DE TAMANHO
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    $errors[] = 'O email é inválido.';
}
// Telefone é opcional; se existir, só dígitos, + e espaços (9 a 20 caracteres).
if ($phone !== '' && !preg_match('/^[0-9+ ]{9,20}$/', $phone)) {
    $errors[] = 'O telefone é inválido.';
}
// Ao criar a password é obrigatória com pelo menos 8 carcatereres; 
if (!$isUpdate && strlen($password) < 8) {
    $errors[] = 'A password tem de ter pelo menos 8 caracteres.';
}
//ao editar só se for para mudar, so valida o tamanho se o utilizadro escreveu uma nova password.
if ($isUpdate && $password !== '' && strlen($password) < 8) {
    $errors[] = 'A nova password tem de ter pelo menos 8 caracteres.';
}

// O email é UNIQUE no esquema. Verificamos antes para dar uma mensagem clara.
// Ao editar, ignoramos o próprio utilizador (senão o seu email contava como repetido).
if (!$errors) { //SO CONSULTA A BD PARA DUPLICADOS SE OS FORMATOS BASICOS FOREM VALIDOS
    $excludeId = $isUpdate ? $userId : 0; //EM EDICAO EXCLUI O PROPRIO ID DA VERIFICACAO DE DUPLICADO
    $check = $db->prepare('SELECT 1 FROM User WHERE email = ? AND id != ?');//CONSULTA PARAMETRIZADA DE UNICIDADE
    $check->execute([$email, $excludeId]); //EXECUTA VERIFICACAO
    if ($check->fetchColumn() !== false) { //REGISTA ERRO ANTES DE BATER NO UNIQUE DA BD
        $errors[] = 'Já existe um utilizador com este email.';
    }
}

if ($errors) { //GUARDA ERROS EM MENSAGENS FLASH E VOLTA ATRAS
    foreach ($errors as $error) {
        addMessage('error', $error);
    }
    redirect($backUrl);
}

$phoneValue = $phone !== '' ? $phone : null; //TELEFONE VAZIO FICA NULL

try { //INICIA BLOCO DE GRAVACAO COM CAPTURA DED PDOEXCEPTION
    if ($isUpdate) { //RAMO DE ATUALIZACAO
        if ($password !== '') { //SE HOUVER ALGUMA PASSWORD USA USER INCLUINDO PASSWORD_HASH
            // Nova password: guardamos o HASH, nunca a password em texto.
            $stmt = $db->prepare(
                'UPDATE User SET name = ?, email = ?, phone = ?, password_hash = ? WHERE id = ?'
            );
            $stmt->execute([$name, $email, $phoneValue, password_hash($password, PASSWORD_DEFAULT), $userId]);
        } else { //CASO CONTRARIO FAZ UPDATE DE NAME EMAIL E PHONE PRESERVANDO O HASH ATUAL
            $stmt = $db->prepare('UPDATE User SET name = ?, email = ?, phone = ? WHERE id = ?');
            $stmt->execute([$name, $email, $phoneValue, $userId]);
        }
        addMessage('success', 'Utilizador atualizado.'); //FEEDBACK DE SUCESSO
    } else { //RAMO DE CRIAÇAO
        // Criar utilizador = 2 inserts (User + Member). Se um falhar, o outro não deve ficar:
        // a transação garante que ou ficam os dois ou nenhum. Um utilizador sem papel
        // violaria o modelo ({overlapping and complete}).
        $db->beginTransaction(); //ABRE TRANSACAO PORQE CRIAR O UTILIZADOR EXIGE OS 2 INSERTS
        $stmt = $db->prepare('INSERT INTO User (name, phone, email, password_hash) VALUES (?, ?, ?, ?)'); //INSERE O REGISTO BASE E OBTEM O ID GERADO
        $stmt->execute([$name, $phoneValue, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $newId = (int) $db->lastInsertId();

        $stmt = $db->prepare('INSERT INTO Member (id, registration_date) VALUES (?, ?)'); //ATRIBUI O PAPEL INICIAL DE MEMBER
        $stmt->execute([$newId, date('Y-m-d')]);
        $db->commit(); //CONFIRMA AMBAS AS INSERCOES
        addMessage('success', 'Utilizador criado como Membro.'); //FEEDBACK DE SUCESSO
    }
} catch (PDOException $ex) { //CAPTURA FALHAS BD
    // Se a transação ficou a meio, desfaz tudo.
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    //MENSAGEM DE ERRO E VOLTA AO FORMULARIO
    addMessage('error', 'Não foi possível guardar o utilizador.');
    redirect($backUrl);
}

redirect('/admin/users.php'); //REDIRECIONA PARA LISTAGEM APOS SUCESSO