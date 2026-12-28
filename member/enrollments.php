<?php
  // Página "As minhas inscrições": mostra as próximas inscrições do membro (com botão para cancelar)
  // e o histórico das inscrições antigas ou canceladas.
  // Chega-se aqui pelo botão "As minhas inscrições" do painel.
  // O botão "Cancelar" envia para action_cancel_enrollment.php, que depois volta a esta página.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, ligação, e() e csrfField()
  require_once('../includes/auth.php');
  require_once('../includes/csrf.php'); //Por causa dos botões de cancelar

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/class_enrollment.php'); // getUpcomingEnrollmentsByMember e getPastEnrollmentsByMember

  // Id do membro com sessão iniciada: assim cada membro só vê as suas próprias inscrições
  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try { //Vai buscar as próximas e as antigas inscrições, se der erro apresenta a mensagem
    $upcoming = getUpcomingEnrollmentsByMember($member_id); // a mesma função que o painel usa
    $past = getPastEnrollmentsByMember($member_id);
  } catch (PDOException $e) {
    $error_msg = 'Não foi possível carregar as inscrições. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'As minhas inscrições';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: mostra as mensagens guardadas na sessão (ex.: "Inscrição cancelada")
  // É aqui que o membro vê o resultado do botão "Cancelar" (sucesso ou erro).
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>As minhas inscrições</h1>

<?php if ($error_msg != null) { //Se der erro, mostra a respetiva mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else { //Se não der erro, mostra as duas tabelas?>

  <!-- Tabela 1: sessões futuras, cada uma com o botão "Cancelar" -->
  <section class="member-section">
    <h2>Próximas sessões</h2>
    <?php if (count($upcoming) == 0) { //Sem inscrições futuras: frase com ligação para a página das aulas?>
      <p>Não tens inscrições em sessões futuras. <a href="classes.php">Ver aulas e inscrever-me</a></p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Aula</th>
          <th>Data</th>
          <th>Hora</th>
          <th>Inscrito em</th>
          <th></th> <!-- coluna sem título: é onde fica o botão -->
        </tr>
        <?php foreach ($upcoming as $row) { //Uma linha por inscrição?>
          <tr>
            <td><?php echo e($row['class_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
            <td><?php echo e($row['enrollment_date']) ?></td>
            <td>
              <!-- Formulário POST com token CSRF: cancelar muda dados, por isso não pode ser um link (GET) -->
              <form action="action_cancel_enrollment.php" method="post">
                <?php csrfField(); //campo escondido com o token: prova que o pedido vem desta página?>
                <!-- O número da sessão vai escondido: é assim que a ação sabe que inscrição cancelar -->
                <input type="hidden" name="session_id" value="<?php echo e($row['session_id']) ?>">
                <!-- member-button-danger (CSS): botão com contorno vermelho, porque desfaz uma coisa -->
                <button class="member-button-danger">Cancelar</button>
              </form>
            </td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

  <!-- Tabela 2: histórico (inscrições canceladas, concluídas ou de sessões que já passaram) -->
  <section class="member-section">
    <h2>Histórico</h2>
    <?php if (count($past) == 0) { //Se o histórico estiver vazio?>
      <p>Ainda não tens inscrições antigas.</p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Aula</th>
          <th>Data</th>
          <th>Hora</th>
          <th>Estado</th>
        </tr>
        <?php foreach ($past as $row) { //Uma linha por inscrição antiga?>
          <tr>
            <td><?php echo e($row['class_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
            <td>
              <?php
                // Traduz o estado guardado na base de dados (em inglês) para português
                // A ordem importa: primeiro vê se foi o ginásio a cancelar a sessão toda,
                // depois se foi o membro a cancelar a sua inscrição.
                if ($row['session_status'] == 'Cancelled') {  //estado da sessão, controlada pelo ginásio
                  echo 'Sessão cancelada pelo ginásio';
                } else if ($row['status'] == 'Cancelled') {   //estado da inscrição, controlado pelo membro
                  echo 'Cancelada por ti';
                } else if ($row['status'] == 'Completed') {
                  echo 'Concluída';
                } else {
                  // Estava ativa mas a data já passou (ainda ninguém a marcou como concluída)
                  echo 'Terminada';
                }
              ?>
            </td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
