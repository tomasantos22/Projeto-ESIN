<?php
// AÇÃO: recebe o formulário de criar/editar uma aula, guarda na base de dados
// e redireciona de volta. Nunca escreve HTML.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php'; //CARREGA AUTENTICACAO LIGACAO A BD E FUNCOES CSRF
require_once __DIR__ . '/../includes/csrf.php';

// APENAS ADMINISTRADORES PODE GUARADR OU EDITAR AULAS
requireRole('admin'); 

// 2. Este script só aceita POST. Se alguém o abrir diretamente (GET),
//    volta para a página das aulas. OU SEJA SE ALGUEM TENTAR ACEDER AO URL POR GET REDIRECIONA PARA CLASSES PHP
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/classes.php');
}

// 3. Confirma o token CSRF antes de olhar para os dados.
verifyCsrf();

// 4. Ler e limpar os dados do formulário.
//    Se o formulário trouxe um class_id, estamos a EDITAR; senão, a CRIAR.
$isUpdate    = isset($_POST['class_id']); //VERIFICA SE VEIO O CAMPO OCULTO CLASS ID NO POST PARA SABER SE ESTA A EDITAR TRUE OU A CRIAR FALSE
$classId     = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT); //TENTA CONVERTER O CLASS ID NUM INTEIRO VALIDO
$name        = trim((string) ($_POST['name'] ?? '')); //LE NAME NO POST E CONVERTE PARA STRING E REMOVE ESPAÇOS EXTRA NAS EXTREMIDADES
$description = trim((string) ($_POST['description'] ?? '')); //LE DESCRIÇÃO NO POST E CONVERTE PARA STRING E REMOVE ESPAÇOS EXTRA NAS EXTREMIDADES

// Se der erro ao editar, voltamos ao modo de edição da mesma aula.
$backUrl = ($isUpdate && $classId !== false)
    ? '/admin/classes.php?edit=' . $classId
    : '/admin/classes.php';

// 5. Validar no servidor SE O NOME ESTA VAZIO OU SE PASSA DOS 100 CARACTERES, SE FALHAR DA MENSAGEM DE ERRO (nunca confiar só no HTML do browser).
if ($name === '' || mb_strlen($name) > 100) {
    addMessage('error', 'O nome é obrigatório (máximo 100 caracteres).');
    redirect($backUrl);
}
if ($isUpdate && $classId === false) {  //SE ESTAVA EM EDITAR MAS CLASS ID É INVALIDO REGISTA ERRO E VOLTA PARA CLASSES PHP
    addMessage('error', 'Aula inválida.');
    redirect('/admin/classes.php');
}

// 6. Guardar com prepared statements. Descrição vazia fica NULL na base de dados.
$db = getDatabaseConnection(); //LIGACAO A BASE DE DADOS
$descriptionValue = $description !== '' ? $description : null;

try {
    if ($isUpdate) {  //ATUALIZA A AULA EXISTENTE E DEFINE MENSAGEM DE SUCESSO
        $stmt = $db->prepare('UPDATE Fitness_Class SET name = ?, description = ? WHERE class_id = ?');
        $stmt->execute([$name, $descriptionValue, $classId]);
        addMessage('success', 'Aula atualizada.');
    } else {
        // A coluna "administrator" é NOT NULL: guardamos o admin que criou a aula.
        $stmt = $db->prepare(
            'INSERT INTO Fitness_Class (name, description, administrator) VALUES (?, ?, ?)'
        );
        $stmt->execute([$name, $descriptionValue, currentUserId()]);
        addMessage('success', 'Aula criada.'); //INSERE NOVA AULA NA BD ASSOCIANDO O ID DO ADMINISTRADOR ATUAL E DEFINE MENSAGM DE UALA CRIADA
    }
} catch (PDOException $ex) {
    addMessage('error', 'Não foi possível guardar as alterações.');
    redirect($backUrl); //SE HOUVER ERRO NA BASE DE DADOS GUARDA A MENSAGEM DE ERRO 
}

// 7. Sucesso: volta à lista (a mensagem flash aparece lá).
redirect('/admin/classes.php');