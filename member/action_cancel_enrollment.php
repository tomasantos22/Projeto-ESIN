<?php
  // Ação: cancelar uma inscrição do membro numa sessão.
  // Recebe o formulário (POST) do botão "Cancelar" da página "As minhas inscrições".
  // Segue o modelo do action_remove_from_cart.php do exemplo web_security_sql_xss_csrf.
  // Não mostra HTML: faz as verificações, cancela e volta a "As minhas inscrições" com uma mensagem.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage(), redirect() e verifyCsrf()
  require_once('../includes/auth.php');
  require_once('../includes/csrf.php');

  requireRole('member'); // só membros
  verifyCsrf(); // proteção CSRF: outro site não consegue cancelar as inscrições do membro

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/class_session.php');    // getOpenSessionById
  require_once('../database/class_enrollment.php'); // isMemberEnrolled, cancelEnrollment

  // Só se pode cancelar uma inscrição do próprio membro com sessão iniciada
  $member_id = $_SESSION['user_id'];

  // Sessão enviada pelo campo escondido do formulário
  if (!isset($_POST['session_id'])) {
    addMessage('error', 'Sessão inválida.');
    redirect('/member/enrollments.php');
  }
  $session_id = $_POST['session_id'];

  try {
    // Só se cancelam inscrições em sessões que ainda não aconteceram
    if (getOpenSessionById($session_id) == false) {
      addMessage('error', 'Esta inscrição já não pode ser cancelada.');
      redirect('/member/enrollments.php');
    }

    // O membro tem de ter uma inscrição ativa nesta sessão
    // (assim, mudar o id à mão no formulário não cancela nada de outra pessoa)
    if (!isMemberEnrolled($member_id, $session_id)) {
      addMessage('error', 'Não tens uma inscrição ativa nesta sessão.');
      redirect('/member/enrollments.php');
    }

    // A inscrição não é apagada: muda para 'Cancelled' e passa para o histórico
    cancelEnrollment($member_id, $session_id);
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível cancelar a inscrição. Tente novamente.');
    redirect('/member/enrollments.php');
  }

  // Impacto no site: a sessão volta a ter mais um lugar livre na página das aulas
  addMessage('success', 'Inscrição cancelada. O teu lugar ficou livre para outro membro.');
  redirect('/member/enrollments.php');
?>
