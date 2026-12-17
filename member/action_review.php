<?php
  // Ação: guardar a avaliação de uma aula.
  // Recebe o formulário (POST) da página das avaliações, faz as verificações,
  // grava na base de dados e volta à página das avaliações com uma mensagem.
  // Segue o modelo do action_add_to_cart.php do exemplo web_security_sql_xss_csrf.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: verifyCsrf() faz o mesmo que o verify_csrf() do exemplo das aulas
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros podem avaliar
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/review.php');

  // O membro é sempre o utilizador com sessão iniciada (nunca um id enviado pelo formulário)
  $member_id = $_SESSION['user_id'];

  // A aula e a nota têm de ter chegado (o comentário é opcional)
  if (!isset($_POST['class_id']) || !isset($_POST['rating'])) {
    addMessage('error', 'Avaliação inválida.');
    redirect('/member/reviews.php');
  }
  $class_id = $_POST['class_id'];
  $rating = $_POST['rating'];

  // A nota tem de ser um só algarismo, de 1 a 5 (assim "4.5" ou "10" são recusados)
  if (strlen($rating) != 1 || $rating < 1 || $rating > 5) {
    addMessage('error', 'A nota tem de ser de 1 a 5.');
    redirect('/member/reviews.php');
  }

  // Comentário: se vier vazio, guardamos NULL (sem comentário); no máximo 500 caracteres
  $comment = null;
  if (isset($_POST['comment']) && strlen($_POST['comment']) > 0) {
    $comment = $_POST['comment'];
  }
  if ($comment != null && strlen($comment) > 500) {
    addMessage('error', 'O comentário pode ter no máximo 500 caracteres.');
    redirect('/member/reviews.php');
  }

  try {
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

    // 3. Gravar a avaliação
    insertClassReview($member_id, $class_id, $rating, $comment);
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível guardar a avaliação. Tente novamente.');
    redirect('/member/reviews.php');
  }

  addMessage('success', 'Avaliação guardada. Obrigado!');
  redirect('/member/reviews.php');
?>
