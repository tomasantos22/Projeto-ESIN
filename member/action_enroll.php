<?php
  // Ação: inscrever o membro numa sessão de uma aula.
  // Recebe o formulário (POST) do botão "Inscrever" da página das aulas,
  // faz as verificações, grava na base de dados e volta à página das aulas com uma mensagem.
  // Segue o modelo do action_add_to_cart.php do exemplo web_security_sql_xss_csrf.

  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: verifyCsrf() faz o mesmo que o verify_csrf() do exemplo das aulas
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO DO COLEGA: só membros podem inscrever-se
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO DO COLEGA: ligação à base de dados

  require_once('../database/class_session.php');
  require_once('../database/class_enrollment.php');

  // O membro é sempre o utilizador com sessão iniciada (nunca um id enviado pelo formulário),
  // assim ninguém consegue inscrever outra pessoa.
  $member_id = $_SESSION['user_id'];

  // Sessão escolhida no formulário (campo escondido session_id)
  if (!isset($_POST['session_id'])) {
    addMessage('error', 'Sessão inválida.');
    redirect('/member/classes.php');
  }
  $session_id = $_POST['session_id'];

  try {
    // 1. A sessão tem de existir, estar agendada e não ter passado
    $session = getOpenSessionById($session_id);
    if ($session == false) {
      addMessage('error', 'Esta sessão já não aceita inscrições.');
      redirect('/member/classes.php');
    }

    // 2. O membro não pode estar já inscrito
    $enrollment = getEnrollment($member_id, $session_id);
    if ($enrollment != false && $enrollment['status'] == 'Active') {
      addMessage('error', 'Já estás inscrito nesta sessão.');
      redirect('/member/classes.php');
    }

    // 3. Regra da capacidade: as inscrições ativas não podem passar a capacidade da sessão.
    //    (Esta regra era um trigger; como os triggers não foram dados, é verificada aqui em PHP.)
    if (countActiveEnrollments($session_id) >= $session['capacity']) {
      addMessage('error', 'Esta sessão está cheia.');
      redirect('/member/classes.php');
    }

    // 4. Gravar: se já existia uma inscrição cancelada, reativa-a; senão cria uma nova
    if ($enrollment != false) {
      reactivateEnrollment($member_id, $session_id);
    } else {
      insertEnrollment($member_id, $session_id);
    }
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível fazer a inscrição. Tente novamente.');
    redirect('/member/classes.php');
  }

  addMessage('success', 'Inscrição feita com sucesso!');
  redirect('/member/classes.php');
?>
