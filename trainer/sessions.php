<?php
// VISTA: treinos pessoais do treinador. Só MOSTRA dados.
// Quem altera o estado é action_training_status.php.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E HELPERS, CARREGA HELPERS CSRF, EXIGE PERFIL DE TREINADOR, ABRE LIGACAO PDO Á BD, GUARDA O ID DO TREINADOR AUTENTICADO PARA ISOLAR OS TREINOS
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');
$db = getDatabaseConnection();
$me = currentUserId();

// Estados permitidos (iguais ao CHECK da tabela Personal_Training_Session).
const TRAINING_STATUSES = ['Scheduled', 'Completed', 'Cancelled']; //LISTA BRANCA DOS ESTADOS VALIDOS

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro opcional por estado: /trainer/sessions.php?status=Completed
$filterStatus = $_GET['status'] ?? ''; //LE O PARAMETRO STATUS DO GET OU STRING VAZIA SE AUSENTE
if (!in_array($filterStatus, TRAINING_STATUSES, true)) { //VALIDA ESTRITAMENTE SE O VALOR PERTENCE A LISTA DE ESTADOS PERMITIDOS
    $filterStatus = null; //SE NAO FOR VALIDO, OU VAZIO, DESATIVA O FILTRO
}

// Treinos deste treinador, com o nome do membro e o equipamento usado em cada um.
// O GROUP_CONCAT junta os nomes do equipamento (tabela Session_Equipment) numa só linha.
$stmt = $db->prepare( //PREPARA CONSULTA PARAMETRIZADA DOS TREINSO PESSOAIS
//SELECIONA ID, DATA, HORAS E ESTADO DE TREINO
//SELECIONA O NOME DO MEMBRO ATRAVES DA TABELA USER
//SUBQUERY  CORRELACIONADA COM NOME DE EQUIPAMENTOS SEPARADOS POR VIRGULA A PARTIR DA TABELA DE LGACAO SESSAO-EQUIPAMENTO LIGADA AO CATALOGO DE EQUIPAMENTOS APENAS PARA O TREINO P ATUAL
//TABELA BASE DOS TREINOS PESSOAIS
//JUNTA USER PARA OBTER O NOME DO MEMBRO
//FILTRA APENAS  OS TREINOS ATRIBUIDOS A ESTE TREINADOR
//APLICA O FILTRO DE ESTADO APENA QUANDO $FILTERSTATUS NAO É NULL
//ORDENA DOS TREINOS MAIS RECENTES PARA OS MAIS ANTIGOS E DEPOIS POR HORA
    "SELECT p.personal_session_id, p.date, p.start_time, p.end_time, p.status,
            u.name AS member_name,
            (SELECT GROUP_CONCAT(q.name, ', ')
               FROM Session_Equipment se
               JOIN Equipment q ON q.equipment_id = se.equipment
              WHERE se.personal_training_session = p.personal_session_id) AS equipment
     FROM Personal_Training_Session p
     JOIN User u ON u.id = p.member
     WHERE p.trainer = ?
       AND (? IS NULL OR p.status = ?)
     ORDER BY p.date DESC, p.start_time"
);
$stmt->execute([$me, $filterStatus, $filterStatus]); //EXECUTA PASSANDO $ME E 2X $FILTERSTATUS
$trainings = $stmt->fetchAll(); //GUARDA TODOS OS TREINOS DEVOLVIDOS

//ASSOCIA CADA ESTADO Á RESPETIVA CLASSE VISUAL DE BADGE
$statusBadges = ['Scheduled' => 'badge-info', 'Completed' => 'badge-ok', 'Cancelled' => 'badge-muted'];
$today = date('Y-m-d'); //GUARDA  A DATA DE HOJE EM FORMATO ISO PARA COMPARAR COM A DATA DE TREINO

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Treinos pessoais'; //TITULO DA PAGINA PARA CABEÇALHO
require __DIR__ . '/../templates/staff_header.php'; //INCLUI CABEÇALHO COMUM DE STAFF
?>

<h1>Treinos pessoais</h1> <!-- TITULO DA PAGINA -->
<p class="admin-note">Marca como concluído um treino que já aconteceu, ou cancela um treino agendado.</p> <!-- NOTA COM AS REGRAS DE TRANSICAO DE ESTADO -->

