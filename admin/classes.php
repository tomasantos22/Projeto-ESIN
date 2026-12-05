<?php
// Ativa a verificação estrita de tipos: o PHP deixa de converter tipos
// "às escondidas" (por exemplo, texto "5" em número 5) e dá erro se
// uma função receber o tipo errado. Ajuda a apanhar bugs cedo.
declare(strict_types=1);

// Inclui os ficheiros partilhados. __DIR__ é a pasta deste ficheiro (admin/),
// por isso '/../includes/' sobe uma pasta e entra em includes/.
// require_once = inclui o ficheiro uma única vez; dá erro se não existir.
require_once __DIR__ . '/../includes/auth.php';   // login, papéis, e já traz db/session/utils
require_once __DIR__ . '/../includes/csrf.php';   // proteção dos formulários POST

// Só administradores passam daqui. Se não estiver logado, vai para o login.
// Se estiver logado mas não for admin, recebe erro 403 e o script pára.
requireRole('admin');

// Abre a ligação à base de dados (criada uma única vez e reutilizada).
$db = getDatabaseConnection();

// =====================================================================
// 1. TRATAR O POST (criar / atualizar / eliminar)
// A lógica vem ANTES do HTML porque o redirect() só funciona se ainda
// não tiver sido enviado nenhum HTML ao browser.
// =====================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Confirma que o formulário veio mesmo do nosso site (proteção CSRF).
    // Tem de ser a primeira coisa a fazer com um POST.
    verifyCsrf();

    // Qual das 3 ações foi pedida: 'create', 'update' ou 'delete'.
    // O operador ?? dá um valor por defeito ('') se o campo não existir.
    $action      = $_POST['action'] ?? '';

    // Valida que o class_id é um número inteiro. Devolve false se não for.
    // Nunca confiamos em dados que vêm do browser: podem ser alterados.
    $classId     = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);

    // trim() remove espaços no início e no fim ("  Yoga  " passa a "Yoga").
    // O (string) garante que é texto, mesmo que o campo não venha preenchido.
    $name        = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));

    // try/catch: se a base de dados der erro (por exemplo, uma regra
    // do esquema violada), apanhamos o erro em vez de mostrar o erro técnico.
    try {

        // ---------- ELIMINAR ----------
        if ($action === 'delete' && $classId !== false) {
            // Os ? são "placeholders" (prepared statement): os valores vão
            // separados do SQL, o que impede SQL injection.
            // O ON DELETE CASCADE do esquema apaga também as sessões,
            // inscrições e avaliações desta aula.
            $stmt = $db->prepare('DELETE FROM Fitness_Class WHERE class_id = ?');
            $stmt->execute([$classId]);
            addMessage('success', 'Aula eliminada.');   // mensagem que aparece na próxima página

        // ---------- CRIAR ou ATUALIZAR ----------
        // in_array(..., true): verifica se $action é um destes valores
        // (o true compara também o tipo, de forma estrita).
        } elseif (in_array($action, ['create', 'update'], true)) {

            // Validação no servidor: o nome é obrigatório (NOT NULL no esquema)
            // e limitamos o tamanho. mb_strlen conta bem letras com acentos.
            if ($name === '' || mb_strlen($name) > 100) {
                addMessage('error', 'O nome é obrigatório (máximo 100 caracteres).');

            } elseif ($action === 'create') {
                // Cria a aula. A coluna "administrator" é NOT NULL no esquema,
                // por isso guardamos o admin atual (quem criou a aula).
                // Se a descrição estiver vazia, guardamos NULL em vez de texto vazio.
                $stmt = $db->prepare(
                    'INSERT INTO Fitness_Class (name, description, administrator) VALUES (?, ?, ?)'
                );
                $stmt->execute([$name, $description !== '' ? $description : null, currentUserId()]);
                addMessage('success', 'Aula criada.');

            } elseif ($classId !== false) {
                // Atualiza a aula que tem este class_id.
                // Não alteramos o "administrator": mantém-se quem a criou.
                $stmt = $db->prepare(
                    'UPDATE Fitness_Class SET name = ?, description = ? WHERE class_id = ?'
                );
                $stmt->execute([$name, $description !== '' ? $description : null, $classId]);
                addMessage('success', 'Aula atualizada.');
            }
        }

    } catch (PDOException $ex) {
        // Erro da base de dados: mostramos uma mensagem simples ao utilizador.
        addMessage('error', 'Não foi possível guardar as alterações.');
    }

    // Post/Redirect/Get: depois de processar o POST, voltamos a esta página
    // com um pedido GET. Assim, F5 não volta a submeter o formulário
    // (não cria a mesma aula duas vezes). O redirect() faz exit no fim.
    redirect('/admin/classes.php');
}

// =====================================================================
// 2. LER OS DADOS PARA MOSTRAR (pedido GET normal)
// =====================================================================

