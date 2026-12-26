<?php
// VISTA: aulas atribuídas ao treinador e as suas próximas sessões. Só MOSTRA dados.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICAÇAO E HELPERS, EXIGE PERFIL DE TREINADOR, ABRE LIGACAO PDO Á BD, GUARDA ID DO TREINADRO AUTENTICADO PARA ISOLAR OS SEUS DADOS
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('trainer');
$db = getDatabaseConnection();
$me = currentUserId();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Aulas atribuídas a este treinador (Trainer_Assignment liga o treinador à aula).
$stmt = $db->prepare( //PREPARA CONSULTA PARAMETRIZADA DAS AULAS ATRIBUIDAS
//SELECIONA IDENTIFICADOR, NOME, DESCRIÇAO DA AULA E DATA DE INICIO DE ATRIBUIÇÃO
//TABELA DE ATRIBUIÇAO TREINADOR-AULA
//JUNTA FITNESS_CLASS PARA OBTER OS DETALHES DA AULA
//FILTRA APENAS AS AULAS DESTE TREINADOR
//ORDENA ALFABETICAMENTE PELO NOME DA AULA
    'SELECT c.class_id, c.name, c.description, t.start_date
     FROM Trainer_Assignment t
     JOIN Fitness_Class c ON c.class_id = t.fitness_class
     WHERE t.trainer = ?
     ORDER BY c.name'
);
$stmt->execute([$me]); //EXECUTA A CONSULTA COM O ID DA SESSAO
$classes = $stmt->fetchAll(); //GUARDA TODAS AS AULAS ATRIBUIDAS

// Próximas sessões de todas as aulas deste treinador, de uma só vez.
$stmt = $db->prepare( //PREPARA A CONSULTA DAS PROXIMAS SESSOES
//SELECIONA DADOS DA SESSAO E O ID DA AULA PARA AGRUPAR DEPOIS
//SUBQUERY CORRELACIONADA QUE CONTA INSCRIÇÕES ATIVAS NESTA SESSAO
//RESTRINGE ÁS AULAS ATRIBUIDAS AO TREINADOR
//FILTRA POR TREINADOR, ESTADO AGENDADO E DATA FUTURA
//ORDENA CRONOLOGICAMENTE
    "SELECT s.session_id, s.fitness_class, s.date, s.start_time, s.end_time, s.capacity,
            (SELECT COUNT(*) FROM Class_Enrollment e
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Trainer_Assignment t ON t.fitness_class = s.fitness_class
     WHERE t.trainer = ? AND s.status = 'Scheduled' AND s.date >= date('now')
     ORDER BY s.date, s.start_time"
);
$stmt->execute([$me]); //EXECUTA CONSULTA COM ID DO TREINADOR

// Agrupamos as sessões por aula: $sessionsByClass[id_da_aula] = lista de sessões.
$sessionsByClass = []; //INICIA O ARRAY ASSOCIATIVO DE AGRUPAMENTO
foreach ($stmt->fetchAll() as $session) { //PERCORRE TODAS AS SESSOES DEVOLVIDAS
    $sessionsByClass[$session['fitness_class']][] = $session; //ACRESCENTA CADA SESSÃO Á LISTA CORRESPONDENTE AO SEU FITNESS_CLASS
}

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Aulas'; //TITULO DA PAGINA PARA CABEÇALHO
require __DIR__ . '/../templates/staff_header.php';//INCLUI CABEÇALHO COMUM DE STAFF
?>

<h1>As minhas aulas</h1> <!-- TITULO PRINCIPAL DA PAGINA -->
<p class="admin-note">As aulas que te foram atribuídas e as respetivas próximas sessões.</p> <!-- NOTA INTRODUTORIA -->

<?php if (!$classes): ?> <!-- SE O TREINADOR NAO TIVER NENHUM AULA ATRIBUIDA MOSTRA AVISO DE ESTADO VAZIO -->
    <p class="admin-warning">Ainda não tens aulas atribuídas. Fala com a administração.</p>
<?php endif; ?>

<?php foreach ($classes as $class): ?> <!-- PERCORRE CADA AULA ATRIBUIDA AO TREINADOR -->
    <?php $sessions = $sessionsByClass[$class['class_id']] ?? []; ?> <!-- OBTEM AS SESSOES DESSA AULA OU UM ARRAY VAZIO SE NAO HOUVER -->
    <section class="admin-card"> <!-- CARTAO QUE AGRUPA A INFORMACAO E A TABELA DE UMA AULA -->
        <h2><?= e($class['name']) ?></h2> <!-- NOME DE AULA ESCAPADA -->
        <p><?= e($class['description']) ?></p> <!-- DESCRIÇAO DA AULA ESCAPADA -->
        <p class="admin-note">A dar esta aula desde <?= e($class['start_date']) ?></p> <!-- DATA DE INICIO DA ATRIBUIÇAO ESCAPADA -->

        <div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA DE SESSOES -->
            <table class="admin-table"> <!-- ABRE TABELA DE SESSOES DA AULA -->
                <tr><th>Data</th><th>Horário</th><th>Inscritos</th><th></th></tr> <!-- CABEÇALHO; 4 COLUNA PARA O BOTAO DE AÇAO-->
                <?php foreach ($sessions as $session): ?> <!-- PERCORRE CADA SESSAO FUTURA DA AULA -->
                    <tr>
                        <td><?= e($session['date']) ?></td> <!-- DATA DA SESSAO ESCAPADA -->
                        <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td> <!-- INTERVALO HORARIO ESCAPADO -->
                        <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td> <!-- OCUPAÇAO DA AULA -->
                        <td class="admin-actions"> <!-- COLUNA DE ACOES --> <!-- LINK COMO BOTAO SECUNDARIO-->
                            <a class="admin-button admin-button-small admin-button-secondary" 
                               href="/trainer/members.php?session=<?= (int) $session['session_id'] ?>">Ver inscritos</a> <!-- NAVEGA PARA A LISTA DE INSCRITOS DESSA SESSAO, FORÇANDO SESSION_ID A INTEIRO -->
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$sessions): ?> <!-- SE ESTA AULA NAO TIVER SESSOES AGENDADAS MOSTRA MENSAGEM A OCUPAR AS 4 COLUNAS-->
                    <tr><td colspan="4" class="admin-empty">Não há sessões agendadas para esta aula.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </section>
<?php endforeach; ?>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>