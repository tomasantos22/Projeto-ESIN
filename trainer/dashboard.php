<?php
// PAINEL DO TREINADOR: resumo das aulas, membros e treinos. Só MOSTRA dados.
//ABRE O PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICACAO E HELPERS, EXIGE PERFIL ADMINISTRADOR, ABRE LIGACAO PDO A BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('trainer');
$db = getDatabaseConnection();

// O id do treinador é o do utilizador com sessão iniciada (cada treinador só vê os seus dados).
$me = currentUserId(); //GUARDA ID DO TREINADOR COM SESSAO INICIADA

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Nome do treinador.
$stmt = $db->prepare('SELECT name FROM User WHERE id = ?'); //PREPARA CONSULTA PARAMETRIZADA DO NOME
$stmt->execute([$me]); //EXECUTA COM O ID DO TREINADOR
$user = $stmt->fetch(); //GAURDA REGISTO COM NAME

// Números do resumo (4 subqueries, cada uma com o seu "?" = id do treinador).
$stmt = $db->prepare( //PREPARA CONSULTA AGREGADA DO RESUMO
//PREPARA A CONSULTA AGREGADA DO RESUMO
//CONTA QUANTAS AULAS ESTAO ATRIBUIDAS AO TREINADOR
//INICIA CONTAGEM DE SESSOES FUTURAS LIGANDO AS AULAS ATRIBUIDAS AO TREINASDOR APENAS AGENDADAS A PARTIR DE HOJE
//CONTA MEMBROS UNICOS (SEM DUPLICAR QUEM ESTA EM VARIAS AULAS, LIGANDO A INSCRIÇAI Á SESSAO E A ABRIBUICAO DO TREINADOR APENAS COM INSCRICAO ATIVAS)
//CONTA TREINOS PESSOAIS FUTUROS AGENDADOS DESTE TREINADOR
    "SELECT (SELECT COUNT(*) FROM Trainer_Assignment WHERE trainer = ?) AS classes, 
            (SELECT COUNT(*) FROM Class_Session s
               JOIN Trainer_Assignment t ON t.fitness_class = s.fitness_class
              WHERE t.trainer = ? AND s.status = 'Scheduled' AND s.date >= date('now')) AS sessions,
            (SELECT COUNT(DISTINCT e.member) FROM Class_Enrollment e
               JOIN Class_Session s ON s.session_id = e.class_session
               JOIN Trainer_Assignment t ON t.fitness_class = s.fitness_class
              WHERE t.trainer = ? AND e.status = 'Active') AS members,
            (SELECT COUNT(*) FROM Personal_Training_Session
              WHERE trainer = ? AND status = 'Scheduled' AND date >= date('now')) AS trainings"
);
$stmt->execute([$me, $me, $me, $me]); //EXECUTA PASSANDO $ME PARA CADA UM DOS 4 PLACEHOLDERS
$stats = $stmt->fetch(); //GUARDA OS 4 TOTAIS NUM ARRAY ASSOCIATIVO

