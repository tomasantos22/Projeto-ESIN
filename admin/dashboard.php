<?php
// PAINEL DO ADMINISTRADOR: resumo do ginásio. Só MOSTRA dados.
//TIPAGEM ESTRITA, AUTENTICAÇAO E HELPERS, REQUER ADMINISTRADOR, ABRE LIGACAO PDO
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Números do resumo: cada subquery conta uma coisa. date('now') é a data de hoje no SQLite.
$stats = $db->query( //EXECUTA UMA QUERY DIRETA (SEM INPUT DO UTILIZADOR) E PREPARA-SE PARA LER UMA LINHA
    "SELECT (SELECT COUNT(*) FROM User) AS users, 
            (SELECT COUNT(*) FROM Fitness_Class) AS classes,
            (SELECT COUNT(*) FROM Class_Session
              WHERE status = 'Scheduled' AND date >= date('now')) AS upcoming_sessions,
            (SELECT COUNT(*) FROM Equipment WHERE availability = 'Maintenance') AS maintenance"
)->fetch();
//SUBQUERY QUE CONTA O TOTAL DE UTILIZADORES, SUBQUERY QUE CONTA O TOTAL DE AULAS, SUBQUERY QUE CONTA AS SESSOES DE AULAS AGENDADAS A PARTIR DE HOJE, SUBQUERY QUE CONTA EQUIPAMENTOS EM MANUTENÇAO
//DEVOLVE O ARRAY ASSOCIATIVO COM OS 4 TOTAIS

// Próximas sessões de aulas, com o nome da aula e as inscrições ativas.
$sessions = $db->query( //EXECUTA A CONSULTA DAS PROXIMAS SESSOES E SELECIONA DATA, HORAS, LOTACAO E NOME DA AULA
    "SELECT s.date, s.start_time, s.end_time, s.capacity, c.name AS class_name,
            (SELECT COUNT(*) FROM Class_Enrollment e 
              WHERE e.class_session = s.session_id AND e.status = 'Active') AS enrolled
     FROM Class_Session s
     JOIN Fitness_Class c ON c.class_id = s.fitness_class
     WHERE s.status = 'Scheduled' AND s.date >= date('now')
     ORDER BY s.date, s.start_time
     LIMIT 8"
)->fetchAll();
//SUBQUERY CORRELACIONADA QUE CONTA INSCRIÇOES ATIVAS PARA CADA SESSAO
//DA TABELA CLASS SESSION DA BD
//JUNTA A AULA PARA OBTER C.NAME
//FILTRA APENAS SESSOES FUTURAS AGENDADAS
//ORDENA CRONOLOGICAMENTE
//LIMITA AOS 8 PROXIMOS REGISTOS
//GUARDA TODAS AS SESSOES DEVOLVIDAS

// Próximos treinos pessoais: o membro e o treinador estão na tabela User (dois aliases).
$trainings = $db->query( //EXECUTA A CONSULTA DOS PROXIMOS TREINOS PESSOAIS
    "SELECT p.date, p.start_time, p.end_time, m.name AS member_name, t.name AS trainer_name
     FROM Personal_Training_Session p
     JOIN User m ON m.id = p.member
     JOIN User t ON t.id = p.trainer
     WHERE p.status = 'Scheduled' AND p.date >= date('now')
     ORDER BY p.date, p.start_time
     LIMIT 8"
)->fetchAll();
//SELECIONA HORARIO E NOMES DE MEMBRO E TREINADOR
// TABELA DA BASE DOS TREINOS PESSOAIS: Personal_Training_Session p
//JUNTA USER COM M PARA O NOME DO MEMBRO
//JUNTA USER COM T PARA NOME DO TREINADOR
// WHERE FILTRA OS TREINOS AGENDADOS
//ORDENA POR DATA E HORA DE INICIO
//LIMITA A 8 LINHAS
//GUARDA TODOS OS TREINOS DEVOLVIDOS

// Próximas consultas de nutrição.
$consultations = $db->query( //EXECUTA A CONSULTA DAS PROXIMAS CONSULTAS
    "SELECT n.date, n.start_time, n.end_time, m.name AS member_name, u.name AS nutritionist_name
     FROM Nutrition_Consultation n
     JOIN User m ON m.id = n.member
     JOIN User u ON u.id = n.nutritionist
     WHERE n.status = 'Scheduled' AND n.date >= date('now')
     ORDER BY n.date, n.start_time
     LIMIT 8"
)->fetchAll();
//SELECIONA HORARIO E NOMES DE MEMBRO  E NUTRICIONISTA
//DA TABELA DE BASE DAS CONSULTAS
//JUNTA USER(M) PARA O MEMBRO
//JUNTA USER (U) PARA O NUTRICIONISTA
//WHERE FILTRA CONSULTAS FUTURAS AGENDADAS
//ORDENA CRONOLOGICAMENTE
//LIMITA A 8 LINHAS
//GUARDA TODAS AS CONSUTLAS DEVOLVIDAS

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Painel';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Painel do administrador</h1> <!-- TITULO -->
<p class="admin-note">Resumo do ginásio e atalhos para a gestão.</p> <!-- NOTA EXPLICATIVA -->
 
