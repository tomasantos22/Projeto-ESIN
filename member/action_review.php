<?php
  // Ação: guardar a avaliação de uma aula, de um treino pessoal ou de uma consulta de nutrição.
  // Recebe o formulário (POST) da página das avaliações, faz as verificações,
  // grava na base de dados e volta à página das avaliações com uma mensagem.
  // O campo escondido diz o que se está a avaliar: class_id, personal_session_id ou consultation_id.
  // Segue o modelo do action_add_to_cart.php do exemplo web_security_sql_xss_csrf.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: verifyCsrf() faz o mesmo que o verify_csrf() do exemplo das aulas
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros podem avaliar
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/review.php'); // funções has...() para verificar e insert...Review() para gravar

  // O membro é sempre o utilizador com sessão iniciada (nunca um id enviado pelo formulário)
  $member_id = $_SESSION['user_id'];

  // A nota tem de ter chegado (o comentário é opcional)
  if (!isset($_POST['rating'])) {
    addMessage('error', 'Avaliação inválida.');
    redirect('/member/reviews.php');
  }
  $rating = $_POST['rating'];

  // A nota tem de ser um só algarismo, de 1 a 5 (assim "4.5" ou "10" são recusados)
  // A lista do formulário só tem 1 a 5, mas alguém pode alterar o pedido: por isso verificamos aqui.
  if (strlen($rating) != 1 || $rating < 1 || $rating > 5) {
    addMessage('error', 'A nota tem de ser de 1 a 5.');
    redirect('/member/reviews.php');
  }

  // Comentário: se vier vazio, guardamos NULL (sem comentário); no máximo 500 caracteres
  // O texto é guardado tal como foi escrito; a proteção contra XSS é feita ao mostrá-lo, com e().
  $comment = null;
  if (isset($_POST['comment']) && strlen($_POST['comment']) > 0) {
    $comment = $_POST['comment'];
  }
  if ($comment != null && strlen($comment) > 500) {
    addMessage('error', 'O comentário pode ter no máximo 500 caracteres.');
    redirect('/member/reviews.php');
  }

  // O nome do campo escondido que chegou decide qual dos três blocos corre
  try {
    if (isset($_POST['class_id'])) {
      // ---------- AVALIAR UMA AULA ----------
      $class_id = $_POST['class_id'];

      // 1. Regra da Entrega 1: só pode avaliar uma aula que frequentou (inscrição e sessão concluídas).
      //    (Esta regra era um trigger; como os triggers não foram dados, é verificada aqui em PHP.)
      if (!hasCompletedClass($member_id, $class_id)) {
        addMessage('error', 'Só podes avaliar uma aula que já frequentaste.');
        redirect('/member/reviews.php');
      }
      // 2. Cada membro só avalia cada aula uma vez (a tabela também tem UNIQUE (member, fitness_class))
      if (hasReviewedClass($member_id, $class_id)) {
        addMessage('error', 'Já avaliaste esta aula.');
        redirect('/member/reviews.php');
      }
      // 3. Gravar
      insertClassReview($member_id, $class_id, $rating, $comment);

    } else if (isset($_POST['personal_session_id'])) {
      // ---------- AVALIAR UM TREINO PESSOAL ----------
      // ADAPTAÇÃO AO CÓDIGO: regra acrescentada pelo colega (validateReviewRequiresPersonalTraining
      // no constrains.php), feita aqui com COUNT em vez de EXISTS, que não foi dado nas aulas.
      $session_id = $_POST['personal_session_id'];

      // 1. O treino tem de ser deste membro e estar concluído
      if (!hasCompletedPersonalSession($member_id, $session_id)) {
        addMessage('error', 'Só podes avaliar um treino pessoal teu que já esteja concluído.');
        redirect('/member/reviews.php');
      }
      // 2. Cada treino só é avaliado uma vez (a tabela também tem UNIQUE (member, personal_session))
      if (hasReviewedPersonalSession($member_id, $session_id)) {
        addMessage('error', 'Já avaliaste este treino.');
        redirect('/member/reviews.php');
      }
      // 3. Gravar
      insertPersonalSessionReview($member_id, $session_id, $rating, $comment);

    } else if (isset($_POST['consultation_id'])) {
      // ---------- AVALIAR UMA CONSULTA ----------
      // ADAPTAÇÃO AO CÓDIGO: regra acrescentada pelo colega (validateReviewRequiresConsultation
      // no constrains.php), feita aqui com COUNT em vez de EXISTS, que não foi dado nas aulas.
      $consultation_id = $_POST['consultation_id'];

      // 1. A consulta tem de ser deste membro e estar concluída
      if (!hasCompletedConsultation($member_id, $consultation_id)) {
        addMessage('error', 'Só podes avaliar uma consulta tua que já esteja concluída.');
        redirect('/member/reviews.php');
      }
      // 2. Cada consulta só é avaliada uma vez (a tabela também tem UNIQUE (member, consultation))
      if (hasReviewedConsultation($member_id, $consultation_id)) {
        addMessage('error', 'Já avaliaste esta consulta.');
        redirect('/member/reviews.php');
      }
      // 3. Gravar
      insertConsultationReview($member_id, $consultation_id, $rating, $comment);

    } else {
      // Não veio nenhum dos três campos: o pedido não veio do nosso formulário
      addMessage('error', 'Avaliação inválida.');
      redirect('/member/reviews.php');
    }
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível guardar a avaliação. Tente novamente.');
    redirect('/member/reviews.php');
  }

  // Impacto no site: sai de "Por avaliar", aparece em "As minhas avaliações" e conta para a média
  addMessage('success', 'Avaliação guardada. Obrigado!');
  redirect('/member/reviews.php');
?>
