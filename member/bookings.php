<?php
  // Página das marcações: o membro marca treinos pessoais e consultas de nutrição
  // e vê (e pode cancelar) os que já tem marcados.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: csrfField() escreve o campo escondido com o token CSRF
  require_once('../includes/csrf.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/trainer.php');
  require_once('../database/nutritionist.php');
  require_once('../database/personal_training.php');
  require_once('../database/nutrition_consultation.php');

  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try {
    $trainers = getAllTrainers();             //Para a lista de escolha do formulário de treino
    $nutritionists = getAllNutritionists();   //Para a lista de escolha do formulário de consulta
    $personal_sessions = getUpcomingPersonalSessionsByMember($member_id); //Treinos já marcados
    $consultations = getUpcomingConsultationsByMember($member_id);        //Consultas já marcadas
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar as marcações. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'Treinos e consultas';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: mensagens guardadas na sessão (ex.: "Treino marcado com sucesso!")
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>Treinos e consultas</h1>
<p>Marca um treino pessoal ou uma consulta de nutrição e vê as tuas marcações.</p>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else { //Se tudo estiver bem, mostra os formulários e as tabelas?>

  <!-- Formulário para marcar um treino pessoal (POST com token CSRF, porque grava dados) -->
  <section class="member-section">
    <h2>Marcar treino pessoal</h2>
    <form class="member-form" action="action_book_training.php" method="post">
      <?php csrfField(); ?>
      <div>
        <label for="trainer">Treinador</label>
        <select id="trainer" name="trainer" required>
          <?php foreach ($trainers as $trainer) { //Uma opção por treinador: o valor enviado é o id?>
            <option value="<?php echo e($trainer['id']) ?>"><?php echo e($trainer['name']) ?> (<?php echo e($trainer['specialization']) ?>)</option>
          <?php } ?>
        </select>
      </div>
      <div>
        <label for="training_date">Data</label>
        <input type="date" id="training_date" name="date" required>
      </div>
      <div>
        <label for="training_start">Hora de início</label>
        <input type="time" id="training_start" name="start_time" required>
      </div>
      <div>
        <label for="training_end">Hora de fim</label>
        <input type="time" id="training_end" name="end_time" required>
      </div>
      <button class="member-button">Marcar treino</button>
    </form>
  </section>

  <!-- Formulário para marcar uma consulta de nutrição (igual ao do treino) -->
  <section class="member-section">
    <h2>Marcar consulta de nutrição</h2>
    <form class="member-form" action="action_book_consultation.php" method="post">
      <?php csrfField(); ?>
      <div>
        <label for="nutritionist">Nutricionista</label>
        <select id="nutritionist" name="nutritionist" required>
          <?php foreach ($nutritionists as $nutritionist) { ?>
            <option value="<?php echo e($nutritionist['id']) ?>"><?php echo e($nutritionist['name']) ?> (<?php echo e($nutritionist['specialization']) ?>)</option>
          <?php } ?>
        </select>
      </div>
      <div>
        <label for="consultation_date">Data</label>
        <input type="date" id="consultation_date" name="date" required>
      </div>
      <div>
        <label for="consultation_start">Hora de início</label>
        <input type="time" id="consultation_start" name="start_time" required>
      </div>
      <div>
        <label for="consultation_end">Hora de fim</label>
        <input type="time" id="consultation_end" name="end_time" required>
      </div>
      <button class="member-button">Marcar consulta</button>
    </form>
  </section>

  <!-- Treinos já marcados, com botão para cancelar -->
  <section class="member-section">
    <h2>Os meus próximos treinos</h2>
    <?php if (count($personal_sessions) == 0) { //Se não houver treinos marcados?>
      <p>Não tens treinos pessoais marcados.</p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Treinador</th>
          <th>Data</th>
          <th>Hora</th>
          <th></th>
        </tr>
        <?php foreach ($personal_sessions as $row) { ?>
          <tr>
            <td><?php echo e($row['trainer_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
            <td>
              <form action="action_cancel_training.php" method="post">
                <?php csrfField(); ?>
                <input type="hidden" name="session_id" value="<?php echo e($row['personal_session_id']) ?>">
                <button class="member-button-danger">Cancelar</button>
              </form>
            </td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

  <!-- Consultas já marcadas, com botão para cancelar -->
  <section class="member-section">
    <h2>As minhas próximas consultas</h2>
    <?php if (count($consultations) == 0) { //Se não houver consultas marcadas?>
      <p>Não tens consultas marcadas.</p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Nutricionista</th>
          <th>Data</th>
          <th>Hora</th>
          <th></th>
        </tr>
        <?php foreach ($consultations as $row) { ?>
          <tr>
            <td><?php echo e($row['nutritionist_name']) ?></td>
            <td><?php echo e($row['date']) ?></td>
            <td><?php echo e($row['start_time']) ?> - <?php echo e($row['end_time']) ?></td>
            <td>
              <form action="action_cancel_consultation.php" method="post">
                <?php csrfField(); ?>
                <input type="hidden" name="consultation_id" value="<?php echo e($row['consultation_id']) ?>">
                <button class="member-button-danger">Cancelar</button>
              </form>
            </td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

<?php } ?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
