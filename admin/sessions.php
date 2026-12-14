<?php
// VISTA: só MOSTRA dados. Quem altera são action_save_session.php e action_delete_session.php.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php'; //CARREGA FUNCOES DE AUTENTICAÇAO E SEGURANÇA CSRF
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin'); //SO PODE SER ADMINISTRADORES
$db = getDatabaseConnection(); //LIGAÇAO A BASE DE DADOS

// CRIA UMA CONSTANTE COM OS UNICOS 3 ESTADOS PERMITIDOS MARCADA, COMPLETA E CANCELADA.
const SESSION_STATUSES = ['Scheduled', 'Completed', 'Cancelled'];

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// VAI BUSCAR TODAS AS AULAS EXISTENTES POR ORDEM ALFABETICA. PREENCHE A LISTA SUSPENSA SELECT
$classes = $db->query('SELECT class_id, name FROM Fitness_Class ORDER BY name')->fetchAll();

// Filtro opcional: /admin/sessions.php?class=2. Sem filtro (ou inválido) fica null.
$filterClass = filter_input(INPUT_GET, 'class', FILTER_VALIDATE_INT);
if ($filterClass === false) {
    $filterClass = null;
}

// Filtro opcional por estado: /admin/sessions.php?status=Cancelled
// Só aceitamos um dos estados permitidos; qualquer outro valor (ou vazio) fica null = sem filtro.
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, SESSION_STATUSES, true)) {
    $filterStatus = null;
}

// Modo de edição: /admin/sessions.php?edit=4 VE SE VEM UM INT VALIDO E VAI A CLASS SESSION PARA CARREGAR OS DADOS DA SESSAO EM EDIT SESSION, SE NAO FICA NULL
$editSession = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== false && $editId !== null) {
    $stmt = $db->prepare('SELECT * FROM Class_Session WHERE session_id = ?');
    $stmt->execute([$editId]);
    $editSession = $stmt->fetch() ?: null;
}

