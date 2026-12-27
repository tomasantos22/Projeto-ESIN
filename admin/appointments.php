<?php
// VISTA: todos os treinos pessoais e consultas de nutrição. Só MOSTRA dados (não altera nada).
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇÃO E HELPERS, EXIGE ADMIN, ABRE LIGAÇÃO PDO Á BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');
$db = getDatabaseConnection();

// Estados possíveis (iguais ao CHECK das tabelas Personal_Training_Session e Nutrition_Consultation).
const APPOINTMENT_STATUSES = ['Scheduled', 'Completed', 'Cancelled'];

// ---------------------------------------------------------------
// Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro por tipo: /admin/appointments.php?type=training ou ?type=consultation.
// Qualquer outro valor (ou vazio) mostra os dois.
$type = $_GET['type'] ?? ''; //LE TYPE DO GET OU STRNG VAZIA
if (!in_array($type, ['training', 'consultation'], true)) { //VALIDA ESTRITAMENTE SE O TIPO PERTENCE Á LISTA BRANCA
    $type = ''; //SE NAO FOR VÁLIDO, REPÕE O MODO COMBINADO
}

// Filtro por estado. Só aceitamos um dos valores permitidos; qualquer outro fica null = sem filtro.
$filterStatus = $_GET['status'] ?? ''; //LÊ STATUS DO GET OU STRING VAZIA
if (!in_array($filterStatus, APPOINTMENT_STATUSES, true)) {//VALIDA ESTRITAMENTE CONTRA APPOINTMENT_STATUSES
    $filterStatus = null; //SE NAO FOR VALIDO, DESATIVA O FILTRO
}

// Treinos pessoais. O membro e o treinador estão ambos na tabela User, por isso juntamo-la
// duas vezes com aliases diferentes: "m" (membro) e "t" (treinador).
$trainings = []; //INICIALIZA A LISTA DE TREINOS COMO VAZIA
if ($type === '' || $type === 'training') { //SÓ CONSULTA TREINOS SE O FILTRO INCLUIR TREINOS PESSOAIS
    $stmt = $db->prepare( //PREPARA CONSULTA PARAMETRIZADA DOS TREINOS PESSOAIS
    //SELECIONA DATA, HORÁRIO E ESTADO DO TREINO
    //SELECIONA NOMES DO MEMBRO E DO TREINADOR
    //TABELA BASE DOS TREINOS PESSOAIS
    //JUNTA USER COM M PARA O MEMBRO
    //JUNTA USER COM T PARA O TREINADOR
    //FILTRO OPCIONAL POR ESTADO
    //ORDENA DOS MAIS RECENTES PARA OS MAIS ANTIGOS, DEPOIS POR HORA
        'SELECT p.date, p.start_time, p.end_time, p.status,
                m.name AS member_name, t.name AS trainer_name
         FROM Personal_Training_Session p
         JOIN User m ON m.id = p.member
         JOIN User t ON t.id = p.trainer
         WHERE (? IS NULL OR p.status = ?)
         ORDER BY p.date DESC, p.start_time'
    );
    $stmt->execute([$filterStatus, $filterStatus]); //EXECUTA PASSANDO $FILTERSTATUS PARA AMBOS OS PLACEHOLDERS
    $trainings = $stmt->fetchAll();//GUARDA OS TREINOS DEVOLVIDOS
}

// Consultas de nutrição, com a mesma ideia (membro e nutricionista).
$consultations = []; //INICIA LISTA DE CONSULTAS COMO VAZIA
if ($type === '' || $type === 'consultation') { //SO CONSULTA CONSULTAS SE O FILTRO INCLUIR NUTRIÇÃO
    $stmt = $db->prepare( //PREPARA A CONSULTA PARAMETRIZADA DAS CONSULTAS DE NUTRIÇÃO
    //SELECIONA DATA, HORARIO E ESTADO DA CONSULTA
    //SELECIONA NOMES DO MEMBRO E DO NUTRICIONISTA
    //TABELA BASE DAS CONSULTAS
    //JUNTA USER COM M PARA MEMBRO
    //JUNTA USER COM U PARA NUTRICIONNISTA
    //FILTRO OPCIONAL POR ESTADO
    //ORDENA CRONOLOGICAMENTE INVERSO
        'SELECT n.date, n.start_time, n.end_time, n.status,
                m.name AS member_name, u.name AS nutritionist_name
         FROM Nutrition_Consultation n
         JOIN User m ON m.id = n.member
         JOIN User u ON u.id = n.nutritionist
         WHERE (? IS NULL OR n.status = ?)
         ORDER BY n.date DESC, n.start_time'
    );
    $stmt->execute([$filterStatus, $filterStatus]); //EXECUTA PASSANDO $FILTERSTATUS EM DUPLICADO
    $consultations = $stmt->fetchAll();//GUARDA TODAS AS CONSUTLAS DEVOLVIDAS
}

$statusBadges = ['Scheduled' => 'badge-info', 'Completed' => 'badge-ok', 'Cancelled' => 'badge-muted']; //ASSOCIA CADA ESTADO Á RESPETICA CLASSE CSS DE BADGE

// ---------------------------------------------------------------
// HTML
// ---------------------------------------------------------------
$pageTitle = 'Treinos e consultas'; //TITULO DA PAGINA
require __DIR__ . '/../templates/admin_header.php';//CABEÇALHO COMUM DA AREA DE ADMINISTRAÇÃO
?>

