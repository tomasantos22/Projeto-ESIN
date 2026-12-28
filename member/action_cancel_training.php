<?php
  // Ação: cancelar um treino pessoal do membro.
  // Recebe o botão "Cancelar" da página de marcações e volta para lá com uma mensagem.
  // Segue o modelo do action_remove_from_cart.php do exemplo web_security_sql_xss_csrf.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/personal_training.php'); // getUpcomingPersonalSession, cancelPersonalSession

  // O membro com sessão iniciada: é com este id que se confirma que o treino é mesmo dele
  $member_id = $_SESSION['user_id'];

  // Treino escolhido (campo escondido session_id)
  if (!isset($_POST['session_id'])) {
    addMessage('error', 'Treino inválido.');
    redirect('/member/bookings.php');
  }
  $session_id = $_POST['session_id'];

  try {
    // O treino tem de ser deste membro, estar agendado e ainda não ter passado.
    // Assim ninguém consegue cancelar o treino de outra pessoa.
    if (getUpcomingPersonalSession($session_id, $member_id) == false) {
      addMessage('error', 'Este treino já não pode ser cancelado.');
      redirect('/member/bookings.php');
    }

    cancelPersonalSession($session_id); //Muda o estado para 'Cancelled'
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível cancelar o treino. Tente novamente.');
    redirect('/member/bookings.php');
  }

  // Impacto no site: o treino sai da tabela e esse horário fica livre para o treinador
  addMessage('success', 'Treino cancelado.');
  redirect('/member/bookings.php');
?>
