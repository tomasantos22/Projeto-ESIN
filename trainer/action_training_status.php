<?php
// AÇÃO: o treinador marca um treino pessoal como concluído ou cancelado. Nunca escreve HTML.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E HELPERS, CARREGA VALIDACAO CSRF, EXIGE PERFIL DE TREINADOR
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { //SE O PEDIDO NAO VIER DO POST REDIRECIONA DE VOLTA PARA A LISTAGEM DE TREINOS
    redirect('/trainer/sessions.php');
}

verifyCsrf(); //VALIDA TOKEN CSRF

$sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT); //LE SESSION_ID DO POST E VALIDA SE É UM NUMERO INTEIRO
$status    = (string) ($_POST['status'] ?? ''); //LE STATUS DO POST E FORÇA PARA STRING

// Só se pode mudar para estes dois estados (lista branca).
if ($sessionId === false || !in_array($status, ['Completed', 'Cancelled'], true)) { //REJEITA ID INVALIDOS OU ESTADOS FORA DA LISTA BRANCA
    addMessage('error', 'Pedido inválido.'); //REGISTA MENSAGEM DE ERRO NA SESSAO
    redirect('/trainer/sessions.php'); //REDIRECIONA DE VOLTA
}

$db = getDatabaseConnection(); //ABRE LIGACAO PDO Á BD

try { //ABRE BLOCO PROTEGIDO PARA ATUALIZACAO DOS DADOS
    // O WHERE garante 3 coisas: o treino é DESTE treinador (id da sessão), ainda está
    // 'Scheduled' (não se mexe em treinos já concluídos ou cancelados) e, para concluir,
    // já começou (data de hoje ou anterior). Se alguma falhar, nenhuma linha é alterada.
    if ($status === 'Completed') { //RAMO PARA MARCAR O TREINO COMO CONCLUIDO
        $stmt = $db->prepare( //PREPARA O UPDATE PARAMETRIZADO
        //DEFINE O NOVO ESTADO COMO COMPLETED
        //GARANTE QUE O TREINO EXISTE E PERTENCE AO TREINADOR AUTENTICADO
        //SO CONCLUI SE ESTIVER AGENDADO E A DATA JA TIVER CHEGADO OU PASSADO
            "UPDATE Personal_Training_Session SET status = 'Completed' 
             WHERE personal_session_id = ? AND trainer = ?
               AND status = 'Scheduled' AND date <= date('now')"
        );
    } else { //RAMO PARA CANCELAR TREINOS
        $stmt = $db->prepare( //PREPARA UPDATE PARAMETRIZADO
        //DEFINE NOVO ESTADO COMO CANCELLED
        //GARANTE POSSE DO TREINO PELO TREINADOR AUTENTICADO
        //SO CANCELA TREINOS AINDA AGENDADOS
            "UPDATE Personal_Training_Session SET status = 'Cancelled'
             WHERE personal_session_id = ? AND trainer = ?
               AND status = 'Scheduled'"
        );
    }
    $stmt->execute([$sessionId, currentUserId()]); //EXECUTA PASSANDO O ID DO TREINO E O ID DO TREINADOR DA SESSAO

    // rowCount() diz quantas linhas foram alteradas: 0 = a condição do WHERE não se verificou.
    if ($stmt->rowCount() === 1) { //SE EXTAMENTE UM TREINO FOI ATUALIZADO REGISTA MENSAGEM DE SUCESSO CORRESPONDENTE
        addMessage('success', $status === 'Completed' ? 'Treino concluído.' : 'Treino cancelado.');
    } else { //SE NENHUMA LINHA MUDOU (TREINO INEXISTENTE, OUTRO TREINADOR, REGISTA MENSAGEM DE ERRO)
        addMessage('error', 'Não foi possível alterar este treino.');
    }
} catch (PDOException $ex) { //CAPTURA FALHAS DE BASE DE DADOS E REGISTA MENSAGEM DE ERRO
    addMessage('error', 'Não foi possível alterar este treino.');
}

redirect('/trainer/sessions.php');