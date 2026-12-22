<?php
// AÇÃO: remove um papel de um utilizador. Nunca escreve HTML.
//ABRE PHP, TIPAGEM ESTRITA, AUTENTICAÇAO E HELPERS, CSRF, PERFIL ADMIN,BLOQUEIA PEDIDOS QUE NAO SEJAM POST, REDIRECIONA DE VOLTA PARA A PAGINA DE PAPEIS E VALIDA TOKEN
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/roles.php');
}

verifyCsrf();

//LE O USER ID DO POST E VALIDA SE É INTEIRO VALIDO E LE ROLE DO POST E FORÇA PARA STRING
$userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
$role   = (string) ($_POST['role'] ?? '');

if ($userId === false) { //SE O ID NAO FOR VALIDO, REGISTA MENSAGEM DE ERRO E VOLTA A LISTAGEM SEM PARAMETRO DE UUTILIZADOR
    addMessage('error', 'Utilizador inválido.');
    redirect('/admin/roles.php');
}

$backUrl = '/admin/roles.php?user=' . $userId; //CONTROI O URL DE RETORNO MANTENDO O UTILIZADOR SELECIONADO

// Uma query fixa por papel. O papel recebido tem de ser uma das chaves deste array,
// por isso nunca entra texto do utilizador no SQL.
$deleteSql = [ //ABRE O MAPA DE QUERIES DE REMOCAO POR PAPEL. QUERY FIXA PARA REMOVER O PAPEL DE MEMBRO, TREINADOR, NUTRICIONISTA E ADMINISTRADOR
    'member'       => 'DELETE FROM Member WHERE id = ?',
    'trainer'      => 'DELETE FROM Trainer WHERE id = ?',
    'nutritionist' => 'DELETE FROM Nutritionist WHERE id = ?',
    'admin'        => 'DELETE FROM Administrator WHERE id = ?',
];
if (!isset($deleteSql[$role])) { //VERIFICA DE $ROLE É UMA CHAVE VALIDA (FUNCIONA COMO LISTA BRANCA)
    addMessage('error', 'Papel inválido.'); //REGISTA ERRO SE O PAPEL FOR FORJADO
    redirect($backUrl); //VOLTA AO ECRA DO UTILIZADOR
}

// Um admin não pode retirar o seu próprio papel de administrador (ficava sem acesso a esta área).
if ($role === 'admin' && $userId === currentUserId()) { //IMPEDE AUTO REMOCAO DO PROPRIO PAPEL DE ADMIN, REGISTA MENSAGEM DE ERRO E REDIRECIONA SEM ALTERAR NADA
    addMessage('error', 'Não pode retirar o seu próprio papel de administrador.');
    redirect($backUrl);
}

$db = getDatabaseConnection(); //LIGACAO PDO A BASE DE DADOS

// Todo o utilizador tem de ter pelo menos um papel ({overlapping and complete} no UML).
// Contamos quantos papéis tem agora: se só tiver este, recusamos.
$stmt = $db->prepare( //PREPARA A CONSULTA QUE SOMA QUANTOS PAPEIS O UTILIZADOR TEM; CONTA AS LINHAS EM MEMBER, ADICIONA AS DE TRAINER, AS DE NUTRICIONIST E ADMINISTRATOR
    'SELECT (SELECT COUNT(*) FROM Member       WHERE id = ?) 
          + (SELECT COUNT(*) FROM Trainer      WHERE id = ?)
          + (SELECT COUNT(*) FROM Nutritionist WHERE id = ?)
          + (SELECT COUNT(*) FROM Administrator WHERE id = ?)'
);
$stmt->execute([$userId, $userId, $userId, $userId]); //EXECUTA PASSANDO O MESMO $USERID PARA AS 4 SUBQUERIES
$totalRoles = (int) $stmt->fetchColumn(); //GUARDA O TOTAL DE PAPEIS COMO INTEIRO

if (!userHasRole($userId, $role)) { //CONFIRMA QUE O UTILIZADOR TEM O MESMO PAPEL QUE SE QUER REMOVER
    addMessage('error', 'O utilizador não tem este papel.'); //REGISTA ERRO SE NAO TIVER
    redirect($backUrl); //REDIRECIONA SEM APAGAR
}
if ($totalRoles <= 1) { //SE SO TIVER 1 PAPEL (OU 0) NAO PODE REMOVER ESSE PAPEL
    addMessage('error', 'Cada utilizador tem de ter pelo menos um papel. Para o remover por completo, elimine o utilizador.');
    redirect($backUrl); //REDIRECIONA SEM APAGAR
}

try { //ABRE BLOCO DE REMOCAO DE BASE DE DADOS
    // O ON DELETE CASCADE apaga os dados que dependem do papel (por exemplo, as atribuições de
    // um treinador ou as inscrições de um membro). Mas os treinos de um treinador e as consultas
    // de um nutricionista NÃO têm CASCADE: se existirem, a base de dados recusa.
    $stmt = $db->prepare($deleteSql[$role]); //PREPARA O DELETE CORRESPONDENTE AO PAPEL
    $stmt->execute([$userId]); //EXECUTA A REMOCAO PARAMETRIZADA
    addMessage('success', 'Papel removido.'); //MENSAGEM DE FEEDBACK DE SUCESSO
} catch (PDOException $ex) { //CAPTURA DE ERROS DE INTEGRIDADE REFERENCIAL/BD
    // Falha típica: administrador com aulas ou atribuições, treinador com treinos ou
    // nutricionista com consultas registados em seu nome.
    addMessage('error', 'Não foi possível remover o papel. Pode ter aulas, atribuições, treinos ou consultas registados em seu nome.'); //MENSAGEM DE ERRO
}

redirect($backUrl); //REDIRECIONA PARA ROLES PHP