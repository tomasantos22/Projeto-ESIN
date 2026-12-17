<?php
  // Página das avaliações: o membro avalia as aulas que já frequentou (nota de 1 a 5 e comentário),
  // vê as suas avaliações e vê a média e os comentários de cada aula.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: csrfField() escreve o campo escondido com o token CSRF
  require_once('../includes/csrf.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/fitness_class.php');
  require_once('../database/review.php');

  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try {
    // 1. Aulas que o membro pode avaliar: as que já frequentou e ainda não avaliou
    $to_review = array();
    foreach (getCompletedClassesByMember($member_id) as $class) {
      if (!hasReviewedClass($member_id, $class['class_id'])) {
        $to_review[] = $class; //Acrescenta a aula ao fim da lista
      }
    }

    // 2. Avaliações já feitas pelo membro
    $my_reviews = getClassReviewsByMember($member_id);

    // 3. Para cada aula, juntamos o resumo (número de avaliações e média) e os comentários.
    //    Usamos "$key => $class" para poder acrescentar dados ao array $classes.
    $classes = getAllClasses();
    foreach ($classes as $key => $class) {
      $classes[$key]['summary'] = getClassRatingSummary($class['class_id']);
      $classes[$key]['reviews'] = getReviewsByClass($class['class_id']);
    }
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar as avaliações. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'Avaliações';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: mensagens guardadas na sessão (ex.: "Avaliação guardada. Obrigado!")
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>Avaliações</h1>
<p>Avalia as aulas que já frequentaste e vê o que os outros membros acharam.</p>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else { //Se tudo estiver bem, mostra as três secções?>

  <!-- 1. Avaliar uma aula: um formulário por cada aula que ainda pode ser avaliada -->
  <section class="member-section">
    <h2>Avaliar uma aula</h2>
    <?php if (count($to_review) == 0) { //Não há aulas por avaliar?>
      <p>Não tens aulas por avaliar. Só podes avaliar uma aula depois de a frequentares, e só uma vez.</p>
    <?php } else { ?>
      <?php foreach ($to_review as $class) { ?>
        <article class="member-card">
          <h2><?php echo e($class['name']) ?></h2>
          <!-- Formulário POST com token CSRF, porque grava dados -->
          <form class="member-form" action="action_review.php" method="post">
            <?php csrfField(); ?>
            <input type="hidden" name="class_id" value="<?php echo e($class['class_id']) ?>">
            <div>
              <label for="rating_<?php echo e($class['class_id']) ?>">Nota</label>
              <select id="rating_<?php echo e($class['class_id']) ?>" name="rating" required>
                <option value="5">5 - Excelente</option>
                <option value="4">4 - Muito boa</option>
                <option value="3">3 - Boa</option>
                <option value="2">2 - Fraca</option>
                <option value="1">1 - Má</option>
              </select>
            </div>
            <div>
              <label for="comment_<?php echo e($class['class_id']) ?>">Comentário (opcional)</label>
              <textarea id="comment_<?php echo e($class['class_id']) ?>" name="comment" rows="3"></textarea>
            </div>
            <button class="member-button">Enviar avaliação</button>
          </form>
        </article>
      <?php } ?>
    <?php } ?>
  </section>

  <!-- 2. As avaliações que o membro já fez -->
  <section class="member-section">
    <h2>As minhas avaliações</h2>
    <?php if (count($my_reviews) == 0) { ?>
      <p>Ainda não fizeste nenhuma avaliação.</p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>Aula</th>
          <th>Nota</th>
          <th>Comentário</th>
          <th>Data</th>
        </tr>
        <?php foreach ($my_reviews as $review) { ?>
          <tr>
            <td><?php echo e($review['class_name']) ?></td>
            <td><?php echo e($review['rating']) ?> / 5</td>
            <td>
              <?php if ($review['comment'] == null) { //O comentário é opcional?>
                <span class="member-note">Sem comentário</span>
              <?php } else { ?>
                <?php echo e($review['comment']) ?>
              <?php } ?>
            </td>
            <td><?php echo e($review['date']) ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

  <!-- 3. Média e comentários de cada aula -->
  <section class="member-section">
    <h2>O que os membros acham das aulas</h2>
    <?php foreach ($classes as $class) { ?>
      <article class="member-card">
        <h2><?php echo e($class['name']) ?></h2>
        <?php if ($class['summary']['total'] == 0) { //Ninguém avaliou esta aula?>
          <p class="member-note">Ainda sem avaliações.</p>
        <?php } else { ?>
          <!-- A função devolve a média vezes 10 (ex.: 45), por isso dividimos por 10 (4.5) -->
          <p>
            <span class="member-tag">Média: <?php echo e($class['summary']['average_x10'] / 10) ?> / 5</span>
            <span class="member-note"><?php echo e($class['summary']['total']) ?> avaliação(ões)</span>
          </p>
          <?php foreach ($class['reviews'] as $review) { //Uma linha por avaliação?>
            <p>
              <b><?php echo e($review['name']) ?></b> (<?php echo e($review['rating']) ?>/5):
              <?php if ($review['comment'] == null) { ?>
                <span class="member-note">sem comentário</span>
              <?php } else { ?>
                <?php echo e($review['comment']) ?>
              <?php } ?>
            </p>
          <?php } ?>
        <?php } ?>
      </article>
    <?php } ?>
  </section>

<?php } ?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
