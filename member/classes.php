<?php
  // Página das aulas: mostra todas as aulas do ginásio, os treinadores de cada uma
  // e as próximas sessões (data, horário e lugares livres).
  // Chega-se aqui pelo botão "Aulas" do painel. É a única página onde o membro se inscreve:
  // o botão "Inscrever" envia para action_enroll.php, que depois volta a esta página com uma mensagem.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: csrfField() escreve o campo escondido com o token CSRF
  require_once('../includes/csrf.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/fitness_class.php');    // getAllClasses, getTrainersByClass
  require_once('../database/class_session.php');    // getUpcomingSessionsByClass, countActiveEnrollments
  require_once('../database/class_enrollment.php'); // isMemberEnrolled

  // Id do membro com sessão iniciada (para saber em que sessões ele já está inscrito)
  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try {
    $classes = getAllClasses();

    // Para cada aula, juntamos os treinadores e as próximas sessões.
    // Usamos "$key => $class" para poder acrescentar dados ao array $classes.
    // Assim o HTML mais abaixo só tem de percorrer um array já com tudo pronto.
    foreach ($classes as $key => $class) {
      $classes[$key]['trainers'] = getTrainersByClass($class['class_id']); //Vamos buscar os treinadores e guardámos dentro da própria aula

      $sessions = getUpcomingSessionsByClass($class['class_id']); //Vamos buscar as próximas sessões

      // Para cada sessão, calculamos os lugares livres e se o membro já está inscrito
      foreach ($sessions as $session_key => $session) {
        $active = countActiveEnrollments($session['session_id']); //Para cada sessão, contamos as inscrições ativas
        $sessions[$session_key]['free'] = $session['capacity'] - $active;  //Calcular os lugares livres(capacidade-ativos)
        $sessions[$session_key]['enrolled'] = isMemberEnrolled($member_id, $session['session_id']); //Se o menbro já estiver inscrito
      }

      $classes[$key]['sessions'] = $sessions;  //Acresceta a lista de sessões a cada aula
    }
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar as aulas. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'Aulas';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: mensagens guardadas na sessão (aparecem uma só vez). Inscrição com sucesso ou sessão cheia
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p> <?php //Uma seta para voltar ao painel ?>
<h1>Aulas</h1>
<p>Conhece as nossas aulas, os treinadores e os horários das próximas sessões.</p>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else if (count($classes) == 0) { //Não houve erro, mas não há aulas?>

  <p>Ainda não existem aulas.</p>

<?php } else { //Se tudo estiver bem, mostra as aulas?>

  <?php foreach ($classes as $class) { //Para cada aula um cartão com o name e a descrição?>
    <!-- member-card (CSS): caixa um pouco mais clara, com o nome da aula a verde -->
    <article class="member-card">
      <h2><?php echo e($class['name']) ?></h2>
      <p><?php echo e($class['description']) ?></p>

      <!-- Treinadores da aula -->
      <?php if (count($class['trainers']) == 0) { //Se não tiver treinadores?>
        <p class="member-note">Ainda sem treinador atribuído.</p>
      <?php } else { ?>
        <p class="member-note">
          Treinadores:
          <?php foreach ($class['trainers'] as $trainer) { //Uma etiqueta (member-tag) por treinador?>
            <span class="member-tag"><?php echo e($trainer['name']) ?> (<?php echo e($trainer['specialization']) //Se houver treinador, o seu nome e a sua especialização?>)</span>
          <?php } ?>
        </p>
      <?php } ?>

      <!-- Próximas sessões da aula -->
      <?php if (count($class['sessions']) == 0) { //Se a aula não tiver sessões agendadas?>
        <p>Não há sessões agendadas para esta aula.</p>
      <?php } else { ?>
        <table class="member-table">
          <tr>
            <th>Data</th>
            <th>Hora</th>
            <th>Lugares livres</th>
            <th>Estado</th>
          </tr>
          <?php foreach ($class['sessions'] as $session) { //Uma linha por sessão?>
            <tr>
              <td><?php echo e($session['date']) ?></td>
              <td><?php echo e($session['start_time']) ?> - <?php echo e($session['end_time']) ?></td>
              <!-- Ex.: "7 de 8" = 7 lugares livres numa sessão com capacidade 8 -->
              <td><?php echo e($session['free']) ?> de <?php echo e($session['capacity']) ?></td>
              <td>
                <?php if ($session['enrolled']) { //Já está inscrito?>
                  <span class="member-ok">Estás inscrito</span>
                <?php } else if ($session['free'] <= 0) { //Sessão esgotada?>
                  <!-- Sem botão: não se pode inscrever numa sessão cheia (a ação também o verifica) -->
                  <span class="member-full">Esgotada</span>
                <?php } else { //Noutros casos aparece o botão de inscrever?>
                  <!-- Formulário POST com token CSRF, inscrever muda dados -->
                  <form action="action_enroll.php" method="post">
                    <?php csrfField(); //campo escondido com o token, para proteção. Depois a sessão disponível e o botão para inscrever?>
                    <input type="hidden" name="session_id" value="<?php echo e($session['session_id']) ?>">
                    <button class="member-button">Inscrever</button>
                  </form>
                <?php } ?>
              </td>
            </tr>
          <?php } ?>
        </table>
      <?php } ?>
    </article>
  <?php } ?>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
