<?php
// AÇÃO: guarda a especialização e a biografia do treinador. Nunca escreve HTML.
//ABRE PHP, ATIVA TIPAGEM, CARREGA AUTENTICACAO E HELPERS, FUNÇAO DE VALIDACAO CSRF, EXIGE PERFIL DE TREINADOR
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { //SE O PEDIDO NAO VIER DO POST REDIRECIONA DE VOLTA PARA A VISTA DO PERFIL SEM ALTERAR NADA
    redirect('/trainer/profile.php');
}

verifyCsrf(); //VALIDA TOKEN CSRF ANTES DE PROCESSAR OS DADOS

$specialization = trim((string) ($_POST['specialization'] ?? '')); //LE SPECIALIZATION DO POST, FORÇA PARA STRING E REMOVE ESPACOS DAS EXTREMIDADES
$biography      = trim((string) ($_POST['biography'] ?? '')); //LE BIOGRAPHY DO POST, FORÇA PARA STRING E REMOVE ESPACOS DAS EXTREMIDADES

// Os dois campos são NOT NULL no esquema; limitamos o tamanho.
if ($specialization === '' || strlen($specialization) > 100) { //VALIDA SE A ESPECIALIZAÇAO ESTA VAZIA OU ULTRAPASSA 100 CARACTERES
    addMessage('error', 'A especialização é obrigatória (máximo 100 caracteres).'); //SE FOR O CASO, MENSAGEM DE ERRO 
    redirect('/trainer/profile.php'); //REDIRECIONA DE VOLTA AO PERFIL
}
if ($biography === '' || strlen($biography) > 1000) { //VALIDA SE A BIOGRAFIA ESTA VAZIA OU ULTRPASSA OS 100 CARCATERES
    addMessage('error', 'A biografia é obrigatória (máximo 1000 caracteres).');//SE FOR O CASO, MENSAGEM DE ERRO 
    redirect('/trainer/profile.php');//REDIRECIONA DE VOLTA AO PERFIL
}

try { //ABRE BLOCO PROTEGIDO PARA A OPERACAO DE ESCRITA NA BASE DE DADOS
    // O WHERE usa o id da SESSÃO: um treinador nunca consegue alterar o perfil de outro, mesmo que forje o pedido.
    //Ou seja, reforça a protecao contra IDOR/escalonamento horizontal, explica que ignorar user_iid do post impede falsificaçao
    $stmt = getDatabaseConnection()->prepare( //OBTEM LIGACAO PDO E PREPARA UPDATE PARAMETRIZADO
        'UPDATE Trainer SET specialization = ?, biography = ? WHERE id = ?' //ATUALIZA OS DOOIS CAMPOS APENAS NA LINHA DO TREINADOR AUTENTICADO
    );
    $stmt->execute([$specialization, $biography, currentUserId()]); //EXECUTA A QUERY PASSANDO OS VALORES E O ID DA SESSAO
    addMessage('success', 'Perfil atualizado.'); //REGISTA FEEDBACK POSITIVO NA SESSAO 
} catch (PDOException $ex) { //CAPTURA FALHAS DE BD
    addMessage('error', 'Não foi possível guardar o perfil.'); //MENSAGEM DE ERRO
}

redirect('/trainer/profile.php'); //REDIRECIONA DE VOLTA A PROFILE PHP