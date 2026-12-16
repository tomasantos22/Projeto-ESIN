<?php
<<<<<<< Updated upstream
  // Painel (dashboard) do membro: mostra as próximas aulas, treinos e consultas
  // e tem atalhos para as outras páginas da área do membro.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão (session.php),
  // e dá acesso à ligação à base de dados (db.php) e às funções e() e redirect() (utils.php).
  require_once('../includes/auth.php');

  // ADAPTAÇÃO AO CÓDIGO: requireRole() manda para o login quem não tem sessão iniciada
  // e bloqueia quem não é membro. Faz o mesmo que o "if (!isset($_SESSION['username']))"
  // dos exemplos das aulas, mas também verifica o papel na tabela Member.
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: a ligação é criada pela função getDatabaseConnection() do db.php.
  // Guardamo-la em $dbh para as funções da pasta database/ a usarem com "global $dbh",
  // tal como no database/init.php dos exemplos das aulas.
  $dbh = getDatabaseConnection();

  require_once('../database/user.php');
  require_once('../database/class_enrollment.php');
  require_once('../database/personal_training.php');
  require_once('../database/nutrition_consultation.php');

  // O id do utilizador com sessão iniciada é guardado pelo login do colega em $_SESSION['user_id']
  $member_id = $_SESSION['user_id'];

  // Vai buscar os dados à base de dados. Se houver um erro, guarda uma mensagem para mostrar.
  $error_msg = null;
  try {
    $user = getUserById($member_id);
    $enrollments = getUpcomingEnrollmentsByMember($member_id);
    $personal_sessions = getUpcomingPersonalSessionsByMember($member_id);
    $consultations = getUpcomingConsultationsByMember($member_id);
  } catch (PDOException $e) {     //Se algo correr mal
    $error_msg = 'Não foi possível carregar os dados. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: o header.php usa $pageTitle (título do separador)
  // e $mainClass (classe CSS da zona principal da página).
  $pageTitle = 'Painel do membro';
  $mainClass = 'member-main';
  require_once('../templates/header.php');   //Escreve o início da página
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: takeMessages() devolve as mensagens guardadas na sessão
  // (por exemplo "Inscrição feita") e apaga-as, para só aparecerem uma vez.
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<?php if ($error_msg != null) { ?>

  <p class="error"><?php echo e($error_msg)    //Erro a ler a base de dados ?></p>   

<?php } else { ?>

  <!-- e() é o htmlspecialchars(): protege contra XSS -->   //Transforma caracteres especiais em texto
  <h1>Olá, <?php echo e($user['name']) ?></h1>   //Se não dá erro, devolve olá e o nome dele
  <p>Este é o teu painel. Aqui vês as tuas próximas marcações.</p>

  <!-- Atalhos para as outras páginas da área do membro. btn-outline é do CSS, para o aspeto do botão -->   
  <nav class="member-menu">
    <a href="classes.php" class="btn-outline">Aulas</a>
    <a href="enrollments.php" class="btn-outline">As minhas inscrições</a>
    <a href="bookings.php" class="btn-outline">Treinos e consultas</a>
    <a href="trainers.php" class="btn-outline">Treinadores</a>
    <a href="nutritionists.php" class="btn-outline">Nutricionistas</a>
    <a href="equipment.php" class="btn-outline">Equipamentos</a>
    <a href="reviews.php" class="btn-outline">Avaliações</a>
    <a href="profile.php" class="btn-outline">O meu perfil</a>
  </nav>

  <section class="member-section">
    <h2>Próximas aulas</h2>
    <?php if (count($enrollments) == 0) {   //Se a lista estiver vazia?>    
      <p>Não tens inscrições em aulas. <a href="classes.php">Ver aulas disponíveis</a></p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Aula</th>
          <th>Data</th>
          <th>Hora</th>
        </tr>
        <?php foreach ($enrollments as $row) {     //Informação vista em forma de linha ?>   
          <tr>
            <td><?php echo e($row['class_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

  <section class="member-section">
    <h2>Próximos treinos pessoais</h2>
    <?php if (count($personal_sessions) == 0) { ?>
      <p>Não tens treinos pessoais marcados. <a href="bookings.php">Marcar um treino</a></p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Treinador</th>
          <th>Data</th>
          <th>Hora</th>
        </tr>
        <?php foreach ($personal_sessions as $row) { ?>
          <tr>
            <td><?php echo e($row['trainer_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

  <section class="member-section">
    <h2>Próximas consultas de nutrição</h2>
    <?php if (count($consultations) == 0) { ?>
      <p>Não tens consultas marcadas. <a href="bookings.php">Marcar uma consulta</a></p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Nutricionista</th>
          <th>Data</th>
          <th>Hora</th>
        </tr>
        <?php foreach ($consultations as $row) { ?>
          <tr>
            <td><?php echo e($row['nutritionist_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

<?php } ?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha o <main>, o <body> e o <html> abertos no header.php
  require_once('../templates/footer.php');  //Escreve o rodapé e fecha o html
?>
=======
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('member');

$pageTitle = 'Member Dashboard';

require_once __DIR__ . '/../templates/header.php';
?>

<h1>O Meu Perfil</h1>

<p>Bem-vindo à área de membro do GRIND!</p>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
>>>>>>> Stashed changes