<h1>Treinos e consultas</h1> <!-- TITULO PRINCIPAL -->
<p class="admin-note">Todos os treinos pessoais e consultas de nutrição, de todos os membros.</p> <!-- NOTA INTRODUTORIA -->

<!-- Filtros: GET, porque só lêem dados (não precisam de token) -->
<form method="get" class="admin-filters"> <!-- FORMULÁRIO DE FILTROS COMBINÁVEIS (TYPE+STATUS) -->
    <select name="type"> <!-- SELETOR DO TIPO DE AGENDAMENTO -->
        <option value="">Treinos e consultas</option> <!-- OPÇÃO NEUTRA PARA MOSTRAR AMBOS -->
        <option value="training" <?= $type === 'training' ? 'selected' : '' ?>>Só treinos pessoais</option> <!-- OPÇÃO PARA TREINOS PESSOAIS, MARCADA SE ATIVA -->
        <option value="consultation" <?= $type === 'consultation' ? 'selected' : '' ?>>Só consultas</option><!-- OPÇÃO PARA CONSULTAS DE NUTRIÇÃO, MARACDA SE ATIVA -->
    </select>
    <select name="status"> <!-- SELETOR DO ESTADO -->
        <option value="">Todos os estados</option> <!-- OPÇÃO NEUTRA SEM FILTRO DE ESTADO -->
        <?php foreach (APPOINTMENT_STATUSES as $s): ?> <!-- PERCORRE OS ESTADOS VÁLIDOS -->
            <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option> <!-- GERA CADA OPÇÃO, MARCA SELECTED SE ATIVO E ESCAPA CPM E()-->
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Filtrar</button> <!-- BOTÃO PARA APLICAR OS FILTROS -->
    <?php if ($type !== '' || $filterStatus !== null): ?> <!-- SE ALGUM FILTRO TIVER ATIVO MOSTRA O BOTÃO PARA REPOR A VISTA COMPLETA-->
        <a class="admin-button admin-button-secondary" href="/admin/appointments.php">Limpar</a>
    <?php endif; ?>
</form>

<?php if ($type === '' || $type === 'training'): ?> <!-- RENDERIZA A SECÇÃO DE TREINOS APENAS QUANDO APLICÁVEL -->
<section class="admin-section"><!-- SECÇAO DOS TREINOS PESSOAIS -->
    <h2>Treinos pessoais</h2><!-- TITULO DA SECCAO-->
    <div class="admin-table-wrap"><!-- CONTENTOR RESPONSIVO DA TABELA -->
        <table class="admin-table"><!-- ABRE TABELA DE TREINOS PESSOAIS -->
            <tr><th>Membro</th><th>Treinador</th><th>Data</th><th>Horário</th><th>Estado</th></tr> <!-- CABEÇALHO COM 5 COLUNAS-->
            <?php foreach ($trainings as $training): ?><!-- CICLO POR CADA TREINO -->
                <tr>
                    <td><?= e($training['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO -->
                    <td><?= e($training['trainer_name']) ?></td><!-- NOME DO TREINADOR ESCAPADO -->
                    <td><?= e($training['date']) ?></td><!-- DATA ESCAPADA -->
                    <td><?= e($training['start_time']) ?> - <?= e($training['end_time']) ?></td> <!-- HORARIO ESCAPADO -->
                    <td>
                        <span class="admin-badge <?= $statusBadges[$training['status']] ?? 'badge-muted' ?>"> <!-- APLICA A CLASSE DE BADGE COM FALLBACK SEGURO -->
                            <?= e($training['status']) ?> <!-- ESTADO ESCAPADO -->
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$trainings): ?> <!-- SE NAO HOUVER TREINOS MOSTRA MENSAGEM VAZIA A OCUPAR 5 COLUNAS -->
                <tr><td colspan="5" class="admin-empty">Não há treinos.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($type === '' || $type === 'consultation'): ?> <!-- RENDERIZA A SECÇÃO DE CONSULTAS APENAS QUANDO APLICÁVEL -->
<section class="admin-section"> <!-- SECÇÃO DAS CONSULTAS DE NUTRIÇÃO -->
    <h2>Consultas de nutrição</h2><!-- TITULO DA SECCAO -->
    <div class="admin-table-wrap"><!-- CONTENTOR RESPONSIVO DA TABELA -->
        <table class="admin-table"><!-- ABRE A TABELA DE CONSULTAS -->
            <tr><th>Membro</th><th>Nutricionista</th><th>Data</th><th>Horário</th><th>Estado</th></tr> <!-- CABEÇALHO COM 5 COLUNAS -->
            <?php foreach ($consultations as $consultation): ?> <!-- CICLO POR CONSULTA -->
                <tr>
                    <td><?= e($consultation['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO -->
                    <td><?= e($consultation['nutritionist_name']) ?></td><!-- NOME DO NUTRICIONISTA ESCAPADO-->
                    <td><?= e($consultation['date']) ?></td><!-- DATA ESCAPADA-->
                    <td><?= e($consultation['start_time']) ?> - <?= e($consultation['end_time']) ?></td> <!-- HORARIO ESCAPADO-->
                    <td>
                        <span class="admin-badge <?= $statusBadges[$consultation['status']] ?? 'badge-muted' ?>"> <!-- APLICA A CLASSE D BADGE COM FALLBACK SEGURO-->
                            <?= e($consultation['status']) ?> <!--ESTADO ESCAPADO-->
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$consultations): ?> <!--SE NAO HOUVER CONSULTAS MOSTRA MENSAGEM NAS 5 COLUNAS-->
                <tr><td colspan="5" class="admin-empty">Não há consultas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>