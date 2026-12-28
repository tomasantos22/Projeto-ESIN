<?php
  // Página das avaliações: o membro avalia as aulas, os treinos pessoais e as consultas de nutrição
  // que já frequentou (nota de 1 a 5 e comentário), vê as suas avaliações
  // e vê a média e os comentários de cada aula, treinador e nutricionista.
  // Chega-se aqui pelo botão "Avaliações" do painel. O botão "Enviar avaliação" envia para
  // action_review.php, que grava a avaliação e volta a esta página com uma mensagem.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: csrfField() escreve o campo escondido com o token CSRF
  require_once('../includes/csrf.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/fitness_class.php'); // getAllClasses
  require_once('../database/trainer.php');       // getAllTrainers
  require_once('../database/nutritionist.php');  // getAllNutritionists
  require_once('../database/review.php');        // todas as funções das avaliações

  // Id do membro com sessão iniciada: decide o que ele pode avaliar e quais são as avaliações dele
  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try {
    // 1. O que o membro pode avaliar: o que já frequentou e ainda não avaliou.
    //    Juntamos tudo numa só lista ($to_review). Cada elemento tem o título do formulário,
    //    o nome do campo escondido (diz à ação se é uma aula, um treino ou uma consulta) e o id.
    //    O ponto (.) junta textos: 'Aula: ' . 'Yoga' dá 'Aula: Yoga'.
    //    Impacto no site: cada elemento desta lista vira um formulário em "Por avaliar".
    $to_review = array();
    foreach (getCompletedClassesByMember($member_id) as $class) {
      if (!hasReviewedClass($member_id, $class['class_id'])) {
        $to_review[] = array(
          'title' => 'Aula: ' . $class['name'],
          'field' => 'class_id',
          'value' => $class['class_id']
        );
      }
    }
    foreach (getCompletedPersonalSessionsByMember($member_id) as $session) {
      if (!hasReviewedPersonalSession($member_id, $session['personal_session_id'])) {
        $to_review[] = array(
          'title' => 'Treino pessoal de ' . $session['date'] . ' com ' . $session['trainer_name'],
          'field' => 'personal_session_id',
          'value' => $session['personal_session_id']
        );
      }
    }
    foreach (getCompletedConsultationsByMember($member_id) as $consultation) {
      if (!hasReviewedConsultation($member_id, $consultation['consultation_id'])) {
        $to_review[] = array(
          'title' => 'Consulta de ' . $consultation['date'] . ' com ' . $consultation['nutritionist_name'],
          'field' => 'consultation_id',
          'value' => $consultation['consultation_id']
        );
      }
    }

    // 2. Avaliações já feitas pelo membro (uma lista por tipo; aparecem todas na mesma tabela)
    $my_class_reviews = getClassReviewsByMember($member_id);
    $my_session_reviews = getPersonalSessionReviewsByMember($member_id);
    $my_consultation_reviews = getConsultationReviewsByMember($member_id);

    // 3. Para cada aula, treinador e nutricionista, juntamos o resumo (número e média) e os comentários.
    //    Usamos "$key => ..." para poder acrescentar dados ao próprio array.
    $classes = getAllClasses();
    foreach ($classes as $key => $class) {
      $classes[$key]['summary'] = getClassRatingSummary($class['class_id']);
      $classes[$key]['reviews'] = getReviewsByClass($class['class_id']);
    }
    $trainers = getAllTrainers();
    foreach ($trainers as $key => $trainer) {
      $trainers[$key]['summary'] = getTrainerRatingSummary($trainer['id']);
      $trainers[$key]['reviews'] = getReviewsByTrainer($trainer['id']);
    }
    $nutritionists = getAllNutritionists();
    foreach ($nutritionists as $key => $nutritionist) {
      $nutritionists[$key]['summary'] = getNutritionistRatingSummary($nutritionist['id']);
      $nutritionists[$key]['reviews'] = getReviewsByNutritionist($nutritionist['id']);
    }
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar as avaliações. Tente novamente mais tarde.';
  }

  // Junta numa só lista tudo o que aparece na secção "O que os membros acham":
  // cada grupo tem um título e a lista de aulas, treinadores ou nutricionistas.
  // Assim o HTML usa o mesmo cartão para os três grupos, em vez de o repetir três vezes.
  // (Só se faz se não houve erro, porque com erro as listas não existem.)
  if ($error_msg == null) {
    $groups = array(
      array('title' => 'Aulas', 'items' => $classes),
      array('title' => 'Treinadores (treinos pessoais)', 'items' => $trainers),
      array('title' => 'Nutricionistas (consultas)', 'items' => $nutritionists)
    );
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
<p>Avalia as aulas, os treinos e as consultas que já fizeste e vê o que os outros membros acharam.</p>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else { //Se tudo estiver bem, mostra as três secções?>

  <!-- 1. Avaliar: um formulário por cada aula, treino ou consulta que ainda pode ser avaliado -->
  <section class="member-section">
    <h2>Por avaliar</h2>
    <?php if (count($to_review) == 0) { //Não há nada por avaliar?>
      <p>Não tens nada por avaliar. Só podes avaliar uma aula, um treino ou uma consulta depois de os fazeres, e só uma vez.</p>
    <?php } else { ?>
      <?php foreach ($to_review as $key => $item) { //O mesmo formulário para aulas, treinos e consultas?>
        <article class="member-card">
          <h2><?php echo e($item['title']) ?></h2>
          <!-- Formulário POST com token CSRF, porque grava dados -->
          <form class="member-form" action="action_review.php" method="post">
            <?php csrfField(); ?>
            <!-- O nome do campo (class_id, personal_session_id ou consultation_id) diz à ação o que se está a avaliar -->
            <input type="hidden" name="<?php echo e($item['field']) ?>" value="<?php echo e($item['value']) ?>">
            <div>
              <!-- $key (posição na lista) dá um id diferente a cada formulário, para o "for" da label -->
              <label for="rating_<?php echo e($key) ?>">Nota</label>
              <select id="rating_<?php echo e($key) ?>" name="rating" required>
                <option value="5">5 - Excelente</option>
                <option value="4">4 - Muito boa</option>
                <option value="3">3 - Boa</option>
                <option value="2">2 - Fraca</option>
                <option value="1">1 - Má</option>
              </select>
            </div>
            <div>
              <label for="comment_<?php echo e($key) ?>">Comentário (opcional)</label>
              <textarea id="comment_<?php echo e($key) ?>" name="comment" rows="3"></textarea>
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
    <?php if (count($my_class_reviews) == 0 && count($my_session_reviews) == 0 && count($my_consultation_reviews) == 0) { //As três listas vazias: ainda não avaliou nada?>
      <p>Ainda não fizeste nenhuma avaliação.</p>
    <?php } else { ?>
      <table class="member-table">
        <tr>
          <th>O quê</th>
          <th>Nota</th>
          <th>Comentário</th>
          <th>Data</th>
        </tr>
        <!-- As três listas vão para a mesma tabela: primeiro as aulas, depois os treinos, depois as consultas.
             Se o comentário estiver vazio (NULL na base de dados), aparece "Sem comentário" em cinzento. -->
        <?php foreach ($my_class_reviews as $review) { //Avaliações de aulas?>
          <tr>
            <td>Aula: <?php echo e($review['class_name']) ?></td>
            <td><?php echo e($review['rating']) ?> / 5</td>
            <td><?php if ($review['comment'] == null) { ?><span class="member-note">Sem comentário</span><?php } else { echo e($review['comment']); } ?></td>
            <td><?php echo e($review['date']) ?></td>
          </tr>
        <?php } ?>
        <?php foreach ($my_session_reviews as $review) { //Avaliações de treinos pessoais?>
          <tr>
            <td>Treino de <?php echo e($review['session_date']) ?> com <?php echo e($review['trainer_name']) ?></td>
            <td><?php echo e($review['rating']) ?> / 5</td>
            <td><?php if ($review['comment'] == null) { ?><span class="member-note">Sem comentário</span><?php } else { echo e($review['comment']); } ?></td>
            <td><?php echo e($review['date']) ?></td>
          </tr>
        <?php } ?>
        <?php foreach ($my_consultation_reviews as $review) { //Avaliações de consultas?>
          <tr>
            <td>Consulta de <?php echo e($review['consultation_date']) ?> com <?php echo e($review['nutritionist_name']) ?></td>
            <td><?php echo e($review['rating']) ?> / 5</td>
            <td><?php if ($review['comment'] == null) { ?><span class="member-note">Sem comentário</span><?php } else { echo e($review['comment']); } ?></td>
            <td><?php echo e($review['date']) ?></td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>
  </section>

  <!-- 3. Média e comentários de cada aula, treinador e nutricionista -->
  <section class="member-section">
    <h2>O que os membros acham</h2>
    <?php foreach ($groups as $group) { //Três grupos: aulas, treinadores, nutricionistas?>
      <h3><?php echo e($group['title']) ?></h3>
      <?php foreach ($group['items'] as $item) { //Um cartão por aula, treinador ou nutricionista?>
        <article class="member-card">
          <h2><?php echo e($item['name']) ?></h2>
          <?php if ($item['summary']['total'] == 0) { //Ninguém avaliou?>
            <p class="member-note">Ainda sem avaliações.</p>
          <?php } else { ?>
            <!-- A função devolve a média vezes 10 (ex.: 45), por isso dividimos por 10 (4.5) -->
            <p>
              <span class="member-tag">Média: <?php echo e($item['summary']['average_x10'] / 10) ?> / 5</span>
              <span class="member-note"><?php echo e($item['summary']['total']) ?> avaliação(ões)</span>
            </p>
            <?php foreach ($item['reviews'] as $review) { //Uma linha por avaliação?>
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
    <?php } ?>
  </section>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