// Modo de edição: se o URL for /admin/classes.php?edit=3, vamos buscar a
// aula 3 para pré-preencher o formulário. Fica null se não estivermos a editar.
$editClass = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);   // lê e valida ?edit=
if ($editId !== false && $editId !== null) {
    $stmt = $db->prepare('SELECT * FROM Fitness_Class WHERE class_id = ?');
    $stmt->execute([$editId]);
    // fetch() devolve a linha, ou false se não existir.
    // "?: null" transforma esse false em null.
    $editClass = $stmt->fetch() ?: null;
}

// Lista de todas as aulas, ordenadas por nome.
// As subqueries entre parênteses contam, para cada aula, quantas sessões
// e quantos treinadores tem, tudo numa única ida à base de dados.
$classes = $db->query(
    'SELECT c.class_id, c.name, c.description,
            (SELECT COUNT(*) FROM Class_Session s WHERE s.fitness_class = c.class_id) AS sessions,
            (SELECT COUNT(*) FROM Trainer_Assignment t WHERE t.fitness_class = c.class_id) AS trainers
     FROM Fitness_Class c
     ORDER BY c.name'
)->fetchAll();   // fetchAll() devolve todas as linhas num array

// =====================================================================
// 3. HTML DA PÁGINA
// =====================================================================

// O header usa esta variável para escrever o título no separador do browser.
$pageTitle = 'Aulas';
// Inclui o topo da página (navbar, mensagens flash, abre o <div class="container">).
require __DIR__ . '/../templates/admin_header.php';
?>

<h1 class="h3 mb-4">Aulas</h1>

<!-- ============ FORMULÁRIO (serve para criar e para editar) ============ -->
<div class="card mb-4">
    <div class="card-body">
        <!-- Se $editClass existe, estamos a editar; senão, a criar -->
        <h2 class="h5"><?= $editClass ? 'Editar aula' : 'Nova aula' ?></h2>

        <form method="post">
            <?php csrfField(); ?> <?php /* token escondido anti-CSRF; obrigatório em todos os POST */ ?>

            <?php /* Campo escondido que diz ao PHP qual a ação a executar */ ?>
            <input type="hidden" name="action" value="<?= $editClass ? 'update' : 'create' ?>">

            <?php if ($editClass): ?>
                <?php /* Só ao editar: envia o id da aula para o UPDATE saber qual alterar */ ?>
                <input type="hidden" name="class_id" value="<?= (int) $editClass['class_id'] ?>">
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label" for="name">Nome</label>
                <?php /* e() protege contra XSS; "?? ''" evita erro quando é uma aula nova */ ?>
                <input class="form-control" id="name" name="name" maxlength="100" required
                       value="<?= e($editClass['name'] ?? '') ?>">
            </div>

            <div class="mb-3">
                <label class="form-label" for="description">Descrição</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?= e($editClass['description'] ?? '') ?></textarea>
            </div>

            <button class="btn btn-primary" type="submit"><?= $editClass ? 'Guardar' : 'Criar aula' ?></button>

            <?php if ($editClass): ?>
                <?php /* Só ao editar: link para sair do modo de edição sem guardar */ ?>
                <a class="btn btn-outline-secondary" href="/admin/classes.php">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- ============ TABELA COM A LISTA DE AULAS ============ -->
<table class="table table-striped align-middle">
    <thead>
        <tr><th>Nome</th><th>Descrição</th><th>Sessões</th><th>Treinadores</th><th></th></tr>
    </thead>
    <tbody>
    <?php /* Uma linha da tabela por cada aula */ ?>
    <?php foreach ($classes as $class): ?>
        <tr>
            <td><?= e($class['name']) ?></td>
            <td><?= e($class['description']) ?></td>
            <?php /* (int) converte para número: seguro de imprimir sem e() */ ?>
            <td><?= (int) $class['sessions'] ?></td>
            <td><?= (int) $class['trainers'] ?></td>
            <td class="text-end">
                <?php /* Editar é só um link GET: abre esta página com ?edit=ID */ ?>
                <a class="btn btn-sm btn-outline-primary"
                   href="/admin/classes.php?edit=<?= (int) $class['class_id'] ?>">Editar</a>

                <?php /* Eliminar é um formulário POST (e não um link) para que um site
                         externo não consiga apagar aulas. O confirm() pede confirmação
                         no browser; se o utilizador cancelar, o formulário não é enviado. */ ?>
                <form method="post" class="d-inline"
                      onsubmit="return confirm('Eliminar esta aula apaga também as sessões, inscrições e avaliações. Continuar?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="class_id" value="<?= (int) $class['class_id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" type="submit">Eliminar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>

    <?php /* Se o array estiver vazio, mostra uma linha a avisar */ ?>
    <?php if (!$classes): ?>
        <tr><td colspan="5" class="text-center text-muted">Ainda não há aulas.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php /* Fecha o container aberto no header e carrega os scripts do Bootstrap */ ?>
<?php require __DIR__ . '/../templates/admin_footer.php'; ?>