<?php
// PAINEL DO NUTRICIONISTA: resumo das consultas. Só MOSTRA dados.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E HELPERS, EXIGE PERFIL DE NUTRICIONISTA, ABRE LIGACAO PDO Á BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('nutritionist');
$db = getDatabaseConnection();

// O id do nutricionista é o do utilizador com sessão iniciada (cada um só vê os seus dados).
$me = currentUserId(); //GUARDA ID DO NUTRICIONISTA COM SESSAP INICIADA

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Nome do nutricionista.
$stmt = $db->prepare('SELECT name FROM User WHERE id = ?'); //PREPARA CONSULTA PARAMETRIZADA DO NOME
$stmt->execute([$me]); //EXECUTA ID DA SESSAO
$user = $stmt->fetch(); //GUARDA O REGISTO COM NAME

// Números do resumo (cada subquery tem o seu "?" = id do nutricionista)
$stmt = $db->prepare( //PREPARA CONSULTA AGREGADA DO RESUMO
//INICIA CONTAGEM DE CONSULTAS JA CONCLUIDAS (SEM FILTRO DE DATA, PARA HISTORICO TOTAL)
//CONTA MEMBROS ÚNICOS ACOMPANHADOS SEM DUPLICAR QUEM TEVE VÁRIAS CONSULTAS
    "SELECT (SELECT COUNT(*) FROM Nutrition_Consultation
              WHERE nutritionist = ? AND status = 'Scheduled' AND date >= date('now')) AS upcoming,
            (SELECT COUNT(*) FROM Nutrition_Consultation
              WHERE nutritionist = ? AND status = 'Completed') AS completed,
            (SELECT COUNT(DISTINCT member) FROM Nutrition_Consultation
              WHERE nutritionist = ?) AS members"
);
$stmt->execute([$me, $me, $me]); //EXECUTA PASSANDO $ME PARA CADA UM DOS 3 PLACEHOLDERS ?
$stats = $stmt->fetch(); //GUARDA OS 3 TOTAIS NUM ARRAY ASSOCIATIVO

// Próximas consultas, com o nome do membro (JOIN com User).
$stmt = $db->prepare( //PREPARA CONSULTA DAS PRÓXIMAS CONSULTAS DO NUTRICIONISTA
//SELECIONA DATA, HORA E NOME DO MEMBRO
//TABELA BASE DAS CONSULTAS DE NUTRIÇAO
//JUNTA USER PARA OBTER O NOME DO MEMBRO
//FILTRA CONSULTAS FUTURAS AGENDADAS DESTE NUTRICIONISTA
//ORDENA CRONOLOGICAMENTE
//LIMITA ÁS 8 PROXIMAS CONSULTAS
    "SELECT n.date, n.start_time, n.end_time, u.name AS member_name
     FROM Nutrition_Consultation n
     JOIN User u ON u.id = n.member
     WHERE n.nutritionist = ? AND n.status = 'Scheduled' AND n.date >= date('now')
     ORDER BY n.date, n.start_time
     LIMIT 8"
);
$stmt->execute([$me]); //EXECUTA COM O ID DO NUTRICIONISTA
$consultations = $stmt->fetchAll(); //GUARDA TODAS AS CONSULTAS DEVOLVIDAS

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Painel do nutricionista'; //DEFINE TITULO DA PAGINA PARA O CABEÇALHO
require __DIR__ . '/../templates/staff_header.php'; //INCLUI CABEÇALHO COMUM DE STAFF
?>

<h1>Olá, <?= e($user['name']) ?></h1>  <!-- SAUDAÇAO COM NOME ESCAPADO CONTRA XSS -->
<p class="admin-note">Painel do nutricionista.</p> <!-- NOTA INTRODUTORIA -->

<div class="admin-stats"> <!-- CONTENTOR DOS 3 CARTOES DE METRICA -->
    <div class="admin-stat"><strong><?= (int) $stats['upcoming'] ?></strong><span>Consultas agendadas</span></div> <!-- CARTAO DE CONSULTAS AGENDADAS FORÇADO A INTEIRO-->
    <div class="admin-stat"><strong><?= (int) $stats['completed'] ?></strong><span>Consultas concluídas</span></div>  <!-- CARTAO DE CONSULTAS CONCLUIDAS FORÇADO A INTEIRO -->
    <div class="admin-stat"><strong><?= (int) $stats['members'] ?></strong><span>Membros acompanhados</span></div> <!-- CARTAO DE MEMBROS UNICOS ACOMPANHADPS FORÇADO A INTEIRO -->
</div>

<section class="admin-section"> <!-- SECÇAO DAS PROXIMAS CONSULTAS -->
    <h2>Próximas consultas</h2> <!-- TITULO DA SECCAO -->
    <div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA -->
        <table class="admin-table"> <!-- ABRE A TABELA DE CONSULTAS -->
            <tr><th>Membro</th><th>Data</th><th>Horário</th></tr> <!-- CABEÇALHO DAS 3 COLUNAS -->
            <?php foreach ($consultations as $consultation): ?> <!-- CICLO POR CADA CONSULTA -->
                <tr>
                    <td><?= e($consultation['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO CONTRA XSS -->
                    <td><?= e($consultation['date']) ?></td> <!-- DATA ESCAPADA -->
                    <td><?= e($consultation['start_time']) ?> - <?= e($consultation['end_time']) ?></td> <!-- INTERVALO HORARIO ESCAPADO-->
                </tr>
            <?php endforeach; ?>
            <?php if (!$consultations): ?> <!-- SE NAO HOUVER CONSULTAS MOSTRA MENSAGEM VAZIA A OCUPAR 3 COLUNAS -->
                <tr><td colspan="3" class="admin-empty">Não há consultas agendadas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>