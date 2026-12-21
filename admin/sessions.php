<?php //ABRE PHP
// VISTA: só MOSTRA dados. Quem altera são action_save_session.php e action_delete_session.php.
//ATIVA A TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E CSRF, EXIGE ESTATO DE ADMINISTRADOR, LIGACAO A BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// LISTA FIXA DOS ESTADOS VALIDOS DA SESSAO
const SESSION_STATUSES = ['Scheduled', 'Completed', 'Cancelled'];

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// VAI BUSCAR TODAS AS AULAS ORDENADAS PELO NOME PARA PREENCHER OS SELECT DO FORMULARIO E FILTRO
$classes = $db->query('SELECT class_id, name FROM Fitness_Class ORDER BY name')->fetchAll();

// Filtro opcional por aula: /admin/sessions.php?class=2. Sem filtro (ou inválido) fica null.
//LE O FILTRO DA AULA VIA GET E VALIDA SE É INTEIRO, SE FOR INVALIDO FICA NULL
$filterClass = filter_input(INPUT_GET, 'class', FILTER_VALIDATE_INT);
if ($filterClass === false) {
    $filterClass = null;
}

// Filtro opcional por estado: /admin/sessions.php?status=Cancelled
// Só aceitamos um dos estados permitidos; qualquer outro valor (ou vazio) fica null = sem filtro.
// LE O ESTADO DA AULA VIA GET, E SO FICA COM O VALOR "LIDO" SE FOR UM DOS ESTADOS EM SESSION_STATUSES
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, SESSION_STATUSES, true)) {
    $filterStatus = null;
}

// Modo de edição: /admin/sessions.php?edit=4
$editSession = null; //POR DEFEITO NAO HA SESSAO EM EDICAO
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT); //LE E VALIDA O INTEIRO VALIDO
if ($editId !== false && $editId !== null) { //SO CONSULTA A BD SE VIER UM ID INTEIRO VALIDO
    $stmt = $db->prepare('SELECT * FROM Class_Session WHERE session_id = ?'); //PREPARA O SELECT PARAMETRIZADO
    $stmt->execute([$editId]); //EXECUTA COM ID
    $editSession = $stmt->fetch() ?: null; //GUARDA SESSAO OU NULL SE ESTA NAO EXISTIR
}
//OU SEJA, LE E VALIDA O EDIT DO GET, SE FOR INT VALIDO VAI A CLASS SESSION CARREGAR OS DADOS DA SESSAO E GUARDA EM EDIT SESSION

// Sessões com o nome da aula (JOIN) e as inscrições ativas (subquery).
// "(? IS NULL OR ...)": se o filtro for NULL mostra todas as sessões.
// Há dois filtros (aula e estado), cada um com dois "?", por isso o execute leva 4 valores.
//PREPARA O QUERY PRINCIPAL DAS SESSOES
//TA A IR A BD BUSCAR OS DADOS DA SESSAO
//NOME DA AULA VIA JOIN
//SUBQUERY QUE CONTA AS INSCRIÇOES ATIVAS DA SESSAO
//JUNTA CLASS SESSION COM FITNESS CLASS PARA OBTER O NOME DA AULA
//APLICA 2 FILTROS OPCIONAIS
//ORDENA DA DATA MAIS RECENTE PARA MAIS ANTIGA E DEPOIS POR HORA DE INIICIO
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
//PASSA OS 4 PARAMTROS (2 POR CADA FILTRO)
//GUARDA TODAS AS SESSOES DEVOLVIDAS
$stmt->execute([$filterClass, $filterClass, $filterStatus, $filterStatus]);
$sessions = $stmt->fetchAll();

// MAPEIA CADA ESTADO PARA UMA CLASSE CSS DE COR
$statusBadges = ['Scheduled' => 'badge-info', 'Completed' => 'badge-ok', 'Cancelled' => 'badge-muted'];

// DEFINE QUE AULA VEM PRE SELECIONADA NO FORMULARIO. PRIORIDADE PARA A SESSAO EM EDICAO SE NAO A DO FILTRO ATIVO
$selectedClass = $editSession['fitness_class'] ?? $filterClass;

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Sessões'; //TITULO DA PAGINA
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Sessões</h1> <!-- TITULO PRINCIPAL -->
<p class="admin-note">Cada sessão pertence a uma aula e tem data, horário, capacidade e estado.</p> <!-- NOTWA EXPLICATIVA -->

<?php if (!$classes): ?> <!-- CASO NAO EXISTA NENHUMA AULA NA BD DE DADOS MOSTRA UM AVISO COM LINK PARA CLASSES PHP E NAO DEIXA CRIAR SESSOES, CASO CONTRARIO RENDERIZA O RESTO DA PAGINA -->
    <p class="admin-warning">
        Ainda não há aulas. <a href="/admin/classes.php">Cria primeiro uma aula</a> para poderes criar sessões.
    </p>
<?php else: ?>

<section class="admin-card"> <!-- CARTAO DE FORMULARIO -->
    <h2><?= $editSession ? 'Editar sessão' : 'Nova sessão' ?></h2> <!-- TITULO CONFORME O MODO -->