<!-- Filtro: GET, porque só lê dados  -->
<form method="get" class="admin-filters"> <!-- FORMULARIO DE FILTRAGEM POR ESTADO -->
    <select name="status"> <!-- DROPDOWN COM O NOME DO PARAMETRO STATUS -->
        <option value="">Todos os estados</option> <!-- OPCAO NEUTRA PARA NAO FILTRA -->
        <?php foreach (TRAINING_STATUSES as $s): ?> <!-- PERCORRE OS 3 ESTADOS VÁLIDOS -->
            <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option> <!-- GERA CADA OPÇAO, MARCA SELECTED NO FILTRO ATIVO E ESCAPA COM E() -->
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Filtrar</button> <!-- BOTAO PARA APLICAR O FILTRO -->
    <?php if ($filterStatus !== null): ?> <!-- SE HOUVER UM FILTRO ATIVO MOSTRA O BOTAO PARA REPOR A LISTAGEM COMPLETA -->
        <a class="admin-button admin-button-secondary" href="/trainer/sessions.php">Limpar</a>
    <?php endif; ?>
</form>

<div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA -->
    <table class="admin-table"><!-- ABRE A TABELA DE TREINOS PESSOAIS -->
        <tr>
            <th>Membro</th><th>Data</th><th>Horário</th><th>Equipamento</th><th>Estado</th><th></th> <!-- CABEÇALHO COM 6 COLUNAS, A 6 É PARA BOTOES DE ACAO -->
        </tr>
        <?php foreach ($trainings as $training): ?> <!-- PERCORRE CADA TREINO ENVOLVIDO -->
            <tr>
                <td><?= e($training['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO CONTRA XSS -->
                <td><?= e($training['date']) ?></td> <!-- DATA DO TREINO ESCAPADA -->
                <td><?= e($training['start_time']) ?> - <?= e($training['end_time']) ?></td> <!-- INTERVALO HORARIO ESCAPADO -->
                <td><?= e($training['equipment']) ?></td> <!-- LISTA DE QUIPAMENTOS (OU VAZIO SE NULL) ESCAPADA COM E() -->
                <td>
                    <span class="admin-badge <?= $statusBadges[$training['status']] ?? 'badge-muted' ?>"> <!-- APLICA COLUNA BADGE CONFORME O ESTADO -->
                        <?= e($training['status']) ?> <!-- TEXTO DO ESTADO ESCAPADO -->
                    </span>
                </td>
                <td class="admin-actions"> <!-- COLUNA DE AÇOES-->
                    <?php if ($training['status'] === 'Scheduled'): ?> <!-- SO PERMITE ACOES SE O TREINO AINDA ESTIVER AGENDADO (SCHEDULED) -->
                        <!--  Só se pode concluir um treino que já começou (data de hoje ou anterior) -->
                        <?php if ($training['date'] <= $today): ?> <!-- SE A DATA DO TREINO FOR HOJE OU ANTERIOR ABRE O FORMULARIO POST PARA CONCLUIR O TREINO -->
                            <form method="post" action="/trainer/action_training_status.php" class="admin-inline">
                                <?php csrfField(); ?> <!-- TOKEN OCULTO CSRF -->
                                <input type="hidden" name="session_id" value="<?= (int) $training['personal_session_id'] ?>"> <!-- ENVIA O ID NUMERICO DO TREINO -->
                                <input type="hidden" name="status" value="Completed"> <!-- INDICA O NOVO ESTADO PRETENDIDO (COMPLETED)-->
                                <button class="admin-button admin-button-small" type="submit">Concluir</button> <!-- BOTAO DE SUBMISSAO PARA CONCLUIR -->
                            </form>
                        <?php endif; ?>
                        <!-- FORMULARIO POST PARA CANCELAR O TREINO COM CONFIRMAÇAO NO BROWSER ANTES DE ENVIAR -->
                        <form method="post" action="/trainer/action_training_status.php" class="admin-inline" 
                              onsubmit="return confirm('Cancelar este treino?');">
                            <?php csrfField(); ?>
                            <input type="hidden" name="session_id" value="<?= (int) $training['personal_session_id'] ?>">
                            <input type="hidden" name="status" value="Cancelled"> <!-- INDICA NOVO ESTADO PRETENDIDO (CANCELLED) -->
                            <button class="admin-button admin-button-small admin-button-danger" type="submit">Cancelar</button> <!-- BOTAO VERMELHO DE CANCELAMENTO -->
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$trainings): ?> <!-- SE NAO HOUVER TREINOS PARA CANCELAR MOSTRA MENSAGEM VAZIA A OCUPAR AS 6 COLUNAS -->
            <tr><td colspan="6" class="admin-empty">Não há treinos pessoais.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>