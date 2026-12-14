<?php
// ABRE O BLOCO DE CODIGO PHP NO INICIO DO FICHEIRO
// VISTA: esta página só MOSTRA dados. Não altera nada na base de dados.
// Quem altera são os scripts de ação: action_save_class.php e action_delete_class.php
// (slides de PHP: "Separate Actions from Views").

declare(strict_types=1); //Ativa a verificação estrita de tipos neste ficheiro. torna o php rigoroso

//CARREGA OS FICHEIROS AUXILIARES DE AUTENTICAÇÃO/LIGAÇÃO Á BD E PROTEÇAO CSRF
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

// VERFICA SE O UTILIZADOR TEM SESSAO INICIADA E O PAPEL ADM, SE NAO TIVER BLOQUEIA
requireRole('admin');
$db = getDatabaseConnection(); //LIGACAO A BASE DE DADOS

// ---------------------------------------------------------------
// 1. Consultar todos os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Modo de edição: /admin/classes.php?edit=3 pré-preenche o formulário com a aula 3.
$editClass = null; //QUANDO SE ABRE A JANELA FICA NO MODO CRIAR E NAO EDITAR
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT); //CONFIRMA SE SE CARREGOU EM EDITAR UMA AULA, SE VIR QUE É INTEIRO VALIDO ENTAO ESTA A EDITAR
if ($editId !== false && $editId !== null) {
    $stmt = $db->prepare('SELECT * FROM Fitness_Class WHERE class_id = ?');  //PERMITE PREENCHER O FORMULARIO AO EDIATR
    $stmt->execute([$editId]);
    $editClass = $stmt->fetch() ?: null;   // fetch() devolve false se não existir
}

// Lista de aulas, com o número de sessões e os NOMES dos treinadores de cada uma.
// A segunda subquery liga Trainer_Assignment a User (JOIN) para obter o nome de cada
// treinador, e o GROUP_CONCAT junta todos os nomes numa só linha: "Bruno Costa, Carla Dias".
// Se a aula não tiver treinadores, o resultado é NULL.
//Executa a consulta SQL que busca todas as aulas (id, name, description) ordenadas por name, conta quantas sessões cada aula tem (sessions) e junta os nomes dos treinadores numa string (trainer_names), devolvendo tudo como array em $classes.
$classes = $db->query(
    "SELECT c.class_id, c.name, c.description,
            (SELECT COUNT(*) FROM Class_Session s WHERE s.fitness_class = c.class_id) AS sessions,
            (SELECT GROUP_CONCAT(u.name, ', ')
               FROM Trainer_Assignment t
               JOIN User u ON u.id = t.trainer
              WHERE t.fitness_class = c.class_id) AS trainer_names
     FROM Fitness_Class c
     ORDER BY c.name"
)->fetchAll();

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Aulas'; //DEFINE O TITULO DA PAGINA QUE VAI APARECER NO CABEÇALHO
require __DIR__ . '/../templates/admin_header.php'; //Insere no topo da janela o cabeçalho HTML comum
?> <!-- Fecha o bloco PHP para começar a escrever HTML -->

<h1 class="h3 mb-4">Aulas</h1> <!-- TITULO AULAS NO TOPO DA JANELA -->

<div class="card mb-4"> <!-- CRIA UM CARTAO PARA ENVOLVER O FORMULARIO -->
    <div class="card-body"> <!-- CRIA A PARTE DE DENTRO DO CARTAO -->
        <h2 class="h5"><?= $editClass ? 'Editar aula' : 'Nova aula' ?></h2> <!-- MOSTRA EDITAR SE EDITCLASS TIVER DADOS E CASO CONTRARIO MOSTRA NOVA AULA -->

        <?php /* O formulário submete para o script de AÇÃO, e não para esta página */ ?>
        <form method="post" action="/admin/action_save_class.php"> <!-- CRIA O POST QUE VAI ENVIAR OS DADOS PARA SAVE CLASS QUANDO SUBMETIDO -->
            <?php csrfField(); ?>

            <?php if ($editClass): ?>
                <?php /* Só existe ao editar. O script de ação usa-o para decidir entre UPDATE e INSERT */ ?>
                <input type="hidden" name="class_id" value="<?= (int) $editClass['class_id'] ?>">
            <?php endif; ?>

            <div class="form-group mb-3">
                <label for="name">Nome</label>
                <input class="form-control" id="name" name="name" maxlength="100" required
                       value="<?= e($editClass['name'] ?? '') ?>">
            </div>
            <div class="form-group mb-3">
                <label for="description">Descrição</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?= e($editClass['description'] ?? '') ?></textarea>
            </div>

            <button class="btn btn-primary" type="submit"><?= $editClass ? 'Guardar' : 'Criar aula' ?></button>
            <?php if ($editClass): ?>
                <a class="btn btn-secondary" href="/admin/classes.php">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<table class="table table-striped">
    <thead>
        <tr><th>Nome</th><th>Descrição</th><th>Sessões</th><th>Treinadores</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($classes as $class): ?>
        <tr>
            <td><?= e($class['name']) ?></td>
            <td><?= e($class['description']) ?></td>
            <td><?= (int) $class['sessions'] ?></td>
            <?php /* Nomes dos treinadores; se for NULL (sem atribuições) mostra um aviso */ ?>
            <td>
                <?php if ($class['trainer_names'] !== null): ?>
                    <?= e($class['trainer_names']) ?>
                <?php else: ?>
                    <span class="text-muted">Sem treinador</span>
                <?php endif; ?>
            </td>
            <td class="text-end">
                <a class="btn btn-sm btn-primary"
                   href="/admin/classes.php?edit=<?= (int) $class['class_id'] ?>">Editar</a>

                <?php /* Eliminar: formulário POST para o script de ação, com token CSRF */ ?>
                <form method="post" action="/admin/action_delete_class.php" class="d-inline"
                      onsubmit="return confirm('Eliminar esta aula apaga também as sessões, inscrições e avaliações. Continuar?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="class_id" value="<?= (int) $class['class_id'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$classes): ?>
        <tr><td colspan="5" class="text-center text-muted">Ainda não há aulas.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>