<!-- CRIA O POST PARA O SAVE SESSION E TOKEN CSRF -->
    <form method="post" action="/admin/action_save_session.php">
        <?php csrfField(); ?>
        <?php if ($editSession): ?>
            <?php /* APENAS QUANDO SE ESTA A EDITAR, ENVIA O SESSION ID ESCONDIDO PARA FAZER UPDATE EM VEZ DE INSERT NO SAVE SESSION*/ ?>
            <input type="hidden" name="session_id" value="<?= (int) $editSession['session_id'] ?>">
        <?php endif; ?>

        <div class="admin-fields">
            <div class="admin-field">
                <label for="fitness_class">Aula</label> <!-- CAMPO DA AULA -->
                <select id="fitness_class" name="fitness_class" required> <!-- PERCORRE AS AULAS -->
                    <?php foreach ($classes as $class): ?> <!-- CRIA CADA OPCAO E MARCA SELECTED NA AULA ATIVA -->
                        <option value="<?= (int) $class['class_id'] ?>"
                            <?= (int) $selectedClass === (int) $class['class_id'] ? 'selected' : '' ?>>
                            <?= e($class['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-field">
                <label for="date">Data</label> <!-- CAMPO DATA -->
                <input type="date" id="date" name="date" required value="<?= e($editSession['date'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="start_time">Início</label> <!-- HORA DE INICIO-->
                <input type="time" id="start_time" name="start_time" required
                       value="<?= e($editSession['start_time'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="end_time">Fim</label> <!-- HORA DE FIM -->
                <input type="time" id="end_time" name="end_time" required
                       value="<?= e($editSession['end_time'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="capacity">Capacidade</label> <!-- CAPACIDADE MINIMA 1 (POR DEFEITO 10) -->
                <input type="number" id="capacity" name="capacity" min="1" required
                       value="<?= (int) ($editSession['capacity'] ?? 10) ?>">
            </div>
            <div class="admin-field">
                <label for="status">Estado</label>
                <select id="status" name="status"> <!-- DROPDOWN DOS ESTADOS -->
                    <?php foreach (SESSION_STATUSES as $s): ?> <!-- PERCORRE OS ESTADOS PERMITIDOS, MARCA SELECTED NO ESTADO DA SESSAO (OU SCHEDULED POR DEFEITO) -->
                        <option value="<?= e($s) ?>"
                            <?= ($editSession['status'] ?? 'Scheduled') === $s ? 'selected' : '' ?>>
                            <?= e($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button class="admin-button" type="submit"><?= $editSession ? 'Guardar' : 'Criar sessão' ?></button> <!-- BOTAO DE SUBMETER -->
        <?php if ($editSession): ?>
            <a class="admin-button admin-button-secondary" href="/admin/sessions.php">Cancelar</a> <!-- BOTAO CANCELAR QUE SAI DO MODO EDICAO SEM GUARDAR -->
        <?php endif; ?>
    </form>
</section>

<?php /* Filtros: GET, porque só lêem dados (não precisam de token). Aula e estado combinam-se */ ?>
<form method="get" class="admin-filters"> <!-- FORMULARIO GET -->
    <select name="class">  <!-- FILTRAR POR AULA, MANTENDO SELECTED EM FILTERCLASS -->
        <option value="">Todas as aulas</option>
        <?php foreach ($classes as $class): ?>
            <option value="<?= (int) $class['class_id'] ?>"
                <?= $filterClass === (int) $class['class_id'] ? 'selected' : '' ?>>
                <?= e($class['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="status"> <!-- FILTRAR POR ESTADO, MATENDO SELECTED EM FILTERSTATUS -->
        <option value="">Todos os estados</option>
        <?php foreach (SESSION_STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $filterStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Filtrar</button> <!-- BOTAO FILTRAR QUE APLICA OS FILTROS -->
    <?php if ($filterClass !== null || $filterStatus !== null): ?> <!-- SE ALGUM FILTRO TIVER ATIVO VAI MOSTRAR O BOTAO PARA LIMPAR OS FILTROS -->
        <a class="admin-button admin-button-secondary" href="/admin/sessions.php">Limpar</a>
    <?php endif; ?>
</form>


<!-- TABELAS -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Aula</th><th>Data</th><th>Horário</th><th>Inscritos</th><th>Estado</th><th></th> <!-- 6 COLUNAS -->
        </tr>
        <?php foreach ($sessions as $session): ?> <!-- CICLO POR SESSAO -->
            <tr>
                <td><?= e($session['class_name']) ?></td>
                <td><?= e($session['date']) ?></td>
                <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td>
                <?php /* inscritos ativos / capacidade, por exemplo 2 / 15 */ ?>
                <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td>
                <td>
                    <span class="admin-badge <?= $statusBadges[$session['status']] ?? 'badge-muted' ?>"> <!-- BADGE COLORIDA DO ESTADO -->
                        <?= e($session['status']) ?>
                    </span>
                </td>
                <td class="admin-actions"> <!-- COLUNA DE ACOES -->
                    <a class="admin-button admin-button-small"
                       href="/admin/sessions.php?edit=<?= (int) $session['session_id'] ?>">Editar</a> <!-- BOTAO DE EDITAR -->
                       <!-- APAGA VIA POST PARA DELETE SESSIONA, TOKEN CSRF, MANDA O ID ESCONDIDO POR POST PARA DELEET SESSION -->
                    <form method="post" action="/admin/action_delete_session.php" class="admin-inline" 
                          onsubmit="return confirm('Eliminar esta sessão apaga também as inscrições. Continuar?');">
                        <?php csrfField(); ?>
                        <input type="hidden" name="session_id" value="<?= (int) $session['session_id'] ?>">
                        <button class="admin-button admin-button-small admin-button-danger" type="submit">Eliminar</button> <!-- BOTAO ELIMINAR-->
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$sessions): ?> <!-- SE ESTIVER VAZIO,OCUOA AS 6 COLUNAS COM MENSAGEM -->
            <tr><td colspan="6" class="admin-empty">Ainda não há sessões.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>