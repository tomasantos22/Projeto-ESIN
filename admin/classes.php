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
            <?php csrfField(); ?> <!-- CRIA CAMPO OCULTO COM CSRF PARA PROTEGER A SUBMISSAO DO FORMULARIO -->

            <?php if ($editClass): ?> <!-- SO APARECE SE TIVER A EIDTAR -->
                <?php /* Só existe ao editar. O script de ação usa-o para decidir entre UPDATE e INSERT */ ?>
                <input type="hidden" name="class_id" value="<?= (int) $editClass['class_id'] ?>">
            <?php endif; ?> <!-- FICA ESCONDIDO DENTRO DO FORMULARIO, QUANDO SE CARREGA EM GUARDAR O CLASS ID VAI NO POST PARA SAVE CLASS PARA SE FAZER O UPDATE EM EVZ DE INSERT NOVA AULA -->

            <div class="form-group mb-3"> <!-- DESENHA A ETIQUETA NOME E A CAIXA DE TEXTO MAX 100 CARACTERES -->
                <label for="name">Nome</label>
                <input class="form-control" id="name" name="name" maxlength="100" required
                       value="<?= e($editClass['name'] ?? '') ?>">
            </div>
            <div class="form-group mb-3"> <!-- DESENHA A ETIQUETA DESCRIÇÃO E A CAIXA DE TEXTO -->
                <label for="description">Descrição</label>
                <textarea class="form-control" id="description" name="description" rows="3"><?= e($editClass['description'] ?? '') ?></textarea>
            </div>

            <button class="btn btn-primary" type="submit"><?= $editClass ? 'Guardar' : 'Criar aula' ?></button> <!-- BOTÃO PRINCIPAL  DE SUBMISSAO ONDE DIZ GUARDAR SE SE TIVER A EDITAR OU CRIAR AULA SE SE TIVER A CRIAR -->
            <?php if ($editClass): ?>
                <a class="btn btn-secondary" href="/admin/classes.php">Cancelar</a> <!-- QUANDO SE ESTA A EDITAR UMA AULA, BOTAO CANCELAR, NAO GUARDA ALTERAÇOES -->
            <?php endif; ?>
        </form>
    </div>
</div> <!-- FECHA O FORMULARIO -->

<table class="table table-striped"> <!-- INICIA A TABELA PARA LISTAR AS AULAS -->
    <thead>
        <tr><th>Nome</th><th>Descrição</th><th>Sessões</th><th>Treinadores</th><th></th></tr>
    </thead> <!-- CABEÇADO DAS COLUNAS, ULTIMA COLUNA SEM TITULO PARA OS BOTOES DE EDITAR ETC -->
    <tbody>
    <?php foreach ($classes as $class): ?>  <!-- CICLO QUE CRIA UMA LINHA PARA CADA AULA EXISTENTE -->
        <tr>
            <td><?= e($class['name']) ?></td> <!-- ESCREVE NA PRIMEIRA COLUNA O NOME DA AULA -->
            <td><?= e($class['description']) ?></td> <!-- ESCREVE NA SEGUNDA COLUNA A DESCRIÇAO DA AULA -->
            <td><?= (int) $class['sessions'] ?></td> <!-- ESCREVE NA TERCEIRA COLUNA O NUMERO DE SESSOES DE AULA CONVERTIDO PARA INTEIRO -->
            <?php /* Nomes dos treinadores; se for NULL (sem atribuições) mostra um aviso */ ?>
            <td>
                <?php if ($class['trainer_names'] !== null): ?>
                    <?= e($class['trainer_names']) ?>
                <?php else: ?>
                    <span class="text-muted">Sem treinador</span>
                <?php endif; ?>
            </td>
            <td class="text-end"> <!-- 5 COLUNA A DIREITA PARA OS BOTOES -->
                <!-- DESENHA O BOTAO AZUL EDITAR QUE ABRE O CLASSESPHP E CARREGA A AULA NO FORMULARIO DE CIMA -->
                <a class="btn btn-sm btn-primary" 
                   href="/admin/classes.php?edit=<?= (int) $class['class_id'] ?>">Editar</a>

                <?php /* Eliminar: formulário POST para o script de ação, com token CSRF */ ?>
                <form method="post" action="/admin/action_delete_class.php" class="d-inline"
                      onsubmit="return confirm('Eliminar esta aula apaga também as sessões, inscrições e avaliações. Continuar?');">
                    <?php csrfField(); ?>
                    <input type="hidden" name="class_id" value="<?= (int) $class['class_id'] ?>">  <!-- GUARDA ESCONDIDO O CLASS ID DA AULA A ELIMINAR -->
                    <button class="btn btn-sm btn-danger" type="submit">Eliminar</button>  <!-- DESENHA O BOTAO DE ELIMINAR -->
                </form>  <!-- FECHA O FORMULAROO DE ELIMINACAO -->
            </td>  <!-- FECHA AS COLUNAS DOS BOTOES -->
        </tr>  <!-- FECHA A LINHA DAS AULAS -->
    <?php endforeach; ?> <!-- TERMINA O CICLO FOREACH SOBRE AS AULAS -->
    <?php if (!$classes): ?>  <!-- SE NAO HOUVER AULAS MOSTRA UMA LINHA A OCUPAR AS 5 COLUNAS A DIZER QUE AINDA NAO HA AULAS -->
        <tr><td colspan="5" class="text-center text-muted">Ainda não há aulas.</td></tr>
    <?php endif; ?> 
    </tbody>
</table>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?> <!-- INSERE O RODAPE HTML COMUM E FECHA A ESTRUTURA DA JANELA -->