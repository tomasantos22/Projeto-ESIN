<?php
// VISTA: só MOSTRA dados. Quem altera são action_save_assignment.php e action_delete_assignment.php.
//ABRE PHP, CARREGA AUTH E CSRF, EXIGE PERFIL DE ADMINISTRADOR E ABRE LIGAÇAOO A BASE DE DADOS
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Aulas para o <select>.
//VAI BUSCAR TODAS AS AULAS AO CLASS ID E NAME POR ORDEM ALFABETICA PARA O SELECT DE ESCOLHA DE AULA
$classes = $db->query('SELECT class_id, name FROM Fitness_Class ORDER BY name')->fetchAll();

// Treinadores para o <select>. O nome está na tabela User e a especialização na Trainer,
// por isso fazemos um JOIN (Trainer.id é o mesmo id do User).
//JUNTA O TRAINER COM USER PQ O NOME ESTA EM USER E A ESPECIALIZACAO EM TRAINER (MESMO ID)
$trainers = $db->query(
    'SELECT u.id, u.name, tr.specialization
     FROM Trainer tr
     JOIN User u ON u.id = tr.id
     ORDER BY u.name'
)->fetchAll();

// Lista das atribuições existentes. Cada linha precisa de 4 tabelas:
// a aula, o treinador (User + Trainer) e o administrador que fez a atribuição (outro User).
// Usamos dois aliases diferentes da tabela User: "u" (treinador) e "a" (administrador).
//VAI BUSCAR TODAS AS ATRIBUIÇOES A TRAINER_ASSIGNEMNTE JUNTANDO:
//FITNESS CLASS C PARA NOME DA AULA
// USER U PATA NOME DO TREINADOR
// TRAINER TR PARA ESPECIALIZAÇAO
//USER A PARA NOME DO ADMINISTRADOR QUE ATRIBUIU
$assignments = $db->query(
    'SELECT t.trainer, t.fitness_class, t.start_date,
            c.name AS class_name,
            u.name AS trainer_name,
            tr.specialization,
            a.name AS admin_name
     FROM Trainer_Assignment t
     JOIN Fitness_Class c ON c.class_id = t.fitness_class
     JOIN User u          ON u.id = t.trainer
     JOIN Trainer tr      ON tr.id = t.trainer
     JOIN User a          ON a.id = t.administrator
     ORDER BY c.name, u.name'
)->fetchAll();

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Treinadores'; //DEFINE O TITULO DA PAGINA
require __DIR__ . '/../templates/admin_header.php';
?>

<h1 class="h3 mb-4">Atribuição de treinadores às aulas</h1> <!-- TITULO PRINCIPAL -->

<?php if (!$classes || !$trainers): ?> <!-- SE NAO HOUVER PELO MENOS UMA AULA E UM TREINADOR MOSTRA UM AVISO AMARELO E NAO MOSTRA FORMULARIO -->
    <div class="alert alert-warning">
        Para atribuir treinadores é preciso haver pelo menos uma aula e um treinador.
    </div>
<?php else: ?>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5">Nova atribuição</h2>

        <form method="post" action="/admin/action_save_assignment.php"> <!-- ENVIA A NOVA ATRIBUIÇAO POR POST -->
            <?php csrfField(); ?> <!-- ADICIONA TOKEN CSRF -->

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="fitness_class">Aula</label> <!-- SELECT PATA TODAS AS AULAS, VALUE=ID DA AULA -->
                    <select class="form-control" id="fitness_class" name="fitness_class" required>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= (int) $class['class_id'] ?>"><?= e($class['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="trainer">Treinador</label> <!-- SELECT COM TODOS OS TREINADORES COM NOME E ESPECIALIZACAO -->
                    <select class="form-control" id="trainer" name="trainer" required>
                        <?php foreach ($trainers as $trainer): ?>
                            <option value="<?= (int) $trainer['id'] ?>">
                                <?= e($trainer['name']) ?> (<?= e($trainer['specialization']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="start_date">Data de início</label> <!-- DEFINIR A DATA DE INCIO -->
                    <?php /* Por defeito, a data de hoje */ ?>
                    <input class="form-control" type="date" id="start_date" name="start_date" required
                           value="<?= e(date('Y-m-d')) ?>">
                </div>
            </div>

            <button class="btn btn-primary" type="submit">Atribuir</button> <!-- BOTAO DE SUBMETER -->
        </form>
    </div>
</div>

<table class="table table-striped">  <!-- TABELA -->
    <thead>
        <tr><th>Aula</th><th>Treinador</th><th>Especialização</th><th>Início</th><th>Atribuído por</th><th></th></tr> <!-- COLUNAS  DA TAVELA -->
    </thead>
    <tbody>
        <!-- 5 CAMPOS, NA 6 COLUNA FORMULARIO POST PARA DELETE ASSIGNMENTE, TOKEN CSRF E BOTAO REMOBER -->
    <?php foreach ($assignments as $assignment): ?>
        <tr>
            <td><?= e($assignment['class_name']) ?></td>
            <td><?= e($assignment['trainer_name']) ?></td>
            <td><?= e($assignment['specialization']) ?></td>
            <td><?= e($assignment['start_date']) ?></td>
            <td><?= e($assignment['admin_name']) ?></td>
            <td class="text-end">
                <?php /* A chave da atribuição é composta (treinador + aula), por isso enviamos os dois ids */ ?>
                <form method="post" action="/admin/action_delete_assignment.php" class="d-inline"
                      onsubmit="return confirm('Remover este treinador da aula?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="trainer" value="<?= (int) $assignment['trainer'] ?>">
                    <input type="hidden" name="fitness_class" value="<?= (int) $assignment['fitness_class'] ?>">
                    <button class="btn btn-sm btn-danger" type="submit">Remover</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$assignments): ?>
        <tr><td colspan="6" class="text-center text-muted">Ainda não há atribuições.</td></tr> <!-- SE NAO HOUVER ATRIBUIÇOES APARECE MENSAGEM -->
    <?php endif; ?>
    </tbody>
</table>

<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>