<?php
  // Ação: marcar um treino pessoal.
  // Recebe o formulário (POST) da página de marcações, faz as verificações,
  // grava na base de dados e volta à página de marcações com uma mensagem.
  // Segue o modelo do action_add_to_cart.php do exemplo web_security_sql_xss_csrf.
  // Não mostra HTML. As verificações são feitas por ordem: se uma falhar, o membro volta logo
  // à página de marcações com a mensagem de erro e nada é gravado.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: verifyCsrf() faz o mesmo que o verify_csrf() do exemplo das aulas
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros podem marcar treinos
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/trainer.php');                // getTrainerById
  require_once('../database/personal_training.php');      // countPersonalOverlaps, insertPersonalSession
  require_once('../database/nutrition_consultation.php'); // countMemberConsultationOverlaps
  require_once('../database/schedule.php');               // isValidBookingTime

  // O membro é sempre o utilizador com sessão iniciada (nunca um id enviado pelo formulário)
  $member_id = $_SESSION['user_id'];

  // Os quatro campos do formulário têm de ter chegado
  // (o "required" do HTML pode ser contornado, por isso voltamos a verificar aqui no servidor)
  if (!isset($_POST['trainer']) || !isset($_POST['date']) || !isset($_POST['start_time']) || !isset($_POST['end_time'])) {
    addMessage('error', 'Preenche todos os campos.');
    redirect('/member/bookings.php');
  }
  $trainer_id = $_POST['trainer'];
  $date = $_POST['date'];
  $start = $_POST['start_time'];
  $end = $_POST['end_time'];

  // As caixas de data e hora enviam "AAAA-MM-DD" (10 caracteres) e "HH:MM" (5 caracteres).
  // Assim as horas ficam guardadas sempre no mesmo formato e podem ser comparadas entre si.
  if (strlen($date) != 10 || strlen($start) != 5 || strlen($end) != 5) {
    addMessage('error', 'Data ou hora inválida.');
    redirect('/member/bookings.php');
  }

  try {
    // 1. O treinador escolhido tem de existir
    //    (alguém pode mudar o valor da lista à mão e enviar um id que não é de um treinador)
    if (getTrainerById($trainer_id) == false) {
      addMessage('error', 'Treinador inválido.');
      redirect('/member/bookings.php');
    }

    // 2. A data tem de ser de hoje em diante e o fim tem de ser depois do início
    if (!isValidBookingTime($date, $start, $end)) {
      addMessage('error', 'Escolhe uma data de hoje em diante e uma hora de fim depois da hora de início.');
      redirect('/member/bookings.php');
    }

    // 3. Regra da sobreposição: nem o membro nem o treinador podem ter outro treino a essa hora,
    //    e o membro também não pode ter uma consulta de nutrição a essa hora.
    //    (Esta regra era um trigger; como os triggers não foram dados, é verificada aqui em PHP.)
    if (countPersonalOverlaps($member_id, $trainer_id, $date, $start, $end) > 0) {
      addMessage('error', 'Tu ou o treinador já têm um treino marcado nesse horário.');
      redirect('/member/bookings.php');
    }
    if (countMemberConsultationOverlaps($member_id, $date, $start, $end) > 0) {
      addMessage('error', 'Já tens uma consulta de nutrição marcada nesse horário.');
      redirect('/member/bookings.php');
    }

    // 4. Gravar o treino (fica com o estado 'Scheduled')
    insertPersonalSession($member_id, $trainer_id, $date, $start, $end);
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível marcar o treino. Tente novamente.');
    redirect('/member/bookings.php');
  }

  // Impacto no site: o treino aparece em "Os meus próximos treinos" e no painel
  addMessage('success', 'Treino marcado com sucesso!');
  redirect('/member/bookings.php');
?>
