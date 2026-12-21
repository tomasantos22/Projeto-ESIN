<?php //ABRE BLOCO PHP
// VISTA: só MOSTRA dados. Quem altera são action_save_class.php e action_delete_class.php.
declare(strict_types=1); //PHP TEM QUE RESPEITAR OS TIPOS DE DADOS EXATOS

require_once __DIR__ . '/../includes/auth.php'; //Importa o ficheiro de autenticação (uma só vez). __DIR__ é a pasta atual (admin), por isso sobe um nível (..) e entra em includes.
require_once __DIR__ . '/../includes/csrf.php'; //Importa as funções de proteção contra ataques CSRF

requireRole('admin'); //SO PODE SER ADMINISTRADOR
$db = getDatabaseConnection(); //Abre a ligação à base de dados e guarda-a na variável $db.

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Modo de edição: /admin/classes.php?edit=3 pré-preenche o formuláriO.
$editClass = null; //COMECA POR ASSUMIR QUE NAO ESTAMOS A EDITAR NENHUMA AULA, MODO CIRAÇÃO
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT); //VAI BUSCAR O EDIT AO URL E VALIDA SE É NUMERO INTEIRO
if ($editId !== false && $editId !== null) { //Só entra aqui se vier um ID inteiro válido no URL.
    $stmt = $db->prepare('SELECT * FROM Fitness_Class WHERE class_id = ?'); //Prepara a query para ir buscar todos os dados dessa aula específica
    $stmt->execute([$editId]); //Executa a query substituindo o ? pelo valor de $editId.
    $editClass = $stmt->fetch() ?: null;   // GUARDA A LINHA ENCONTRADA EM EDITCLASS, SE NAO HOUVER NENHUMA AULA COM ESSE ID O FETCH DEVOLVE FALSE E O ?:NULL TRANSFORMA EM NULL
}

