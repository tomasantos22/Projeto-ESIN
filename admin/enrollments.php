<?php
// VISTA: inscrições dos membros nas sessões das aulas. Só MOSTRA dados (não altera nada).
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇÃO E HELPERS, EXIGE PAPEL DE ADMINISTRADOR, ABRE LIGAÇÃO PDO Á BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');
$db = getDatabaseConnection();

// Estados possíveis de uma inscrição (iguais ao CHECK da tabela Class_Enrollment).
const ENROLLMENT_STATUSES = ['Active', 'Completed', 'Cancelled']; //LISTA BRANCA DE ESTADOS VÁLIIDOS PARA INSCRIÇÕES

// ---------------------------------------------------------------
// Consultar os dados aantes de escrever HTML
// ---------------------------------------------------------------

// Aulas para o filtro.
$classes = $db->query('SELECT class_id, name FROM Fitness_Class ORDER BY name')->fetchAll(); //CARREGA TODAS AS AULAS ORDENADAS POR NOME (SEM INPUT DO UTILIZADOR)

// Filtro por aula: /admin/enrollments.php?class=2. Sem filtro (ou inválido) fica null.
$filterClass = filter_input(INPUT_GET, 'class', FILTER_VALIDATE_INT); //VALIDA CLASS DO GET COMO INTEIRO
if ($filterClass === false) { //SE O ID DA AULA NAO FOR VÁLIDO ANULA O FILTRO EM VEZ DE FALHAR
    $filterClass = null;
}

// Filtro por estado da inscrição. Só aceitamos um dos valores permitidos.
$filterStatus = $_GET['status'] ?? ''; //LÊ STATUS DO GET OU STRING VAZIA
if (!in_array($filterStatus, ENROLLMENT_STATUSES, true)) { //VERIFICA ESTRITAMENTE SE PERTENCE A ENROLLMENT_STATUSES
    $filterStatus = null; //SE NÃO FOR VÁLIDO DESATIVA O FILTRO
}

// Filtro por sessão (para ver só as inscrições de uma sessão): /admin/enrollments.php?session=4
$filterSession = filter_input(INPUT_GET, 'session', FILTER_VALIDATE_INT); //VALIDA SESSION DO GET COMO INTEIRO
if ($filterSession === false) {//SE NÃO FOR UM INTEIRO VÁLIDO IGNORA O FILTRO
    $filterSession = null;
}

// Inscrições, juntando 4 tabelas: inscrição, sessão, aula e utilizador (nome do membro).
// Cada filtro usa "(? IS NULL OR ...)": se for NULL, a condição é sempre verdadeira.
// Há 3 filtros com 2 "?" cada, por isso o execute leva 6 valores.
$stmt = $db->prepare( //PREPARA A CONSULTA PARAMETRIZADA
//SELECIONA DADOS DO MEMBRO E NOME DA AULA
//SELECIONA DATA/HORA DA SESSÃO, DATA DE INSCRIÇÃO E ESTADO
//TABELA BASE DAS INSCRIÇÕES
//JUNTA A SESSÃO CORRESPONDENTE
//JUNTA A AULA CORRESPONDENTE
//JUNTA USER PARA OBTER NOME E EMAIL DO MEMBRO
//FILTRO OPCIONAL POR AULA
//FILTRO OPCIONAL POR ESTADO DE INSCRIÇÃO
//FILTRO OPCIONAL POR SESSÃO ESPECIFICA
//ORDENA DAS SESSÕES MAIS RECENTES PARA AS MAIS ANTIGAS, DEPOIS POR HORA E NOME
    'SELECT u.name AS member_name, u.email, c.name AS class_name,
            s.date, s.start_time, s.end_time, e.enrollment_date, e.status
     FROM Class_Enrollment e
     JOIN Class_Session s ON s.session_id = e.class_session
     JOIN Fitness_Class c ON c.class_id = s.fitness_class
     JOIN User u          ON u.id = e.member
     WHERE (? IS NULL OR c.class_id = ?)
       AND (? IS NULL OR e.status = ?)
       AND (? IS NULL OR s.session_id = ?)
     ORDER BY s.date DESC, s.start_time, u.name'
);
$stmt->execute([$filterClass, $filterClass, $filterStatus, $filterStatus, $filterSession, $filterSession]); //EXECUTA PASSANDO OS 3 FILTROS EM DUPLICADO PARA OS PLACEHOLDERS
$enrollments = $stmt->fetchAll();//GUARDA TODAS AS INSCRIÇÕES DEVOLVIDAS

