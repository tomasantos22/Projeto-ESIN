<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// Estados permitidos. Têm de ser iguais ao CHECK da tabela Class_Session.
// Usamos esta lista para validar o que vem do formulário e para preencher o <select>.
const SESSION_STATUSES = ['Scheduled', 'Completed', 'Cancelled'];

// Verifica se um texto é uma data válida no formato YYYY-MM-DD.
// createFromFormat aceita coisas como "2026-02-31" e "corrige-as" para março,
// por isso comparamos o resultado com o texto original.
function isValidDate(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

// O mesmo para horas no formato HH:MM (24 horas).
function isValidTime(string $value): bool
{
    $d = DateTime::createFromFormat('H:i', $value);
    return $d !== false && $d->format('H:i') === $value;
}

// =====================================================================
// 1. TRATAR O POST (criar / atualizar / eliminar)
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action    = $_POST['action'] ?? '';
    $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);

    try {
        // ---------- ELIMINAR ----------
        if ($action === 'delete' && $sessionId !== false) {
            // O ON DELETE CASCADE apaga também as inscrições desta sessão.
            $stmt = $db->prepare('DELETE FROM Class_Session WHERE session_id = ?');
            $stmt->execute([$sessionId]);
            addMessage('success', 'Sessão eliminada.');

        // ---------- CRIAR ou ATUALIZAR ----------
        } elseif (in_array($action, ['create', 'update'], true)) {

            // Lemos e limpamos todos os campos do formulário
            $classId  = filter_var($_POST['fitness_class'] ?? null, FILTER_VALIDATE_INT);
            $date     = trim((string) ($_POST['date'] ?? ''));
            $start    = trim((string) ($_POST['start_time'] ?? ''));
            $end      = trim((string) ($_POST['end_time'] ?? ''));
            $capacity = filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT);
            $status   = (string) ($_POST['status'] ?? '');

            // Juntamos todos os erros numa lista, para mostrar todos de uma vez
            // (em vez de o utilizador corrigir um, submeter, e descobrir outro).
            $errors = [];

            // A aula tem de ser um número E existir na base de dados
            if ($classId === false) {
                $errors[] = 'Escolha uma aula.';
            } else {
                $check = $db->prepare('SELECT 1 FROM Fitness_Class WHERE class_id = ?');
                $check->execute([$classId]);
                if ($check->fetchColumn() === false) {
                    $errors[] = 'A aula escolhida não existe.';
                }
            }

            if (!isValidDate($date)) {
                $errors[] = 'A data é inválida.';
            }
            if (!isValidTime($start) || !isValidTime($end)) {
                $errors[] = 'As horas são inválidas.';
            } elseif ($end <= $start) {
                // As horas no formato HH:MM comparam-se bem como texto ("09:00" < "10:00")
                $errors[] = 'A hora de fim tem de ser depois da hora de início.';
            }
            if ($capacity === false || $capacity < 1) {
                $errors[] = 'A capacidade tem de ser um número maior que 0.';
            }
            if (!in_array($status, SESSION_STATUSES, true)) {
                $errors[] = 'O estado é inválido.';
            }

            // Ao editar, não deixamos baixar a capacidade abaixo das inscrições ativas.
            // (Os triggers só impedem novas inscrições, não esta situação.)
            if ($action === 'update' && $sessionId !== false && $capacity !== false && $capacity >= 1) {
                $count = $db->prepare(
                    "SELECT COUNT(*) FROM Class_Enrollment WHERE class_session = ? AND status = 'Active'"
                );
                $count->execute([$sessionId]);
                $active = (int) $count->fetchColumn();
                if ($capacity < $active) {
                    $errors[] = "Esta sessão já tem $active inscrições ativas; a capacidade não pode ser menor.";
                }
            }

            if ($errors) {
                foreach ($errors as $error) {
                    addMessage('error', $error);
                }
            } elseif ($action === 'create') {
                $stmt = $db->prepare(
                    'INSERT INTO Class_Session (date, start_time, end_time, capacity, status, fitness_class)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$date, $start, $end, $capacity, $status, $classId]);
                addMessage('success', 'Sessão criada.');
            } elseif ($sessionId !== false) {
                $stmt = $db->prepare(
                    'UPDATE Class_Session
                     SET date = ?, start_time = ?, end_time = ?, capacity = ?, status = ?, fitness_class = ?
                     WHERE session_id = ?'
                );
                $stmt->execute([$date, $start, $end, $capacity, $status, $classId, $sessionId]);
                addMessage('success', 'Sessão atualizada.');
            }
        }
    } catch (PDOException $ex) {
        addMessage('error', 'Não foi possível guardar as alterações.');
    }

    redirect('/admin/sessions.php');
}

// =====================================================================
// 2. LER OS DADOS PARA MOSTRAR
// =====================================================================

// Aulas para o <select> do formulário e para o filtro
$classes = $db->query('SELECT class_id, name FROM Fitness_Class ORDER BY name')->fetchAll();

// Filtro opcional por aula: /admin/sessions.php?class=2
// filter_input devolve null se faltar e false se não for número; ambos significam "sem filtro".
$filterClass = filter_input(INPUT_GET, 'class', FILTER_VALIDATE_INT);
if ($filterClass === false) {
    $filterClass = null;
}

