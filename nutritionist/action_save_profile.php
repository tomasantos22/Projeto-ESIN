<?php
// AÇÃO: guarda a especialização e a biografia do nutricionista. Nunca escreve HTML.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICACAO E HELPERS. CARREGA VALIDACAP CSRF, EXIGE PERFIL NUTRICIONISTA
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('nutritionist');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { //SE O PEDIDO NAO VIER DO POST REDIRECIONA DE VOLTA PARA A VISTA DO PERFIL SEM ALTERAR NADA
    redirect('/nutritionist/profile.php');
}

verifyCsrf(); //VALIDA TOKEN CSRF

$specialization = trim((string) ($_POST['specialization'] ?? '')); //LE SPECIALIZATION DO POST, FORÇA PARA STRING E REMOVE ESPEÇOS DAS EXTREMIDADES
$biography      = trim((string) ($_POST['biography'] ?? '')); //LE BIOGRAPHY DO POST, FORÇA PARA STRING E REMOVE ESPEÇOS DAS EXTREMIDADES

// Os dois campos são NOT NULL no esquema; limitamos o tamanho.
if ($specialization === '' || strlen($specialization) > 100) { //VALIDA DE A ESPECIALIZACAO ESTA VAZIA OU ULTRAPASSA 100 CARACTERES
    addMessage('error', 'A especialização é obrigatória (máximo 100 caracteres).'); //SE FOR O CASO, MENSAGEM DE ERRO
    redirect('/nutritionist/profile.php'); //REDIRECIONA DE VOLTA AO PERFIL
}
if ($biography === '' || strlen($biography) > 1000) { //VALIDA SE A BIOGRAFIA ESTA FAZIA OU ULTRAPASSA 1000 CARACTERERES
    addMessage('error', 'A biografia é obrigatória (máximo 1000 caracteres).');//SE FOR O CASO, MENSAGEM DE ERRO
    redirect('/nutritionist/profile.php');//REDIRECIONA DE VOLTA AO PERFIL
}

try { //ABRE O BLOCO PROTEGIDO PARA A OPERACAO DE ESCRITA DA BD
    // O WHERE usa o id da SESSÃO: um nutricionista nunca consegue alterar o perfil de outro,
    // mesmo que forje o pedido.
    $stmt = getDatabaseConnection()->prepare( //OBTEM LIGACAO PDO E PREPARA O UPDATE PARAMETRIZADO
    //ATUALIZA OS DOIS CAMPOOS APENAS NA LINHA DO NUTRICIONISTA AUTENTICADO
        'UPDATE Nutritionist SET specialization = ?, biography = ? WHERE id = ?'
    );
    $stmt->execute([$specialization, $biography, currentUserId()]); //EXECUTA A QUERY PASSANDO OS VALORES E O ID DA SESSAO
    addMessage('success', 'Perfil atualizado.'); //REGISTO DE FEEDBACK POSITIVO NA SESSAO
} catch (PDOException $ex) { //CAPTURA FALHAS DE BASE DE DADOS
    addMessage('error', 'Não foi possível guardar o perfil.'); //MENSAGEM DE ERRO
}

redirect('/nutritionist/profile.php');