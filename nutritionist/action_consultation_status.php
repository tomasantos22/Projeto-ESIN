<?php
// AÇÃO: o nutricionista marca uma consulta como concluída ou cancelada. Nunca escreve HTML.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇÃO E HELPERS, CARREGA VALIDAÇAO CSRF, EXIGE PERFIL DE NUTRICIONISTA
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('nutritionist');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { //SE O PEDIDO NAO VIER DO POST REDIRECIONA DE VOLTA PARA A LISTAGEM DE CONSULTAS
    redirect('/nutritionist/consultations.php');
}

verifyCsrf(); //VALIDA TOKEN CSRF

$consultationId = filter_var($_POST['consultation_id'] ?? null, FILTER_VALIDATE_INT); //LE CONSULTATION_ID DO POST E VALIDA SE É UM INTEIRO VÁLIDO
$status         = (string) ($_POST['status'] ?? ''); //LÊ STATUS DO POST E FORÇA PARA STRING

// Só se pode mudar para estes dois estados (lista branca).
if ($consultationId === false || !in_array($status, ['Completed', 'Cancelled'], true)) { //REJEITA IDS INVÁLIDOS OU ESTADOS FORA DA LISTA BRANCA
    addMessage('error', 'Pedido inválido.'); //REGISTA MENSAGEM DE ERRO
    redirect('/nutritionist/consultations.php'); //REDIRECIONA DE VOLTA
}

$db = getDatabaseConnection(); //LIGAÇÃO PDO Á BD

try { //ABRE O BLOCO PROTEGIDO PARA ATUALIZAÇÃO NA BASE DE DADOS
    // O WHERE garante 3 coisas: a consulta é DESTE nutricionista (id da sessão), ainda está 'Scheduled' e, para concluir, já começou (data de hoje ou anterior). Se alguma falhar, nenhuma linha é alterada.
    if ($status === 'Completed') { //RAMO PARA MARCAR CONSULTA COMO CONCLUIDA
        $stmt = $db->prepare( //PREPARA O UPDATE PARAMETRIZADO
        //DEFINE NOVO ESTADO COMO COMPLETED
        //GARANTE QUE A CONSULTA EXISTE E PERTENCE AO NUTRICIONISTA AUTENTICADO
        //SÓ CONCLUI SE ESTIVER AGENDADA E A DATA JÁ TIVER CHEGADO OU PASSADO
            "UPDATE Nutrition_Consultation SET status = 'Completed'
             WHERE consultation_id = ? AND nutritionist = ?
               AND status = 'Scheduled' AND date <= date('now')"
        );
    } else { //RAMO PARA CANCELAR CONSULTA
        $stmt = $db->prepare(//PREPARA O UPTADE PARAMETRIZADO
        //DEFINE COMO ESTADO COMO CANCELLED
        //GARANTE POSSE DA CONSULTA PELO NUTRICIONISTA AUTENTICADO
        //SÓ CANCELA CONSULTAS AINDA AGENDADAS
            "UPDATE Nutrition_Consultation SET status = 'Cancelled'
             WHERE consultation_id = ? AND nutritionist = ?
               AND status = 'Scheduled'"
        );
    }
    $stmt->execute([$consultationId, currentUserId()]); //EXECUTA PASSANDO O ID DA CONSULTA E O ID DO NUTRICIONISTA DA SESSÃO

    // rowCount() diz quantas linhas foram alteradas: 0 = a condição do WHERE não se verificou.
    if ($stmt->rowCount() === 1) { //SE EXTAMENTE UMA  CONSULTA FOI ATUALIZADA REGISTA A MENSAGEM DE SUCESSO
        addMessage('success', $status === 'Completed' ? 'Consulta concluída.' : 'Consulta cancelada.');
    } else { //SE NENHUMA LINHA MUDOU REGISTA MENSAGEMD E ERRO
        addMessage('error', 'Não foi possível alterar esta consulta.');
    }
} catch (PDOException $ex) { //CAPTURA FALHAS DE BASE DE DADOS
    addMessage('error', 'Não foi possível alterar esta consulta.'); //REGISTA ERRO 
}

redirect('/nutritionist/consultations.php');