// Modo de edição: /admin/sessions.php?edit=4
$editSession = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== false && $editId !== null) {
    $stmt = $db->prepare('SELECT * FROM Class_Session WHERE session_id = ?');
    $stmt->execute([$editId]);
    $editSession = $stmt->fetch() ?: null;
}

// Lista de sessões, com o nome da aula (JOIN) e o número de inscrições ativas.
// "(? IS NULL OR s.fitness_class = ?)" faz o filtro opcional: se o valor for NULL
// a condição é sempre verdadeira e mostra todas as sessões.
$stmt = $db->prepare(
    "SELECT s.session_id, s.date, s.start_time, s.end_time, s.capacity, s.status,
            c.name AS class_name,
            (SELECT COUNT(*) FROM Class_Enrollment e
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Fitness_Class c ON c.class_id = s.fitness_class
     WHERE (? IS NULL OR s.fitness_class = ?)
     ORDER BY s.date DESC, s.start_time"
);
$stmt->execute([$filterClass, $filterClass]);
$sessions = $stmt->fetchAll();

// Cor do estado no Bootstrap
$statusColors = ['Scheduled' => 'primary', 'Completed' => 'success', 'Cancelled' => 'secondary'];

// =====================================================================
// 3. HTML DA PÁGINA
// =====================================================================
$pageTitle = 'Sessões';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1 class="h3 mb-4">Sessões</h1>

<?php if (!$classes): ?>
    <div class="alert alert-warning">
        Ainda não há aulas. <a href="/admin/classes.php">Crie primeiro uma aula</a> para poder criar sessões.
    </div>
<?php else: ?>

<!-- ============ FORMULÁRIO (criar e editar) ============ -->
<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5"><?= $editSession ? 'Editar sessão' : 'Nova sessão' ?></h2>
        <form method="post">
            <?php csrfField(); ?>
            <input type="hidden" name="action" value="<?= $editSession ? 'update' : 'create' ?>">
            <?php if ($editSession): ?>
                <input type="hidden" name="session_id" value="<?= (int) $editSession['session_id'] ?>">
            <?php endif; ?>

            <?php /* row/col: grelha do Bootstrap. col-md-X ocupa X de 12 colunas em ecrãs médios ou maiores */ ?>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label" for="fitness_class">Aula</label>
                    <select class="form-select" id="fitness_class" name="fitness_class" required>
                        <?php foreach ($classes as $class): ?>
                            <?php
                            // A opção selecionada é a da sessão em edição ou, ao criar, a do filtro ativo
                            $selectedClass = $editSession['fitness_class'] ?? $filterClass;
                            ?>
                            <option value="<?= (int) $class['class_id'] ?>"
                                <?= (int) $selectedClass === (int) $class['class_id'] ? 'selected' : '' ?>>
                                <?= e($class['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="date">Data</label>
                    <input class="form-control" type="date" id="date" name="date" required
                           value="<?= e($editSession['date'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="start_time">Início</label>
                    <input class="form-control" type="time" id="start_time" name="start_time" required
                           value="<?= e($editSession['start_time'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="end_time">Fim</label>
                    <input class="form-control" type="time" id="end_time" name="end_time" required
                           value="<?= e($editSession['end_time'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="capacity">Capacidade</label>
                    <input class="form-control" type="number" id="capacity" name="capacity" min="1" required
                           value="<?= (int) ($editSession['capacity'] ?? 10) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status">Estado</label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach (SESSION_STATUSES as $s): ?>
                            <option value="<?= e($s) ?>"
                                <?= ($editSession['status'] ?? 'Scheduled') === $s ? 'selected' : '' ?>>
                                <?= e($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button class="btn btn-primary" type="submit"><?= $editSession ? 'Guardar' : 'Criar sessão' ?></button>
            <?php if ($editSession): ?>
                <a class="btn btn-outline-secondary" href="/admin/sessions.php">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- ============ FILTRO POR AULA ============ -->
<?php /* method="get": o filtro vai no URL (?class=2), por isso não precisa de CSRF (não altera dados) */ ?>
<form method="get" class="row g-2 mb-3">
    <div class="col-auto">
        <select class="form-select" name="class">
            <option value="">Todas as aulas</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?= (int) $class['class_id'] ?>"
                    <?= $filterClass === (int) $class['class_id'] ? 'selected' : '' ?>>
                    <?= e($class['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary" type="submit">Filtrar</button>
    </div>
</form>

<!-- ============ TABELA DE SESSÕES ============ -->
<table class="table table-striped align-middle">
    <thead>
        <tr><th>Aula</th><th>Data</th><th>Horário</th><th>Inscritos</th><th>Estado</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($sessions as $session): ?>
        <tr>
            <td><?= e($session['class_name']) ?></td>
            <td><?= e($session['date']) ?></td>
            <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td>
            <?php /* inscritos ativos / capacidade, por exemplo 2 / 15 */ ?>
            <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td>
            <td>
                <span class="badge text-bg-<?= $statusColors[$session['status']] ?? 'secondary' ?>">
                    <?= e($session['status']) ?>
                </span>
            </td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-primary"
                   href="/admin/sessions.php?edit=<?= (int) $session['session_id'] ?>">Editar</a>
                <form method="post" class="d-inline"
                      onsubmit="return confirm('Eliminar esta sessão apaga também as inscrições. Continuar?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="session_id" value="<?= (int) $session['session_id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$sessions): ?>
        <tr><td colspan="6" class="text-center text-muted">Ainda não há sessões.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>
