<?php
// AÇÃO: o administrador guarda a especialização e a biografia de um treinador ou nutricionista.
// Nunca escreve HTML.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇÃO E HELPERS, VALIDAÇÃO CSRF, EXIGE PERFIL DE ADMIN
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { //SE O PERFIL NAO VIER DO POST REDIRECIONA PARA A VISTA DE PERFIS SEM ALTERAR NADA
    redirect('/admin/profiles.php');
}

verifyCsrf(); //VALIDA TOKEN CSRF

$userId         = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT); //LÊ USER_ID DO POST E VALIDA SE É VÁLIDO
$role           = (string) ($_POST['role'] ?? ''); //LÊ ROLE DO POST E FORÇA PARA STRING
$specialization = trim((string) ($_POST['specialization'] ?? ''));//LÊ SPECIALIZATION E FORÇA PARA STRING E REMOVE ESPAÇOS DAS EXTREMIDADES
$biography      = trim((string) ($_POST['biography'] ?? ''));//LÊ BIOGRAPHY E FORÇA PARA STRING E REMOVE ESPAÇOS DAS EXTREMIDADES

// Uma query fixa por papel. O papel recebido tem de ser uma das chaves deste array,
// por isso nunca entra texto do utilizador no SQL.
$updateSql = [ //ABRE MAPA DE QUERIES PARAMETRIZADAS POR PAPEL
    'trainer'      => 'UPDATE Trainer SET specialization = ?, biography = ? WHERE id = ?', //QUERY FIXA PARA ATUALIZAR A TABELA TRAINER
    'nutritionist' => 'UPDATE Nutritionist SET specialization = ?, biography = ? WHERE id = ?', //QUERY FIXA PARA ATUALIZAR A TABELA NUTRICIONIST
];
if ($userId === false || !isset($updateSql[$role])) { //REJEITA ID INVÁLIDO OU PAPEL INEXISTENTE NA LISTA BRANCA
    addMessage('error', 'Pedido inválido.');//MENSAGEM DE ERRO
    redirect('/admin/profiles.php');//REDIRECIONA PARA LISTAGEM DE PERFIS
}

// Se der erro, voltamos ao formulário do mesmo perfil.
$backUrl = '/admin/profiles.php?role=' . $role . '&user=' . $userId; //CONSTROI URL PARA REABRIR O FORMULÁRIO DE EDIÇÃO DO MESMO UTILIZADOR E PAPEL

// Os dois campos são NOT NULL no esquema; limitamos o tamanho.
if ($specialization === '' || strlen($specialization) > 100) { //VALIDA SE A ESPECIALIZAÇÃO ESTÁ VAZIA OU EXCEDE 100 CARACTERES
    addMessage('error', 'A especialização é obrigatória (máximo 100 caracteres).'); //REGISTA ERRO
    redirect($backUrl); //VOLTA AO FORMULÁRIO DE EDIÇÃO
}
if ($biography === '' || strlen($biography) > 1000) { //VALIDA SE A BIOGRAFIA ESTA VAZIA OU EXCEDE 1000 CARACTERES
    addMessage('error', 'A biografia é obrigatória (máximo 1000 caracteres).');//MENSAGEM DE ERRO
    redirect($backUrl);//REDIRECIONA
}

try { //ABRE BLOBO PROTEGIDO PATA A ESCRITA NA BASE DE DADOS
    $stmt = getDatabaseConnection()->prepare($updateSql[$role]); //OBTÉM LIGACAO PDO E PREPARA QUERY FIXA CORRESPONDENTE AO PAPEL
    $stmt->execute([$specialization, $biography, $userId]);//EXECUTA PASSANDO OS VALORES VALIDADOS E O ID DO UTILIZADOR ALVO

    // rowCount() diz quantas linhas foram alteradas: 0 = esse utilizador não tem esse papel.
    if ($stmt->rowCount() === 1) {  //SE EXTAMENTE UMA LINHA FOI ATUALIZADA REGISTA MENSAGEM DE SUCESSO
        addMessage('success', 'Perfil atualizado.');
    } else { //SE NENHYMA FOI ALTERADA REGISTA ERRO
        addMessage('error', 'Esse utilizador não tem este papel.');
    }
} catch (PDOException $ex) { //CAPTURA FALHAS NA BD E REGISTA ERRO
    addMessage('error', 'Não foi possível guardar o perfil.');
}

redirect('/admin/profiles.php');