<?php
// VISTA: consultas do nutricionista. Só MOSTRA dados.
// Quem altera o estado é action_consultation_status.php.
//ABRE PHP,ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E HELPERS, CARREGA HELPERS CSRF, EXIGE PERFIL DE NUTRICIONISTA, ABRE LIGACAO PDO Á BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('nutritionist');
$db = getDatabaseConnection();
$me = currentUserId(); //GUARDA O ID DO NUTRICIONISTA AUTENTICADO PARA ISOLAR AS SUAS CONSULTAS

// Estados permitidos (iguais ao CHECK da tabela Nutrition_Consultation).
const CONSULTATION_STATUSES = ['Scheduled', 'Completed', 'Cancelled']; //LISTA BRANCA DE ESTADOS VALIDOS

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro opcional por estado: /nutritionist/consultations.php?status=Completed
$filterStatus = $_GET['status'] ?? ''; //LE STATUS DO GET OU STRING VAZIA SE AUSENTE
if (!in_array($filterStatus, CONSULTATION_STATUSES, true)) { //VALIDA ESTRITAMENTE SE O VALOR PERTENCE Á LISTA DOS ESTADOS PERMITIDOS
    $filterStatus = null; //SE NAO FOR VALIDO (OU ESTIVER VAZIO) DESATIVA O FILTRO
}

// Consultas deste nutricionista, com o nome e o email do membro (JOIN com User).
// "(? IS NULL OR ...)": se o filtro for NULL mostra todas.
$stmt = $db->prepare( //PREPARA A CONSULTA PARAMETRIZADA DAS CONSULTAS
//SELECIONA ID, DATA, HORAS E ESTADO DA CONSULTA
//SELECIONA NOME E EMAIL DO MEMBRO ATRAVÉS DE USER
//TABELA BASE DAS CONSULTAS DE NUTRIÇÃO
//JUNTA USER PARA OBTER OS DADOS DO MEMBRO
//FILTRA APENAS AS CONSULTAS ATRIBUIDAS A ESTE NUTRICIONISTA~
//APLICA O FILTRO DE ESTADO APENAS QUANDO $FILTERSTATUS NÃO É NULL
//ORDENA DAS CONSULTAS MAIS RECENTES PARA AS MAIS ANTIGAS, DEPOIS POR HORA
    'SELECT n.consultation_id, n.date, n.start_time, n.end_time, n.status,
            u.name AS member_name, u.email AS member_email
     FROM Nutrition_Consultation n
     JOIN User u ON u.id = n.member
     WHERE n.nutritionist = ?
       AND (? IS NULL OR n.status = ?)
     ORDER BY n.date DESC, n.start_time'
);
$stmt->execute([$me, $filterStatus, $filterStatus]); //EXECUTA PASSANDO $ME E 2X $FILTERSTATUS
$consultations = $stmt->fetchAll(); //GUARDA TODAS AS CONSULTAS DEVOLVIDAS

$statusBadges = ['Scheduled' => 'badge-info', 'Completed' => 'badge-ok', 'Cancelled' => 'badge-muted']; //ASSOCIA CADA ESTADO Á RESPETICA CLASSE VISUAL DE BADGE
$today = date('Y-m-d'); //GUARDA A DATA DE HOJE PARA VERIFICAR SE A CONSULTA JÁ PODE SER CONCLUÍDA

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Consultas'; //TITULO DA PÁGINA PARA CABEÇALHO
require __DIR__ . '/../templates/staff_header.php'; //INCLUI CABEÇALHO COMUM DE STAFF
?>
<!-- HTML -->
<h1>Consultas</h1> <!-- TITULO PRINCIPAL DA PÁGINA -->
<p class="admin-note">Marca como concluída uma consulta que já aconteceu, ou cancela uma consulta agendada.</p> <!-- NOTA COM REGRAS DE TRANSIÇÃO DE ESTADO -->

<!--  Filtro: GET, porque só lê dadoS -->
<form method="get" class="admin-filters"> <!-- FORMULÁRIO DE FILTRAGEM POR ESTADO-->
    <select name="status"> <!-- DROPDOWN PARA O PARAMETRO STATUS-->
        <option value="">Todos os estados</option> <!-- OPÇÃO NEUTRA PARA NAO FILTRAR-->
        <?php foreach (CONSULTATION_STATUSES as $s): ?> <!-- PERCORRE OS 3 ESTADOS VÁLIDOS -->
            <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option> <!-- GERA CADA OPÇÃO, MARCA SELECTED NO FILTRO ATIVO E ESCAPA COM E() -->
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Filtrar</button> <!-- BOTÃO PARA SUBMETER O FILTRO -->
    <?php if ($filterStatus !== null): ?> <!-- SE HOUVER UM FILTRO ATIVO MOSTRA O BOTÃO PARA LIMPAR O FILTRO -->
        <a class="admin-button admin-button-secondary" href="/nutritionist/consultations.php">Limpar</a>
    <?php endif; ?>
