<?php
  // Painel (dashboard) do membro: mostra as próximas aulas, treinos e consultas
  // e tem atalhos para as outras páginas da área do membro.
  // É a primeira página que o membro vê depois do login (o botão "Conta" do menu de cima também traz aqui).
  // Esta página só LÊ dados: não tem formulários, por isso não precisa do token CSRF.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão (session.php),
  // e dá acesso à ligação à base de dados (db.php) e às funções e() e redirect() (utils.php).
  require_once('../includes/auth.php');

  // ADAPTAÇÃO AO CÓDIGO: requireRole() manda para o login quem não tem sessão iniciada
  // e bloqueia quem não é membro. Faz o mesmo que o "if (!isset($_SESSION['username']))"
  // dos exemplos das aulas, mas também verifica o papel na tabela Member.
  // Impacto no site: um treinador ou alguém sem login nunca vê os dados de um membro.
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: a ligação é criada pela função getDatabaseConnection() do db.php.
  // Guardamo-la em $dbh para as funções da pasta database/ a usarem com "global $dbh",
  // tal como no database/init.php dos exemplos das aulas.
  $dbh = getDatabaseConnection();

  // Ficheiros com as funções que esta página usa (cada uma faz uma pergunta à base de dados)
  require_once('../database/user.php');                   // getUserById
  require_once('../database/class_enrollment.php');       // getUpcomingEnrollmentsByMember
  require_once('../database/personal_training.php');      // getUpcomingPersonalSessionsByMember
  require_once('../database/nutrition_consultation.php'); // getUpcomingConsultationsByMember

  // O id do utilizador com sessão iniciada é guardado pelo login do colega em $_SESSION['user_id']
  // Usamos sempre este id (e nunca um que venha do browser), para ninguém ver os dados de outra pessoa.
  $member_id = $_SESSION['user_id'];

  // Vai buscar os dados à base de dados. Se houver um erro, guarda uma mensagem para mostrar.
  $error_msg = null;
  try {
    $user = getUserById($member_id); //devolve os dados do membro
    $enrollments = getUpcomingEnrollmentsByMember($member_id);  //devolve as aulas que estão inscritas
    $personal_sessions = getUpcomingPersonalSessionsByMember($member_id);  //devolve as próximas sessões
    $consultations = getUpcomingConsultationsByMember($member_id);  //devolve as próximas consultas
  } catch (PDOException $e) {     //Se algo correr mal, ou seja, qualquer uma das 4 falhar
    // Em vez de a página rebentar com um erro técnico, o membro vê esta frase
    $error_msg = 'Não foi possível carregar os dados. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: o header.php usa $pageTitle (título do separador)
  // e $mainClass (classe CSS da zona principal da página).
  $pageTitle = 'Painel do membro';
  $mainClass = 'member-main'; // dá à página a caixa escura e larga da área do membro (css/style.css)
  require_once('../templates/header.php');   //Escreve o início da página
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: takeMessages() devolve as mensagens guardadas na sessão
  // (por exemplo "Inscrição feita") e apaga-as, para só aparecerem uma vez.
  foreach (takeMessages() as $message) {
?>
  <!-- A classe é "success" (verde) ou "error" (vermelho), com o estilo do CSS do colega -->
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<?php if ($error_msg != null) { //Se houve erro, só mostra a frase de erro (as listas não existem)?>

  <p class="error"><?php echo e($error_msg)    //Erro a ler a base de dados ?></p>

<?php } else { //Se não houve erro, mostra o painel completo?>

  <!-- e() é o htmlspecialchars(): protege contra XSS, transforma caracteres especiais em texto. Se não der erro devolve olá e o nome dele -->
  <h1>Olá, <?php echo e($user['name']) ?></h1>
  <p>Este é o teu painel. Aqui vês as tuas próximas marcações.</p>

  <!-- Atalhos para as outras páginas da área do membro. btn-outline é do CSS, para o aspeto do botão -->
  <!-- member-menu (CSS) põe os botões lado a lado e passa-os para a linha seguinte se não couberem -->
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

  <!-- Tabela 1: próximas aulas em que o membro está inscrito (inscreve-se na página "Aulas") -->
  <section class="member-section">
    <h2>Próximas aulas</h2>
    <?php if (count($enrollments) == 0) {   //Se a lista estiver vazia?>
      <!-- Em vez de uma tabela vazia, uma frase com ligação para onde se pode inscrever -->
      <p>Não tens inscrições em aulas. <a href="classes.php">Ver aulas disponíveis</a></p>
    <?php } else { ?>
      <table class="member-table">
        <!-- Linha dos títulos das colunas -->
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

  <!-- Tabela 2: próximos treinos pessoais (marcam-se na página "Treinos e consultas") -->
  <section class="member-section">
    <h2>Próximos treinos pessoais</h2>
    <?php if (count($personal_sessions) == 0) { //Sem treinos marcados?>
      <p>Não tens treinos pessoais marcados. <a href="bookings.php">Marcar um treino</a></p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Treinador</th>
          <th>Data</th>
          <th>Hora</th>
        </tr>
        <?php foreach ($personal_sessions as $row) { //Uma linha por treino?>
          <tr>
            <td><?php echo e($row['trainer_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

  <!-- Tabela 3: próximas consultas de nutrição (marcam-se na página "Treinos e consultas") -->
  <section class="member-section">
    <h2>Próximas consultas de nutrição</h2>
    <?php if (count($consultations) == 0) { //Sem consultas marcadas?>
      <p>Não tens consultas marcadas. <a href="bookings.php">Marcar uma consulta</a></p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Nutricionista</th>
          <th>Data</th>
          <th>Hora</th>
        </tr>
        <?php foreach ($consultations as $row) { //Uma linha por consulta?>
          <tr>
            <td><?php echo e($row['nutritionist_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha o <main>, o <body> e o <html> abertos no header.php
  require_once('../templates/footer.php');  //Escreve o rodapé e fecha o html
?>
