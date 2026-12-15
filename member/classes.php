<?php
  // Página das aulas: mostra todas as aulas do ginásio, os treinadores de cada uma
  // e as próximas sessões (data, horário e lugares livres).

  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: csrfField() escreve o campo escondido com o token CSRF
  require_once('../includes/csrf.php');

  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/fitness_class.php');
  require_once('../database/class_session.php');
  require_once('../database/class_enrollment.php');

  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try {
    $classes = getAllClasses();

    // Para cada aula, juntamos os treinadores e as próximas sessões.
    // Usamos "$key => $class" (slides de PHP, p40) para poder acrescentar dados ao array $classes.
    foreach ($classes as $key => $class) {
      $classes[$key]['trainers'] = getTrainersByClass($class['class_id']);

      $sessions = getUpcomingSessionsByClass($class['class_id']);

      // Para cada sessão, calculamos os lugares livres e se o membro já está inscrito
      foreach ($sessions as $session_key => $session) {
        $active = countActiveEnrollments($session['session_id']);
        $sessions[$session_key]['free'] = $session['capacity'] - $active;
        $sessions[$session_key]['enrolled'] = isMemberEnrolled($member_id, $session['session_id']);
      }

      $classes[$key]['sessions'] = $sessions;
    }
  } catch (PDOException $e) {
    $error_msg = 'Não foi possível carregar as aulas. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: variáveis usadas pelo header.php
  $pageTitle = 'Aulas';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: mensagens guardadas na sessão (aparecem uma só vez)
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>Aulas</h1>
<p>Conhece as nossas aulas, os treinadores e os horários das próximas sessões.</p>

<?php if ($error_msg != null) { ?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else if (count($classes) == 0) { ?>

  <p>Ainda não existem aulas.</p>

<?php } else { ?>

  <?php foreach ($classes as $class) { ?>
    <article class="member-card">
      <h2><?php echo e($class['name']) ?></h2>
      <p><?php echo e($class['description']) ?></p>

      <!-- Treinadores da aula -->
      <?php if (count($class['trainers']) == 0) { ?>
        <p class="member-note">Ainda sem treinador atribuído.</p>
      <?php } else { ?>
        <p class="member-note">
          Treinadores:
          <?php foreach ($class['trainers'] as $trainer) { ?>
            <span class="member-tag"><?php echo e($trainer['name']) ?> (<?php echo e($trainer['specialization']) ?>)</span>
          <?php } ?>
        </p>
      <?php } ?>

      <!-- Próximas sessões da aula -->
      <?php if (count($class['sessions']) == 0) { ?>
        <p>Não há sessões agendadas para esta aula.</p>
      <?php } else { ?>
        <table class="member-table">
          <tr>
            <th>Data</th>
            <th>Hora</th>
            <th>Lugares livres</th>
            <th>Estado</th>
          </tr>
          <?php foreach ($class['sessions'] as $session) { ?>
            <tr>
              <td><?php echo e($session['date']) ?></td>
              <td><?php echo e($session['start_time']) ?> - <?php echo e($session['end_time']) ?></td>
              <td><?php echo e($session['free']) ?> de <?php echo e($session['capacity']) ?></td>
              <td>
                <?php if ($session['enrolled']) { ?>
                  <span class="member-ok">Estás inscrito</span>
                <?php } else if ($session['free'] <= 0) { ?>
                  <span class="member-full">Esgotada</span>
                <?php } else { ?>
                  <!-- Formulário POST com token CSRF (slides de Web Security): inscrever muda dados -->
                  <form action="action_enroll.php" method="post">
                    <?php csrfField(); ?>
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

<?php } ?>

<?php
  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
