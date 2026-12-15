<?php
  // Ação: cancelar uma inscrição do membro numa sessão.
  // Recebe o formulário (POST) do botão "Cancelar" da página "As minhas inscrições".
  // Segue o modelo do action_remove_from_cart.php do exemplo web_security_sql_xss_csrf.

  // ADAPTAÇÃO AO CÓDIGO DO COLEGA: sessão, papéis, addMessage(), redirect() e verifyCsrf()
  require_once('../includes/auth.php');
  require_once('../includes/csrf.php');

  requireRole('member');
  verifyCsrf(); // proteção CSRF

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO DO COLEGA: ligação à base de dados

  require_once('../database/class_session.php');
  require_once('../database/class_enrollment.php');

  // Só se pode cancelar uma inscrição do próprio membro com sessão iniciada
  $member_id = $_SESSION['user_id'];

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
    if (!isMemberEnrolled($member_id, $session_id)) {
      addMessage('error', 'Não tens uma inscrição ativa nesta sessão.');
      redirect('/member/enrollments.php');
    }

    cancelEnrollment($member_id, $session_id);
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível cancelar a inscrição. Tente novamente.');
    redirect('/member/enrollments.php');
  }

  addMessage('success', 'Inscrição cancelada. O teu lugar ficou livre para outro membro.');
  redirect('/member/enrollments.php');
?>
