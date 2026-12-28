<?php
  // Ação: marcar uma consulta de nutrição.
  // Funciona como o action_book_training.php, mas para as consultas.
  // Recebe o formulário "Marcar consulta de nutrição" da página de marcações e volta lá com uma mensagem.
  // As verificações são feitas por ordem: se uma falhar, nada é gravado.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: verifyCsrf() faz o mesmo que o verify_csrf() do exemplo das aulas
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros podem marcar consultas
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/nutritionist.php');           // getNutritionistById
  require_once('../database/personal_training.php');      // countMemberPersonalOverlaps
  require_once('../database/nutrition_consultation.php'); // countConsultationOverlaps, insertConsultation
  require_once('../database/schedule.php');               // isValidBookingTime

  // O membro é sempre o utilizador com sessão iniciada (nunca um id enviado pelo formulário)
  $member_id = $_SESSION['user_id'];

  // Os quatro campos do formulário têm de ter chegado
  // (o "required" do HTML pode ser contornado, por isso voltamos a verificar aqui no servidor)
  if (!isset($_POST['nutritionist']) || !isset($_POST['date']) || !isset($_POST['start_time']) || !isset($_POST['end_time'])) {
    addMessage('error', 'Preenche todos os campos.');
    redirect('/member/bookings.php');
  }
  $nutritionist_id = $_POST['nutritionist'];
  $date = $_POST['date'];
  $start = $_POST['start_time'];
  $end = $_POST['end_time'];

  // "AAAA-MM-DD" tem 10 caracteres e "HH:MM" tem 5 (o formato das caixas de data e hora)
  if (strlen($date) != 10 || strlen($start) != 5 || strlen($end) != 5) {
    addMessage('error', 'Data ou hora inválida.');
    redirect('/member/bookings.php');
  }

  try {
    // 1. O nutricionista escolhido tem de existir
    if (getNutritionistById($nutritionist_id) == false) {
      addMessage('error', 'Nutricionista inválido.');
      redirect('/member/bookings.php');
    }

    // 2. A data tem de ser de hoje em diante e o fim tem de ser depois do início
    if (!isValidBookingTime($date, $start, $end)) {
      addMessage('error', 'Escolhe uma data de hoje em diante e uma hora de fim depois da hora de início.');
      redirect('/member/bookings.php');
    }

    // 3. Regra da sobreposição: nem o membro nem o nutricionista podem ter outra consulta a essa hora,
    //    e o membro também não pode ter um treino pessoal a essa hora.
    //    (Esta regra era um trigger; como os triggers não foram dados, é verificada aqui em PHP.)
    if (countConsultationOverlaps($member_id, $nutritionist_id, $date, $start, $end) > 0) {
      addMessage('error', 'Tu ou o nutricionista já têm uma consulta marcada nesse horário.');
      redirect('/member/bookings.php');
    }
    if (countMemberPersonalOverlaps($member_id, $date, $start, $end) > 0) {
      addMessage('error', 'Já tens um treino pessoal marcado nesse horário.');
      redirect('/member/bookings.php');
    }

    // 4. Gravar a consulta (fica com o estado 'Scheduled')
    insertConsultation($member_id, $nutritionist_id, $date, $start, $end);
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível marcar a consulta. Tente novamente.');
    redirect('/member/bookings.php');
  }

  // Impacto no site: a consulta aparece em "As minhas próximas consultas" e no painel
  addMessage('success', 'Consulta marcada com sucesso!');
  redirect('/member/bookings.php');
?>
