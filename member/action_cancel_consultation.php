<?php
  // Ação: cancelar uma consulta de nutrição do membro.
  // Funciona como o action_cancel_training.php, mas para as consultas.
  // Recebe o botão "Cancelar" da tabela "As minhas próximas consultas" e volta lá com uma mensagem.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/nutrition_consultation.php'); // getUpcomingConsultation, cancelConsultation

  // O membro com sessão iniciada: é com este id que se confirma que a consulta é mesmo dele
  $member_id = $_SESSION['user_id'];

  // Consulta escolhida (campo escondido consultation_id)
  if (!isset($_POST['consultation_id'])) {
    addMessage('error', 'Consulta inválida.');
    redirect('/member/bookings.php');
  }
  $consultation_id = $_POST['consultation_id'];

  try {
    // A consulta tem de ser deste membro, estar agendada e ainda não ter passado
    // Assim ninguém consegue cancelar a consulta de outra pessoa.
    if (getUpcomingConsultation($consultation_id, $member_id) == false) {
      addMessage('error', 'Esta consulta já não pode ser cancelada.');
      redirect('/member/bookings.php');
    }

    cancelConsultation($consultation_id); //Muda o estado para 'Cancelled'
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível cancelar a consulta. Tente novamente.');
    redirect('/member/bookings.php');
  }

  // Impacto no site: a consulta sai da tabela e esse horário fica livre para o nutricionista
  addMessage('success', 'Consulta cancelada.');
  redirect('/member/bookings.php');
?>
