<?php
  // Funções de acesso à tabela Nutrition_Consultation (consultas de nutrição).
  // Uma consulta é uma marcação de um membro com um nutricionista, num dia e horário.
  // Estado: 'Scheduled' (agendada), 'Completed' (concluída) ou 'Cancelled' (cancelada).
  // As funções são iguais às de personal_training.php, mas para as consultas.

  // Devolve as próximas consultas agendadas do membro, com o nome do nutricionista.
  // O id da consulta (consultation_id) é preciso para o botão "Cancelar" da página de marcações.
  // Usada em: dashboard.php ("Próximas consultas de nutrição") e bookings.php ("As minhas próximas consultas").
  function getUpcomingConsultationsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT Nutrition_Consultation.consultation_id,
              Nutrition_Consultation.date, Nutrition_Consultation.start_time,
              Nutrition_Consultation.end_time, User.name AS nutritionist_name
       FROM Nutrition_Consultation
       JOIN User ON Nutrition_Consultation.nutritionist = User.id
       WHERE Nutrition_Consultation.member = ?
         AND Nutrition_Consultation.status = 'Scheduled'
         AND Nutrition_Consultation.date >= date('now')
       ORDER BY Nutrition_Consultation.date, Nutrition_Consultation.start_time"
    );
    // O nutricionista também é um User, por isso o JOIN com User dá o seu nome.
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Conta as consultas (não canceladas) que se sobrepõem a um horário,
  // do mesmo membro OU do mesmo nutricionista.
  // Dois horários sobrepõem-se se um começa antes de o outro acabar e acaba depois de o outro começar.
  // Usada em: action_book_consultation.php (regra da sobreposição, que era um trigger na Entrega 1).
  // Impacto no site: um nutricionista nunca fica com duas consultas à mesma hora.
  function countConsultationOverlaps($member, $nutritionist, $date, $start, $end) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Nutrition_Consultation
       WHERE status <> 'Cancelled'
         AND date = ?
         AND (member = ? OR nutritionist = ?)
         AND start_time < ?
         AND end_time > ?"
    );
    $stmt->execute(array($date, $member, $nutritionist, $end, $start));
    $row = $stmt->fetch();
    return $row['total'];
  }

  // Conta as consultas (não canceladas) do membro que se sobrepõem a um horário.
  // Usada ao marcar um treino: o membro não pode estar numa consulta à mesma hora.
  // Usada em: action_book_training.php.
  function countMemberConsultationOverlaps($member, $date, $start, $end) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Nutrition_Consultation
       WHERE status <> 'Cancelled'
         AND date = ?
         AND member = ?
         AND start_time < ?
         AND end_time > ?"
    );
    $stmt->execute(array($date, $member, $end, $start));
    $row = $stmt->fetch();
    return $row['total'];
  }

  // Cria uma consulta nova, agendada
  // Usada em: action_book_consultation.php, depois de todas as verificações.
  // Impacto no site: a consulta aparece no painel e em "As minhas próximas consultas".
  function insertConsultation($member, $nutritionist, $date, $start, $end) {
    global $dbh;
    $stmt = $dbh->prepare(
      "INSERT INTO Nutrition_Consultation (date, start_time, end_time, status, member, nutritionist)
       VALUES (?, ?, ?, 'Scheduled', ?, ?)"
    );
    // O consultation_id não é indicado: o SQLite dá-lhe o número seguinte (INTEGER PRIMARY KEY)
    $stmt->execute(array($date, $start, $end, $member, $nutritionist));
  }

  // Devolve uma consulta do membro que ainda pode ser cancelada (agendada e de hoje em diante),
  // ou false se não existir, não for deste membro ou já tiver passado.
  // Usada em: action_cancel_consultation.php (ninguém cancela a consulta de outra pessoa).
  function getUpcomingConsultation($consultation, $member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT consultation_id
       FROM Nutrition_Consultation
       WHERE consultation_id = ?
         AND member = ?
         AND status = 'Scheduled'
         AND date >= date('now')"
    );
    $stmt->execute(array($consultation, $member));
    return $stmt->fetch();
  }

  // Cancela uma consulta (a linha fica guardada, só muda o estado)
  // Usada em: action_cancel_consultation.php.
  // Impacto no site: a consulta sai das tabelas e o horário fica livre.
  function cancelConsultation($consultation) {
    global $dbh;
    $stmt = $dbh->prepare(
      "UPDATE Nutrition_Consultation
       SET status = 'Cancelled'
       WHERE consultation_id = ?"
    );
    $stmt->execute(array($consultation));
  }
?>