//QUERY PRINCIPAL DAS SESSOES E VARIAVEIS AUXILIARES
// Sessões com o nome da aula (JOIN) e as inscrições ativas (subquery).
// "(? IS NULL OR ...)": se o filtro for NULL mostra todas as sessões.
// Há dois filtros (aula e estado), cada um com dois "?", por isso o execute leva 4 valores.
//PREPARA A CONSULTA QUE JUNTA CLASS SESSION COM FITNESS CLASS PARA OBTER O NOME DA AULA
// CONTA COM UMA SUBQUERY QUANTAS INSCRICOES ACTIVE EXISTEM EM CLASS ENROLMENT
//NULL IGNORA O FILTROO QUANDO O PARAMETRO É NULL
$stmt = $db->prepare(
    "SELECT s.session_id, s.date, s.start_time, s.end_time, s.capacity, s.status,
            c.name AS class_name,
            (SELECT COUNT(*) FROM Class_Enrollment e
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Fitness_Class c ON c.class_id = s.fitness_class
     WHERE (? IS NULL OR s.fitness_class = ?)
       AND (? IS NULL OR s.status = ?)
     ORDER BY s.date DESC, s.start_time"
);
$stmt->execute([$filterClass, $filterClass, $filterStatus, $filterStatus]);//EXECUTA A QUERY PASSANDO OS 4 VALORES PARA OS 4? DOS DOIS FILTROS
$sessions = $stmt->fetchAll(); //GUARDA TODAS AS SESSOES DEVOLVIDAS PELA CONSULTA

// Cor do estado no Bootstrap. ASSOCIA CADA ESTADO A UMA COR
$statusColors = ['Scheduled' => 'primary', 'Completed' => 'success', 'Cancelled' => 'secondary'];

// DEFINE A  Aula pré-selecionada no formulário: a da sessão em edição ou a do filtro.
$selectedClass = $editSession['fitness_class'] ?? $filterClass;

// ---------------------------------------------------------------
// 2. HTML
// DEFINE TITULO DA PAGINA E INCLUI O TOPO COMUM DO PAINEL DE ADMINISTRACAO
$pageTitle = 'Sessões';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1 class="h3 mb-4">Sessões</h1>  <!-- TITULO PRINCIPAL VISIVEL NA JANELA -->

<?php if (!$classes): ?>
    <div class="alert alert-warning"> <!-- SE NAO HOUVEREM CLASSES MOSTRA UM ALERTA AMARELO COM LINK PARA CLASSESPHP, SE EXISTIR DESENHA A PAGINA -->
        Ainda não há aulas. <a href="/admin/classes.php">Crie primeiro uma aula</a> para poder criar sessões.
    </div>
<?php else: ?>

<div class="card mb-4"> <!-- CRIA O FORMULARIO E MUDA O TITULO CONFORME ESTA A EDITAR OU CRIAR -->
    <div class="card-body">
        <h2 class="h5"><?= $editSession ? 'Editar sessão' : 'Nova sessão' ?></h2>

        <form method="post" action="/admin/action_save_session.php"> <!-- SUBMISSAO VAI PARA POST E PARA SAVE SESSION -->
            <?php csrfField(); ?> <!-- CAMPO OCULTO COM TOKEN CSFR -->
            <?php if ($editSession): ?> <!-- QUANDO SE ESTA A EDITAR ENVIA SESSION ID ESCONDIDO NO POST PARA QUE O SCRIPT UPDATE FAÇA UPDATE E NAO INSERT -->
                <?php /* Só existe ao editar: o script de ação usa-o para decidir entre UPDATE e INSERT */ ?>
                <input type="hidden" name="session_id" value="<?= (int) $editSession['session_id'] ?>">
            <?php endif; ?>

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="fitness_class">Aula</label> <!-- SELECT EM TODAS AS AULAS E MARCA SELECTED NA AULA CORRESPONDENTE A SELECTED CLASS -->
                    <select class="form-control" id="fitness_class" name="fitness_class" required>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= (int) $class['class_id'] ?>"
                                <?= (int) $selectedClass === (int) $class['class_id'] ? 'selected' : '' ?>>
                                <?= e($class['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="date">Data</label> <!-- PREENCHIDO COM EDIT SESSION DATE SE TIBER A EDITAR -->
                    <input class="form-control" type="date" id="date" name="date" required
                           value="<?= e($editSession['date'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label for="start_time">Início</label> <!-- HORA DE Início -->
                    <input class="form-control" type="time" id="start_time" name="start_time" required
                           value="<?= e($editSession['start_time'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label for="end_time">Fim</label> <!-- HORA DE FIM -->
                    <input class="form-control" type="time" id="end_time" name="end_time" required
                           value="<?= e($editSession['end_time'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label for="capacity">Capacidade</label> <!-- CAPACIDADE DAS AULAS COM VALOR PADRAO 10 AO CRIAR OU CAPACIDADE ATUAL AO EDITAR -->
                    <input class="form-control" type="number" id="capacity" name="capacity" min="1" required
                           value="<?= (int) ($editSession['capacity'] ?? 10) ?>">
                </div>
                <div class="col-md-3">
                    <label for="status">Estado</label> <!-- SELECTED COM OS ESTADOS DE SESSIONS STATUSES, ESCOLHENDO SCHEDULED AO CRIAR -->
                    <select class="form-control" id="status" name="status">
                        <?php foreach (SESSION_STATUSES as $s): ?>
                            <option value="<?= e($s) ?>"
                                <?= ($editSession['status'] ?? 'Scheduled') === $s ? 'selected' : '' ?>>
                                <?= e($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button class="btn btn-primary" type="submit"><?= $editSession ? 'Guardar' : 'Criar sessão' ?></button> <!-- BOTAO DE SUBMISSAO -->
            <?php if ($editSession): ?>
                <a class="btn btn-secondary" href="/admin/sessions.php">Cancelar</a> <!-- BOTAO CANCELAR APENAS DURANTE A EDICAO, REGRESSANDO A SESSIONS PHP SEM GUARDAR -->
            <?php endif; ?>
        </form>
    </div>
</div>

<?php /* Filtro: GET, porque só lê dados (não altera nada, por isso não precisa de token) */ ?>
<form method="get" class="row g-2 mb-3"> <!-- FORMULARIO DE FILTRAGEM POR AULA. USA GET PORQUE SO FILTRA VISUALIZAÇAO E TEM O BOTAO LIMPAR QUANDO ALGUM FILTRO ESTA ATIVO -->
    <div class="col-auto">
        <select class="form-control" name="class">
            <option value="">Todas as aulas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int) $class['class_id'] ?>"
                    <?= $filterClass === (int) $class['class_id'] ? 'selected' : '' ?>>
                    <?= e($class['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php /* Filtro por estado: o mesmo formulário GET envia aula e estado juntos */ ?>
    <div class="col-auto">
        <select class="form-control" name="status">
            <option value="">Todos os estados</option>
            <?php foreach (SESSION_STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>>
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" type="submit">Filtrar</button>
        <?php if ($filterClass !== null || $filterStatus !== null): ?>
            <a class="btn btn-secondary" href="/admin/sessions.php">Limpar</a>
        <?php endif; ?>
    </div>
</form>

<table class="table table-striped"> <!-- COLUNAS AULAS DATA HORARIO INSCRITOS ESTADO E COLUNA VAZIA PARA AÇOES-->
    <thead>
        <tr><th>Aula</th><th>Data</th><th>Horário</th><th>Inscritos</th><th>Estado</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($sessions as $session): ?>
        <tr>
            <td><?= e($session['class_name']) ?></td>
            <td><?= e($session['date']) ?></td>
            <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td>
            <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td>
            <td>
                <span class="badge bg-<?= $statusColors[$session['status']] ?? 'secondary' ?>">
                    <?= e($session['status']) ?>
                </span>
            </td>
            <td class="text-end">
                <a class="btn btn-sm btn-primary"
                   href="/admin/sessions.php?edit=<?= (int) $session['session_id'] ?>">Editar</a> <!-- BOTAO EDITRA -->
                <form method="post" action="/admin/action_delete_session.php" class="d-inline"
                      onsubmit="return confirm('Eliminar esta sessão apaga também as inscrições. Continuar?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="session_id" value="<?= (int) $session['session_id'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">Eliminar</button> <!-- BOTAO ELIMINAR -->
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$sessions): ?> <!-- SE A LISTA VIER VAZIA OU SEM RESULTADOS NO FILTRO VEM COMO RESPPSTA NAO HA SESSOES -->
        <tr><td colspan="6" class="text-center text-muted">Ainda não há sessões.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?> <!-- FECHA O ELSE INICIAL E CARREGA O RODAPE COMUM -->