// ASSOCIA CADA ESTADO Á RESPETICA CLASSE DE BADGE
$statusBadges = ['Active' => 'badge-ok', 'Completed' => 'badge-info', 'Cancelled' => 'badge-muted'];

// ---------------------------------------------------------------
// HTML
// ---------------------------------------------------------------
$pageTitle = 'Inscrições'; //TITULO DA PÁGINA
require __DIR__ . '/../templates/admin_header.php'; //INCLUI CABEÇALHO COMUM DA ÁREA DE ADMINISTRAÇÃO
?>

<h1>Inscrições</h1> <!-- TÍTULO PRINCIPAL -->
<p class="admin-note">Membros inscritos nas sessões das aulas.</p> <!-- NOTA INTRODUTÓRIA -->

<!-- Filtros: GET, porque só lêem dados. Aula e estado combinam-se -->
<form method="get" class="admin-filters"> <!-- FORMULÁRIO DE FILTROS COMBINÁVEIS -->
    <select name="class"> <!-- SELETOR DE AULA -->
        <option value="">Todas as aulas</option> <!-- OPÇÃO NEUTRA SEM FILTRO DE AULA -->
        <?php foreach ($classes as $class): ?> <!-- PERCORRE TODAS AS AULAS -->
            <option value="<?= (int) $class['class_id'] ?>"
                <?= $filterClass === (int) $class['class_id'] ? 'selected' : '' ?>> <!-- MANTEM SELECIONADA A AULA FILTRADA -->
                <?= e($class['name']) ?> <!-- NOME DA AULA ESCAPADO CONTRA XSS -->
            </option>
        <?php endforeach; ?>
    </select>
    <select name="status"> <!-- SETOR DE ESTADO DA INSCRIÇÃO -->
        <option value="">Todos os estados</option> <!-- OPÇÃO NEUTRA SEM FILTRO DE ESTADO-->
        <?php foreach (ENROLLMENT_STATUSES as $s): ?><!-- PERCORRE OS ESTADOS VÁLIDOS -->
            <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option> <!-- GERA CADA OPÇÃO, MARCA SELECTED SE ATIVO E ESCAPA COM E() -->
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Filtrar</button> <!-- BOTÃO PARA ALICAR FILTROS-->
    <?php if ($filterClass !== null || $filterStatus !== null || $filterSession !== null): ?> <!-- SE ALGUM DOS 3 FILTROS ESTIVER ATIVO (INLUINDO SESSION VINDO DE FORA) MOSTRA BOTÃO PARA LIMPAR TODOS OS FILTROS -->
        <a class="admin-button admin-button-secondary" href="/admin/enrollments.php">Limpar</a>
    <?php endif; ?>
</form>

<p class="admin-note"><?= count($enrollments) ?> inscrição(ões) encontrada(s).</p> <!-- MOSTRA CONTENTOR EXATO DE RESULTADOS DEVOLVIDOS -->

<div class="admin-table-wrap"> <!-- CONTENTOR RESPONDIVO DA TABELA -->
    <table class="admin-table"><!-- ABRE TABELA DE INSCRIÇÕES -->
        <tr>
            <th>Membro</th><th>Email</th><th>Aula</th><th>Data</th><th>Horário</th><th>Inscrito em</th><th>Estado</th> <!-- CABEÇALHO DE 7 COLUNAS -->
        </tr>
        <?php foreach ($enrollments as $enrollment): ?> <!-- PERCORRE CADA INSCRIÇÃO -->
            <tr>
                <td><?= e($enrollment['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO -->
                <td><?= e($enrollment['email']) ?></td> <!-- EMAIL ESCAPADO -->
                <td><?= e($enrollment['class_name']) ?></td><!-- NOME DA AULA ESCAPADO-->
                <td><?= e($enrollment['date']) ?></td><!-- DATA DA SESSÃO ESCAPADA-->
                <td><?= e($enrollment['start_time']) ?> - <?= e($enrollment['end_time']) ?></td> <!-- HORÁRIO ESCAPADO -->
                <td><?= e($enrollment['enrollment_date']) ?></td> <!-- DATA DE INSCRIÇÃO ESCAPADA -->
                <td>
                    <span class="admin-badge <?= $statusBadges[$enrollment['status']] ?? 'badge-muted' ?>"> <!-- APLICA A COR DO BADGE COM FALLBACK SEGURO -->
                        <?= e($enrollment['status']) ?><!-- TEXTO DO ESTADO ESCAPADO -->
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$enrollments): ?> <!-- SE NAO HOUVER INSCRIÇÕES MOSTRA MENSAGEM VAZIA A OCUPAR AS 7 COLUNAS-->
            <tr><td colspan="7" class="admin-empty">Não há inscrições.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>