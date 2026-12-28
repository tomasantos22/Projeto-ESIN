<?php
  // Página dos treinadores: mostra o perfil de cada treinador do ginásio
  // (nome, especialização, biografia e as aulas que dá).
  // Chega-se aqui pelo botão "Treinadores" do painel. Serve para o membro escolher
  // com quem quer marcar um treino pessoal. Só mostra dados, por isso não tem token CSRF.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/trainer.php');       // getAllTrainers
  require_once('../database/fitness_class.php'); // getClassesByTrainer

  $error_msg = null;
  try {
    $trainers = getAllTrainers(); //Lista de todos os treinadores

    // Para cada treinador, juntamos as aulas que ele dá.
    // Usamos "$key => $trainer" para poder acrescentar dados ao array $trainers.
    foreach ($trainers as $key => $trainer) {
      $trainers[$key]['classes'] = getClassesByTrainer($trainer['id']);
    }
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar os treinadores. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'Treinadores';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>Treinadores</h1>
<p>Conhece a nossa equipa de treinadores. Podes marcar um treino pessoal com qualquer um deles.</p>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else if (count($trainers) == 0) { //Não houve erro, mas não há treinadores?>

  <p>Ainda não existem treinadores.</p>

<?php } else { //Se tudo estiver bem, mostra um cartão por treinador?>

  <?php foreach ($trainers as $trainer) { //Um cartão (member-card) por treinador?>
    <article class="member-card">
      <h2><?php echo e($trainer['name']) ?></h2>
      <!-- member-note (CSS): texto mais pequeno e cinzento, para informação secundária -->
      <p class="member-note">Especialização: <?php echo e($trainer['specialization']) ?></p>
      <p><?php echo e($trainer['biography']) ?></p>

      <!-- Aulas que o treinador dá -->
      <?php if (count($trainer['classes']) == 0) { //Se não der nenhuma aula?>
        <p class="member-note">Não dá aulas de grupo de momento.</p>
      <?php } else { ?>
        <p class="member-note">
          Aulas:
          <?php foreach ($trainer['classes'] as $class) { //Uma etiqueta (member-tag) por aula?>
            <span class="member-tag"><?php echo e($class['name']) ?></span>
          <?php } ?>
        </p>
      <?php } ?>

      <!-- Ligação para a página de marcações, onde se marca o treino pessoal -->
      <p><a href="bookings.php">Marcar treino pessoal</a></p>
    </article>
  <?php } ?>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
