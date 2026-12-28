<?php
  // Página dos nutricionistas: mostra o perfil de cada nutricionista do ginásio
  // (nome, especialização e biografia).
  // Chega-se aqui pelo botão "Nutricionistas" do painel. Serve para o membro escolher
  // com quem quer marcar uma consulta. Só mostra dados, por isso não tem token CSRF.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/nutritionist.php'); // getAllNutritionists

  $error_msg = null;
  try {
    // Ao contrário dos treinadores, os nutricionistas não dão aulas: basta uma lista
    $nutritionists = getAllNutritionists(); //Lista de todos os nutricionistas
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar os nutricionistas. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'Nutricionistas';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>Nutricionistas</h1>
<p>Conhece os nossos nutricionistas. Podes marcar uma consulta de nutrição com qualquer um deles.</p>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else if (count($nutritionists) == 0) { //Não houve erro, mas não há nutricionistas?>

  <p>Ainda não existem nutricionistas.</p>

<?php } else { //Se tudo estiver bem, mostra um cartão por nutricionista?>

  <?php foreach ($nutritionists as $nutritionist) { //Um cartão (member-card) por nutricionista?>
    <article class="member-card">
      <h2><?php echo e($nutritionist['name']) ?></h2>
      <p class="member-note">Especialização: <?php echo e($nutritionist['specialization']) ?></p>
      <p><?php echo e($nutritionist['biography']) ?></p>

      <!-- Ligação para a página de marcações, onde se marca a consulta -->
      <p><a href="bookings.php">Marcar consulta</a></p>
    </article>
  <?php } ?>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
