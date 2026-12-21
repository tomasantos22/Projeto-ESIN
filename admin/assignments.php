<?php
// VISTA: só MOSTRA dados. Quem altera são action_save_assignment.php e action_delete_assignment.php.
//ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E HELPERS CSRF, EXIGE ROLE DE ADMINISTRADOR E ABRE LIGACAO A DATABASE
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Aulas para o <select>.
// BUSCAR TODAS AS AULAS ORDENADAS POR NOME PARA PREENCHER O SELECT DAS AULAS
$classes = $db->query('SELECT class_id, name FROM Fitness_Class ORDER BY name')->fetchAll();

// Treinadores para o <select>. O nome está na tabela User e a especialização na Trainer,
// por isso fazemos um JOIN (Trainer.id é o mesmo id do User). ORDENA ALFABETICAMNETE PELO NOME DO TREINADOR
$trainers = $db->query(
    'SELECT u.id, u.name, tr.specialization
     FROM Trainer tr
     JOIN User u ON u.id = tr.id
     ORDER BY u.name'
)->fetchAll(); //EXECUTA E GUARDA TODOS OS TREINADORES EM TRAINERS

// Lista das atribuições existentes. Cada linha precisa de 4 tabelas:
// a aula, o treinador (User + Trainer) e o administrador que fez a atribuição (outro User).
// Usamos dois aliases diferentes da tabela User: "u" (treinador) e "a" (administrador).
//INICIA A CONSULTA DAS ATRIBUIÇOES EXISTENTES, CLASS NAME É NOME DA AULA, TRAINER NAME É NOME DO TREINADOR, TR.SPECIALIZATION É A ESPECIALIZACAO DO TREINADOR, ADMIN NAME É O NOME DO ADMINISTRADOR QUE CRIOU A ATRIBUICAO
//PRIMEIRO JOIN: JUNTA A ULA
//SEGUNDO JOIN JUNTA O USER COMO U PARA OBTER O NOME DO TREINADOR
//TERCEURO JOIN: JUNRA TRAINER PARA OBTER A ESPECIALIZACOA
//QUARTO JOIN JUMTA A O USER COM A PARA OBTER O NOME DO ADMINISTRADOR
//ORDENA POR NOME DA AULA E DEPOIS NOME DO TRAINADOR
//GUARDA TODAS AS ATRIBUIÇOES EM ASSIGNEMNETS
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
$pageTitle = 'Treinadores'; //TITULO PAGINNA
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Treinadores das aulas</h1> <!-- TITULO PRINCPIPAL -->
<p class="admin-note">Atribui treinadores às aulas. Cada treinador só pode ser atribuído uma vez a cada aula.</p> <!-- NOTA EXPLICATIVA -->

<?php if (!$classes || !$trainers): ?> <!-- SE NAO HOUVER AULAS OU NAO HOUVER TREINADORES MOSTRA AVISO E NAO DEIXA CRIAR ATRIBUIÇOES -->
    <p class="admin-warning">Para atribuir treinadores é preciso haver pelo menos uma aula e um treinador.</p>
<?php else: ?> <!-- CASO CONTRARIO, RENDERIZA FORMULARIO E TABELA -->

<section class="admin-card"> <!-- CARTAO DO FORMULARIO -->
    <h2>Nova atribuição</h2> <!-- TITULO DO FORMULARIO -->

    <form method="post" action="/admin/action_save_assignment.php"> <!-- ENVIA O POST PARA SAVE ASSIGNMENT -->
        <?php csrfField(); ?> <!-- TOKEN CSRF -->

        <div class="admin-fields"> <!-- CONTENTORES -->
            <div class="admin-field">
                <label for="fitness_class">Aula</label> <!-- CAMPO AULA -->
                <select id="fitness_class" name="fitness_class" required> <!-- DROPDOWN OBRIGATORIO DE AULAS -->
                    <?php foreach ($classes as $class): ?> <!-- CICLO PELAS AULAS -->
                        <option value="<?= (int) $class['class_id'] ?>"><?= e($class['name']) ?></option> <!-- O VALOR ENVIADO NO POST QUANDO ESCOLHER A AULA FORÇADO A INT. GERA CADA OPCAO DO SELECT COM O CLASS ID NUMERICO NO VALUE E O NOME DA AULA ESCAPADO DO TEXTO VISIVEL -->
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-field">
                <label for="trainer">Treinador</label> <!-- CAMPO TREINADOR -->
                <select id="trainer" name="trainer" required> <!-- DOWTOWN OBRIGATORIO DE TREINADORES -->
                    <?php foreach ($trainers as $trainer): ?> <!-- CICLOS PELOS TREINADORES -->
                        <option value="<?= (int) $trainer['id'] ?>"> <!-- MOSTRA NOME E ESPECIALIZACAO JUNTOS -->
                            <?= e($trainer['name']) ?> (<?= e($trainer['specialization']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-field">
                <label for="start_date">Data de início</label> <!-- CAMPO DATA -->
                <?php /* Por defeito, a data de hoje */ ?> <!-- INPUT DE DATA OBRIGATORIO E PREPREENCHIDO COM A DATA ATUAL -->
                <input type="date" id="start_date" name="start_date" required value="<?= e(date('Y-m-d')) ?>">
            </div>
        </div>

        <button class="admin-button" type="submit">Atribuir</button> <!-- BOTAO DE SUBMISSAO -->
    </form>
</section>

<!-- TABELAS-->
<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Aula</th><th>Treinador</th><th>Especialização</th><th>Início</th><th>Atribuído por</th><th></th> <!-- CABEÇALHO COM 6 COLUNAS -->
        </tr>
        <?php foreach ($assignments as $assignment): ?> <!-- CICLO POR ATRIBUIÇAO -->
            <tr>
                <td><?= e($assignment['class_name']) ?></td>
                <td><?= e($assignment['trainer_name']) ?></td>
                <td><?= e($assignment['specialization']) ?></td>
                <td><?= e($assignment['start_date']) ?></td>
                <td><?= e($assignment['admin_name']) ?></td>
                <td class="admin-actions">
                   <!-- FORMULARI POST PARA REMOVER COM CONFIRMACAO NO BROWSER, TOKEN CSRF -->
                    <form method="post" action="/admin/action_delete_assignment.php" class="admin-inline" 
                          onsubmit="return confirm('Remover este treinador da aula?');">
                        <?php csrfField(); ?>
                        <input type="hidden" name="trainer" value="<?= (int) $assignment['trainer'] ?>"> <!-- ENVIA O POST DO ID DO TREINADOR -->
                        <input type="hidden" name="fitness_class" value="<?= (int) $assignment['fitness_class'] ?>"> <!-- ENVIA POST DO ID DA AULA -->
                        <button class="admin-button admin-button-small admin-button-danger" type="submit">Remover</button> <!-- BOTAO VERMELHO DE REMOCAO -->
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$assignments): ?> <!-- SE ESTIVER VAZIO MANDA MENSAGEM A OCUPAR AS 6 COLUNAS -->
            <tr><td colspan="6" class="admin-empty">Ainda não há atribuições.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>