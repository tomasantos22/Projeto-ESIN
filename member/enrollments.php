<?php
  // Página "As minhas inscrições": mostra as próximas inscrições do membro (com botão para cancelar)
  // e o histórico das inscrições antigas ou canceladas.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, ligação, e() e csrfField()
  require_once('../includes/auth.php');
  require_once('../includes/csrf.php'); //Por causa dos botões de cancelar

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/class_enrollment.php');

  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try { //Vai buscar as próximas e as antigas inscrições, se der erro apresenta a mensagem
    $upcoming = getUpcomingEnrollmentsByMember($member_id);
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
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p> 
<h1>As minhas inscrições</h1>

<?php if ($error_msg != null) { //Se der erro, mostra a respetiva mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else { //Se não der erro, mostra as duas tabelas?>

  <section class="member-section">
    <h2>Próximas sessões</h2>
    <?php if (count($upcoming) == 0) { ?>
      <p>Não tens inscrições em sessões futuras. <a href="classes.php">Ver aulas e inscrever-me</a></p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Aula</th>
          <th>Data</th>
          <th>Hora</th>
          <th>Inscrito em</th>
          <th></th>
        </tr>
        <?php foreach ($upcoming as $row) { ?>
          <tr>
            <td><?php echo e($row['class_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
            <td><?php echo e($row['enrollment_date']) ?></td>
            <td>
              <!-- Formulário POST com token CSRF: cancelar muda dados, por isso não pode ser um link (GET) -->
              <form action="action_cancel_enrollment.php" method="post">
                <?php csrfField(); ?>
                <input type="hidden" name="session_id" value="<?php echo e($row['session_id']) ?>">
                <button class="member-button-danger">Cancelar</button>
              </form>
            </td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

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
        <?php foreach ($past as $row) { ?>
          <tr>
            <td><?php echo e($row['class_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
            <td>
              <?php
                // Traduz o estado guardado na base de dados (em inglês) para português
                if ($row['session_status'] == 'Cancelled') {  //estado da sessão, controlada pelo ginásio
                  echo 'Sessão cancelada pelo ginásio';
                } else if ($row['status'] == 'Cancelled') {   //estado da inscrição, controlado pelo membro
                  echo 'Cancelada por ti';
                } else if ($row['status'] == 'Completed') {
                  echo 'Concluída';
                } else {
                  echo 'Terminada';
                }
              ?>
            </td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

<?php } ?>

<?php
  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
