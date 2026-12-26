<?php
// VISTA: membros inscritos nas aulas do treinador. Só MOSTRA dados.
//ABRE PHP, ATIVA TIPAGEM ESTRITA, CARREGA AUTENTICACAO E HELPERS, EXIGE PERFIL DE TREINADOR, ABRE LIGACAO PDO Á BD, GUARDA O ID DO TREINADOR AUTENTICADO PARA ISOLAR OS SEUS DADOS
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('trainer');
$db = getDatabaseConnection();
$me = currentUserId();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Filtro opcional por sessão: /trainer/members.php?session=4 (vem do botão "Ver inscritos").
// A query abaixo só devolve inscrições de aulas DESTE treinador, por isso, mesmo que alguém
// escreva o id de uma sessão de outra aula no URL, não vê nada que não lhe pertença.
$filterSession = filter_input(INPUT_GET, 'session', FILTER_VALIDATE_INT); //LE SESSION DO GET E VALIDA DE É INTEIRO
if ($filterSession === false) { //SE O PARAMETRO NAO FOR UM INTEIRO VALIDO IGNORA O FILTRO EM VEZ DE FALHAR
    $filterSession = null;
}

// Inscrições nas aulas do treinador. Juntamos 5 tabelas:
// inscrição, sessão, aula, atribuição (para limitar às aulas deste treinador) e utilizador (nome do membro).
$stmt = $db->prepare( //PREPARA A CONSULTA PARAMETRIZADA DE INSCRIÇOES
//SELECIONA DADOS DE CONTACTO DO MEMBRO E NOME DA AULA
//SELECIONA DATA, HORARIO DA SESSAO E ESTADO DA INSCRIÇAO
//TABELLA BASE DAS INSCRIÇOES
//JUNTA A SESSAO CORRESPONDENTE
//JUNTA A AULA CORRESPONDENTE
//LIGA Á ATRIBUIÇAO PARA RESTRINGIT AO TREINADOR
//JUNTA USER PARA OBTER NOME, EMAIL E TEELFONE DO MEMBRO
//FILTRA APENAS AULAS ATRIBUIDAS A ESTE TREINADOR
//APLICA FILTRO POR SESSAO APENAS QUANDO $FILTERSESSION NAO É NULL
//ORDENA AS SESSOES DAS MAIS RECENTES PARA AS MAIS ANTIGAS E DEPOIS POR HORA E NOME
    'SELECT u.name, u.email, u.phone, c.name AS class_name,
            s.date, s.start_time, s.end_time, e.status
     FROM Class_Enrollment e
     JOIN Class_Session s      ON s.session_id = e.class_session
     JOIN Fitness_Class c      ON c.class_id = s.fitness_class
     JOIN Trainer_Assignment t ON t.fitness_class = c.class_id
     JOIN User u               ON u.id = e.member
     WHERE t.trainer = ?
       AND (? IS NULL OR s.session_id = ?)
     ORDER BY s.date DESC, s.start_time, u.name'
);
$stmt->execute([$me, $filterSession, $filterSession]); //EXECUTA PASSANDO $ME 2X E $FILTERSESSION
$enrollments = $stmt->fetchAll(); //GUARDA TODAS AS INSCRIÇOES DEVOLVIDAS

// Classe CSS de cada estado da inscrição.
//ASSOCIA CADA ESTADO DE INSCRIÇAO Á RESPETIVA CLASSE DE BADGE
$statusBadges = ['Active' => 'badge-ok', 'Completed' => 'badge-info', 'Cancelled' => 'badge-muted'];

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Membros'; //TITULO DE PAGINA PARA CABEÇALHO
require __DIR__ . '/../templates/staff_header.php'; //INCLUI CABEÇALHO COMUM DE STAFF
?>

<h1>Membros inscritos</h1> <!-- TITULO DA PAGINA PRINCIPAÇ -->
<p class="admin-note">Membros inscritos nas sessões das tuas aulas.</p> <!-- NOTA EXPLICATIVA -->

<?php if ($filterSession !== null): ?> <!-- SE HOUVER UM SESSAO FILTRADA NO URL MOSTRA BOTAO PARA LIMPAR O FILTRO -->
    <p><a class="admin-button admin-button-secondary" href="/trainer/members.php">Ver todas as sessões</a></p>
<?php endif; ?>

<div class="admin-table-wrap"> <!-- CONTENTOR RESPONSIVO DA TABELA-->
    <table class="admin-table"> <!-- ABRE TABELA DE INSCRIÇOES-->
        <tr>
            <th>Membro</th><th>Email</th><th>Telefone</th><th>Aula</th><th>Data</th><th>Horário</th><th>Inscrição</th> <!-- CABEÇALHO COM 7 COLUNAS -->
        </tr>
        <?php foreach ($enrollments as $enrollment): ?> <!-- PERCORRE CADA INSCRIÇAO DEVOLVIDA-->
            <tr>
                <td><?= e($enrollment['name']) ?></td> <!-- NOME DO MEMBRO ESCAPADO -->
                <td><?= e($enrollment['email']) ?></td> <!-- EMAIL ESCAPADO -->
                <td><?= e($enrollment['phone']) ?></td> <!-- TELEFONE ESCAPADO -->
                <td><?= e($enrollment['class_name']) ?></td> <!-- NOME DA AULA -->
                <td><?= e($enrollment['date']) ?></td> <!-- DATA DA SESSAO ESCAPADA -->
                <td><?= e($enrollment['start_time']) ?> - <?= e($enrollment['end_time']) ?></td> <!-- INTERVALO HORARIO ESCAPADO-->
                <td> <!-- COLUNA DO ESTADO DE INSCRIÇAO -->
                    <span class="admin-badge <?= $statusBadges[$enrollment['status']] ?? 'badge-muted' ?>"> <!-- APLICA A CLASSE DO ESTADO COM FALLBACK SEGURO PARA BADGE-MUTED -->
                        <?= e($enrollment['status']) ?> <!-- TEXTO DO ESTADO ESCAPADO -->
                    </span>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$enrollments): ?> <!-- SE NAO HOUVER RESULTADOS MOSTRA MENSAGEM VAZIA A OCUPAR AS 7 COLUNAS -->
            <tr><td colspan="7" class="admin-empty">Não há inscrições.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>