<div class="admin-stats"> <!-- CONTENTOR DOS CARTOES DE METRICAS -->
    <div class="admin-stat"><strong><?= (int) $stats['users'] ?></strong><span>Utilizadores</span></div> <!-- CARTAO COM TOTAL DE UTILIZADORES FORÇADO A INTEIRO -->
    <div class="admin-stat"><strong><?= (int) $stats['classes'] ?></strong><span>Aulas</span></div> <!-- CARTAO COM TOTAL DE AULAS FORÇADO A INTEIRO -->
    <div class="admin-stat"><strong><?= (int) $stats['upcoming_sessions'] ?></strong><span>Sessões agendadas</span></div> <!-- CARTAO COM PROXIMAS SESSOES AGENDADAS FORÇADO A INTEIRO -->
    <div class="admin-stat"><strong><?= (int) $stats['maintenance'] ?></strong><span>Equipamento em manutenção</span></div> <!-- CARTAO COM EQUIPAMENTO EM MANUTENCAO FORÇADO A INTEIRO -->
</div>

<section class="admin-section"> <!-- SECÇAO DAS PROXIMAS SESSOES DE AULA -->
    <h2>Próximas sessões de aulas</h2> <!-- TITULO DA SECÇAO -->
    <div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA -->
        <table class="admin-table"> <!-- ABRE TABELA DE SESSOES -->
            <tr><th>Aula</th><th>Data</th><th>Horário</th><th>Inscritos</th></tr> <!-- 4 COLUNAS -->
            <?php foreach ($sessions as $session): ?> <!-- CICLO POR CADA SESSAO -->
                <tr>
                    <td><?= e($session['class_name']) ?></td> <!-- NOME DA AULA ESCAPADO CONTRA XSS -->
                    <td><?= e($session['date']) ?></td> <!-- DATA ESCAPADA -->
                    <td><?= e($session['start_time']) ?> - <?= e($session['end_time']) ?></td> <!-- INTERVALO DE HORAS ESCAPADO -->
                    <td><?= (int) $session['enrolled'] ?> / <?= (int) $session['capacity'] ?></td> <!-- INSCRITOS ATIVOS SOBRE CAPACIDADE MAXIMA -->
                </tr>
            <?php endforeach; ?>
            <?php if (!$sessions): ?> <!-- SE O ARRAY TIVER VAZIO MOSTRA MENSAGEM A OCUPAR AS 4 COLUNAS -->
                <tr><td colspan="4" class="admin-empty">Não há sessões agendadas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<section class="admin-section"> <!-- SECCAO DOS PROXIMOS TREINOS PESSOAIS -->
    <h2>Próximos treinos pessoais</h2> <!-- TITULO DA SECCAO -->
    <div class="admin-table-wrap"> <!-- CONTENTOR DA TABELA, ABRE TABELA DE TREINOS -->
        <table class="admin-table">
            <tr><th>Membro</th><th>Treinador</th><th>Data</th><th>Horário</th></tr> <!-- 4 COLUNAS-->
            <?php foreach ($trainings as $training): ?> <!-- CICLO POR TREINO-->
                <tr>
                    <td><?= e($training['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO -->
                    <td><?= e($training['trainer_name']) ?></td> <!-- NOME DO TREINADOR ESCAPADO -->
                    <td><?= e($training['date']) ?></td> <!-- DATA ESCAPADA -->
                    <td><?= e($training['start_time']) ?> - <?= e($training['end_time']) ?></td> <!-- HORARIO ESCAPADO -->
                </tr>
            <?php endforeach; ?>
            <?php if (!$trainings): ?> <!-- SE NAO HOUVER TREINOS PASSA A MENSAGEM -->
                <tr><td colspan="4" class="admin-empty">Não há treinos agendados.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<section class="admin-section"> <!-- SECCAO DE PROXIMAS CONSULTAS DE NUTRICAO -->
    <h2>Próximas consultas de nutrição</h2> <!-- TITULO DA SECCAO -->
    <div class="admin-table-wrap"> <!-- CONTENTOR DE TABELA, ABRE TABELA DE CONSULTAS -->
        <table class="admin-table">
            <tr><th>Membro</th><th>Nutricionista</th><th>Data</th><th>Horário</th></tr> <!-- 4 COLUNAS -->
            <?php foreach ($consultations as $consultation): ?> <!-- CICLO POR CONSULTA -->
                <tr>
                    <td><?= e($consultation['member_name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO -->
                    <td><?= e($consultation['nutritionist_name']) ?></td> <!-- NOME DO NUTRICIONISTA ESCAPADO -->
                    <td><?= e($consultation['date']) ?></td> <!-- DATA ESCAPADA -->
                    <td><?= e($consultation['start_time']) ?> - <?= e($consultation['end_time']) ?></td> <!-- HORARIO ESCAPADO -->
                </tr>
            <?php endforeach; ?>
            <?php if (!$consultations): ?> <!-- SE NAO HOUVER CONSULTAS MOSTRA A MENSAGEM -->
                <tr><td colspan="4" class="admin-empty">Não há consultas agendadas.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>