// Lista de aulas, com o número de sessões e os NOMES dos treinadores de cada uma.
// A segunda subquery liga Trainer_Assignment a User (JOIN) para obter o nome de cada
// treinador, e o GROUP_CONCAT junta todos os nomes numa só linha. Sem treinadores dá NULL.
$classes = $db->query( //VAI BUSCAR TODAS AS AILAS
//ID NOME E DESCRIÇAO DA TABELA FITNESS CLASS
//SELECT COUNT: 1.ª subquery: conta quantas sessões existem na tabela Class_Session ligadas a esta aula c e dá-lhe o nome sessions.
// SELECT GROUP CONCAT: 2.ª subquery: junta os nomes dos treinadores numa única string 
// PROCURA NA TABELA DE ATRBIBUIÇOES (APELIDO T)
// LIGA COM TABELA USER (APELIDO U) PARA IR BUSCAR O NOME DO TREINADOR
//SO APANHA OS TREINADORES LIGADOS AQUELA AULA EM CONRETO E CHAMA TRAINER_NAMES AO RESULTADO, SE NAO HOUVER FICA NULL
//DEFINE TABELA PRINCIPAL DA CONSULTA
//ORDENA AS AULAS POR ORDEM ALFABETICA
//TODAS AS LINHAS NUM ARRAY E GAURDA EM CLASSES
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
$pageTitle = 'Aulas'; //TITULO D PAGINA
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Aulas</h1> <!-- TITULO PRINCIPAL VISIVEL NA PAGINA -->
<p class="admin-note">Cria, edita e elimina as aulas do ginásio.</p> <!-- TEXTO EXPLICATIVO POR BAIXO DO TITULO -->

<section class="admin-card"> <!-- ABRE CARTAO DO FORMULARIO -->
    <h2><?= $editClass ? 'Editar aula' : 'Nova aula' ?></h2> <!-- SE EDITCLASS TIVER DADOS MOSTRA EDITAR AULA, CASO SEJA NULL MOSTRA NOVA AULA -->

    <?php /* O formulário submete para o script de AÇÃO, e não para esta página */ ?>
    <form method="post" action="/admin/action_save_class.php"> <!-- CRIA SE O POST PARA ENVIAR OS DADOS PARA SAVE CLASS -->
        <?php csrfField(); ?> <!-- CAMPO ESCONDIDO COM TOKEN DE SEGURANÇA -->
        <?php if ($editClass): ?> <!-- SE ESTIVERMOS A EDITAR: -->
            <?php /* Só existe ao editar: o script de ação usa-o para decidir entre UPDATE e INSERT */ ?>
            <input type="hidden" name="class_id" value="<?= (int) $editClass['class_id'] ?>"> <!-- CAMPO ESCONDIDO COM O ID DA AULA, É O QUE VAI DIZER AO SAVE CLASS QUE DEVE FAZER UPDATE EM VEZ DE INSERT -->
        <?php endif; ?>

        <div class="admin-fields"> <!-- CONTENTORES DE LAYOUT PARA ALINHAR OS CAMPOS -->
            <div class="admin-field">
                <label for="name">Nome</label> <!-- ETIQUETA DO CAMPO NOME E CAIXA DE TEXTO OBRIGATORIA COM MAX 100, SE SE TIVER A EDITAR VEM PREENCHIDA COM O NOME ATUAL, SE NAO VEM VAZIA -->
                <input id="name" name="name" maxlength="100" required
                       value="<?= e($editClass['name'] ?? '') ?>"> <!-- E ESCAPA HTML PARA EVITAR ATAQUES XSS -->
            </div>
            <div class="admin-field"> <!-- CAMPO DE DESCRIÇÃO, ZON DE TEXTO DE 3 LINHAS, PREENCHIDA COM DESCRIÇAO ATUAL SE SDE TIVER A EDITAR OU VAZIA SE A CRIAR -->
                <label for="description">Descrição</label>
                <textarea id="description" name="description" rows="3"><?= e($editClass['description'] ?? '') ?></textarea>
            </div>
        </div>


        <!-- BOTAO DE ENVIO, GUARDAR SE SE TIVER A EDITAR OU CRIAR SE SE TIVER A CRIAR -->
         <!-- SO MOSTRA O BOTAO CANCELAR SE SE TIVER A EDITAR -->
        <button class="admin-button" type="submit"><?= $editClass ? 'Guardar' : 'Criar aula' ?></button>
        <?php if ($editClass): ?>
            <a class="admin-button admin-button-secondary" href="/admin/classes.php">Cancelar</a>
        <?php endif; ?>
    </form>
</section>


<!-- TABELAS -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Nome</th><th>Descrição</th><th>Sessões</th><th>Treinadores</th><th></th> <!-- TABELA COM 5 COLUNAS, ULTIMA VAZIA PARA BOTOES -->
        </tr>
        <?php foreach ($classes as $class): ?> <!-- COMECA UM CICLO QUE REPETE AS LINHAS SEGUINTES PARA CADA AULA QUE VEM DA BD -->
            <tr>
                <td><?= e($class['name']) ?></td> <!-- MOSTRA O NOME DA AULA -->
                <td><?= e($class['description']) ?></td> <!-- MOSTRA DESCRICAO -->
                <td><?= (int) $class['sessions'] ?></td> <!-- MOSTRA NUMERO DE SESSOES CONTADO PELA 1 SUBQUERY FORÇADO A INTEIRO -->
                <td> <!-- TREINADORES -->
                    <?php /* Nomes dos treinadores; se for NULL (sem atribuições) mostra um aviso */ ?>
                    <?php if ($class['trainer_names'] !== null): ?> <!-- VERIFICA SE A 2 SUBQUERY ENCONTROU ALGUM TREINADOR -->
                        <?= e($class['trainer_names']) ?> <!-- SE ENCONTROU ESCREVE OS NOMES -->
                    <?php else: ?> <!-- SE NAO -->
                        <span class="admin-note">Sem treinador</span> <!-- MOSTRA ESTE TEXTO -->
                    <?php endif; ?>
                </td>
                <td class="admin-actions"> <!-- ABRE CELULA DOS BOTOES -->
                    <!-- SE A LINHA A SEGUIR SAIR EM VEZ DE UM ASPETO DE BOTAO VAMOS TER UM LINK -->
                    <a class="admin-button admin-button-small" 
                       href="/admin/classes.php?edit=<?= (int) $class['class_id'] ?>">Editar</a> <!-- BOTAO EDITAR: LINK GET QUE RECARREGA ESTA MESMA PAGINA COM EDIT=ID -->

                    <?php /* FORMULARIO POST PARA ELIMINAR A AULA, ANTES DE ENVIAR PEDE CONFIRMAÇAO AO UTILIZADOR */ ?>
                    <form method="post" action="/admin/action_delete_class.php" class="admin-inline"
                          onsubmit="return confirm('Eliminar esta aula apaga também as sessões, inscrições e avaliações. Continuar?');">
                        <?php csrfField(); ?> <!-- TOKEN CSRF PARA PROTEGER O PEDIDO DE ELIMINACAO -->
                        <input type="hidden" name="class_id" value="<?= (int) $class['class_id'] ?>"> <!-- ENVIA ESCONDIDO O ID DA AULA A ELIMINAR -->
                        <button class="admin-button admin-button-small admin-button-danger" type="submit">Eliminar</button> <!-- BOTAO VERMELHO ELIMINAR -->
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$classes): ?> <!-- SE O ARRAY TIVER VAZIO MOSTRA UMA MENSAGEM NAS 5 COLUNAS DA TABELA -->
            <tr><td colspan="5" class="admin-empty">Ainda não há aulas.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>