// Próximas sessões das aulas que o treinador dá.
$stmt = $db->prepare( //PREPARA A CONSULTA DAS PROXIMAS SESSOEES DO TREINADOR
//SELECIONA HORARIO, LOTAÇAO E NOME DA AULA
//SUBQUERY CORRELACIONADA QUE CONTA INSCRICOES ATIVAS NESTA SESSAO
//VAI A TABELA BASE DAS SESSOES
// E JUNTA FITNESS_CLASS PARA O NOME
//FILTRA APENAS AULAS ATRIBUIDAS A ESTE TREINADOR
//RESTRINGE AO TREINADOR, ESTADO E DATA FUTURA
//ORDENA CRONOLOGICAMENTE
//LIMITA AS 6 PROXIMAS SESSOES
    "SELECT s.date, s.start_time, s.end_time, s.capacity, c.name AS class_name,
            (SELECT COUNT(*) FROM Class_Enrollment e
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Fitness_Class c ON c.class_id = s.fitness_class
     JOIN Trainer_Assignment t ON t.fitness_class = c.class_id
     WHERE t.trainer = ? AND s.status = 'Scheduled' AND s.date >= date('now')
     ORDER BY s.date, s.start_time
     LIMIT 6"
);
$stmt->execute([$me]); //EXECUTA COM O ID DO TREINADOR
$sessions = $stmt->fetchAll(); //GUARDA TODAS AS SESSOES DEVOLVIDAS

// Próximos treinos pessoais.
$stmt = $db->prepare( //PREPARA A CONSULTA DOS PROXIMOS TREINOS PESSOAIS DO TREINADOR
//SELECIONA HORARIO E NOME DO MEMBRO
//VAI A TABELA BASE DE TREINOS PESSOAIS
//JUNTA USER PARA OBTER O NOME DO MEMBRO
//FILTRA TREINOS FUTUROS  AGENDADOS DESTE TREINADOR
//ORDENA POR DATA E HORA
//LIMITA AOS 6 PROXIMOS TREINOS
    "SELECT p.date, p.start_time, p.end_time, u.name AS member_name
     FROM Personal_Training_Session p
     JOIN User u ON u.id = p.member
     WHERE p.trainer = ? AND p.status = 'Scheduled' AND p.date >= date('now')
     ORDER BY p.date, p.start_time
     LIMIT 6"
);
$stmt->execute([$me]); //EXECUTA COM O ID DO TREINADOR
$trainings = $stmt->fetchAll();//GUARDA OS TREINOS DEVOLVIDOS
 
// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Painel do treinador'; //DEFINE TITULO DA PAGINA
require __DIR__ . '/../templates/staff_header.php'; //INCLUI CABEÇALHO COMUM DE STAFF
?>

<h1>Olá, <?= e($user['name']) ?></h1> <!-- SAUDACAO COM O NOME DO TREINADOR ESCAPADO CONTRA XSS -->
<p class="admin-note">Painel do treinador.</p> <!-- SUBTITULO/NOTA INTRODUTORIA -->

<div class="admin-stats"> <!-- CONTENTOOR DOS 4 CARTOES DE METRICAS -->
    <div class="admin-stat"><strong><?= (int) $stats['classes'] ?></strong><span>Aulas atribuídas</span></div> <!-- CARTAO DE AULAS ATRIBUIDAS -->
    <div class="admin-stat"><strong><?= (int) $stats['sessions'] ?></strong><span>Próximas sessões</span></div> <!-- CARTAO DE PROXIMAS SESSOES -->
    <div class="admin-stat"><strong><?= (int) $stats['members'] ?></strong><span>Membros inscritos</span></div> <!-- CARTAO DE MEMBROS INSCRITOS ATIVOS -->
    <div class="admin-stat"><strong><?= (int) $stats['trainings'] ?></strong><span>Treinos pessoais agendados</span></div> <!-- CARTAO DE TREINOS PESSOAIS AGENDADOS-->
</div>

<section class="admin-section"> <!-- SECCAO DAS PROXIMAS SESSOES DAS AULAS DO TREINADOR -->
    <h2>Próximas sessões das minhas aulas</h2> <!-- TITULO DA SECCAO -->
    <div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA -->
        <table class="admin-table"><!-- ABRE A TABELA DE SESSOES -->
            <tr><th>Aula</th><th>Data</th><th>Horário</th><th>Inscritos</th></tr> <!-- CABEÇALHO DAS 4 COLUNAS -->
            <?php foreach ($sessions as $session): ?> <!-- CICLO POR SESSAO -->
                <tr>
                    <td><?= e($session['class_name']) ?></td> <!-- NOME DE AULA ESCAPADO -->
                    <td><?= e($session['date']) ?></td> <!-- DATA ESCAPADA -->
                    <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td> <!-- INTERVALO HORARIO ESCAPADO-->
                    <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td> <!-- INSCRITOS SOBRE A CAPACIDADE -->
                </tr>
            <?php endforeach; ?>
            <?php if (!$sessions): ?> <!-- SE NAO HOUVER SESSOES MOSTRA MENSAGEM VAZIA A OCUPAR AS 4 COLUNAS -->
                <tr><td colspan="4" class="admin-empty">Não há sessões agendadas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<section class="admin-section"> <!-- SECÇAO DOS PROXIMOS TREINOS PESSOAIS -->
    <h2>Próximos treinos pessoais</h2> <!-- TITULO DA SECCAO -->
    <div class="admin-table-wrap"> <!-- CONTENTOR DA TABELA -->
        <table class="admin-table"> <!-- ABRE TABELA DE TREINOS -->
            <tr><th>Membro</th><th>Data</th><th>Horário</th></tr> <!-- CABEÇALHO DE 3 COLUNAS-->
            <?php foreach ($trainings as $training): ?> <!-- CICLO POR TREINO -->
                <tr>
                    <td><?= e($training['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO -->
                    <td><?= e($training['date']) ?></td> <!-- DATA ESCAPADA -->
                    <td><?= e($training['start_time']) ?> - <?= e($training['end_time']) ?></td> <!-- HORARIO ESCAPADO -->
                </tr>
            <?php endforeach; ?>
            <?php if (!$trainings): ?> <!-- SE NAO HOUVER TREINOS MOSTRA MENSAGEM A OCUPAR AS 3 COLUNAS -->
                <tr><td colspan="3" class="admin-empty">Não há treinos agendados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>