</form>

<div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA -->
    <table class="admin-table"><!-- ABRE TABELA DE CONSULTAS -->
        <tr>
            <th>Membro</th><th>Email</th><th>Data</th><th>Horário</th><th>Estado</th><th></th> <!-- CABEÇALHO DE 6 COLUNAS (ÚLTIMA COM OS BOTÕES DE AÇÃO) -->
        </tr>
        <?php foreach ($consultations as $consultation): ?> <!-- PERCORRE CADA CONSULTA DEVOLVIDA -->
            <tr>
                <td><?= e($consultation['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO CONTRA XSS -->
                <td><?= e($consultation['member_email']) ?></td> <!-- EMAIL DO MEMBRO ESCAPADO -->
                <td><?= e($consultation['date']) ?></td> <!-- DATA DA CONSULTA ESCAPADA -->
                <td><?= e($consultation['start_time']) ?> - <?= e($consultation['end_time']) ?></td> <!-- INTERVALO HORÁRIO ESCAPADO -->
                <td>
                    <span class="admin-badge <?= $statusBadges[$consultation['status']] ?? 'badge-muted' ?>"> <!-- APLICA A CLASSE DE COR DO BADGE DO FALLBACK SEGURO -->
                        <?= e($consultation['status']) ?> <!-- TEXTO DO ESTADO ESCAPADO -->
                    </span>
                </td>
                <td class="admin-actions"> <!-- ABRE COLUNA DAS AÇÕES-->
                    <?php if ($consultation['status'] === 'Scheduled'): ?> <!-- SÓ PERMITE AÇÕES SE A CONSULTA AINDA ESTIVER AGENDADA (SCHEDULED) -->
                        <!--   Só se pode concluir uma consulta que já começou (data de hoje ou anterior) -->
                        <?php if ($consultation['date'] <= $today): ?> <!-- SE A DATA DA CONSULTA FOR HOJE OU ANTERIOR ABRE O FORMULÁRIO POST PARA CONCLUIR A CONSULTA -->
                            <form method="post" action="/nutritionist/action_consultation_status.php" class="admin-inline">
                                <?php csrfField(); ?> <!-- INSERE CAMPO OCULTO COM TOKEN CSRF -->
                                <input type="hidden" name="consultation_id" value="<?= (int) $consultation['consultation_id'] ?>"> <!-- ENVIA O ID NUMÉRICO DA CONSULTA -->
                                <input type="hidden" name="status" value="Completed"> <!-- INDICA O NOVO ESTADO PRETENDIDO (COMPLETED) -->
                                <button class="admin-button admin-button-small" type="submit">Concluir</button> <!-- BOTÃO DE SUBMISSÃO PARA CONCLUIR -->
                            </form>
                        <?php endif; ?>
                        <!-- FORMULÁRIO POST PARA CANCELAR A CONSULTA COM CONFIRMAÇÃO NO BROWSER ANTES DE ENVIAR-->
                        <form method="post" action="/nutritionist/action_consultation_status.php" class="admin-inline" 
                              onsubmit="return confirm('Cancelar esta consulta?');">
                            <?php csrfField(); ?> <!-- INSERE TOKEN CSRF -->
                            <input type="hidden" name="consultation_id" value="<?= (int) $consultation['consultation_id'] ?>"> <!-- ENVIA O ID NUMÉRICO DA CONSULTA -->
                            <input type="hidden" name="status" value="Cancelled"> <!-- INDICA O NOVO ESTADO PRETENDIDO (CANCELLED) -->
                            <button class="admin-button admin-button-small admin-button-danger" type="submit">Cancelar</button> <!-- BOTÃO VERMELHO DE CANCELAMENTO -->
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$consultations): ?> <!-- SE NÃO HOUVER CONSULTAS MOSTRA MENSAGEM VAZIA A OCUPAR AS 6 COLUNAS -->
            <tr><td colspan="6" class="admin-empty">Não há consultas.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>