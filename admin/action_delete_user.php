<?php
// AÇÃO: elimina um utilizador. Nunca escreve HTML.
//ABRE PHP, TIPAGEM ESTRITA, CARREGA AUTENTICACAO E VALIDACAO CSRF, EXIGE ROLE DE ADMINISTRADOR, REJEITA ACESSOS QUE NAO SEJAM POST E VALIDA TOKEN CSRF
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/users.php');
}

verifyCsrf();

//LE E VALIDA USER_ID COMO INTEIRO
$userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
if ($userId === false) { //SE NAO FOR INTEIRO VALIDA, REGISTA ERRO E VOLTA PARA USERS PHP
    addMessage('error', 'Utilizador inválido.');
    redirect('/admin/users.php');
}

//VALIDACAO NO SERVIDOR PARA IMPEDIR QUE O ADMIN APAGUE A PROPRIA CONTA
// Um admin não pode eliminar a própria conta (ficava sem sessão e podia deixar o site sem admins).
// O botão já vem desativado na vista, mas validamos aqui porque o pedido pode ser forjado.
if ($userId === currentUserId()) {
    addMessage('error', 'Não pode eliminar a sua própria conta.');
    redirect('/admin/users.php');
}

$db = getDatabaseConnection(); //LIGACAO A BD

try { //INICIO DE BLOCO DE ELIMINACAO
    // O ON DELETE CASCADE apaga os papéis do utilizador e os dados que dependem deles
    // (inscrições, treinos, consultas, avaliações, atribuições).
    $stmt = $db->prepare('DELETE FROM User WHERE id = ?'); //PREPARA A REMOCAO PARAMETRIZADA
    $stmt->execute([$userId]); //EXECUTA O DELETE; TABELAS DEPENDENTES DE ON DELETE CASCADE SAO LIMPAS AUTOMATICAMENTE PELA BD
    addMessage('success', 'Utilizador eliminado.'); //FEEDBACK POSITIVO
} catch (PDOException $ex) {
    //CAPTURA ERROS DE RESTRICAO DE CHAVE ESTRANGEIRA 
    //QUANDO O UTILIZADOR ESTA REFERENCIADO POR REGISTOS HISTORICOS/OPERACIONAIS SEM CASCATA
    //COMO AULAS/ATRIBUICOES ADMIN, TREINOS OU CONSULTAS
    addMessage('error', 'Não foi possível eliminar. O utilizador pode ter aulas, atribuições, treinos ou consultas registados em seu nome.'); //MENSAGEM
}

redirect('/admin/users.php'); //REDIRECIONA E VOLTA PARA LISTAGEM