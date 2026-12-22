<?php
  // Funções de acesso à tabela Personal_Training_Session (treinos pessoais).
  // Um treino pessoal é uma marcação de um membro com um treinador, num dia e horário.
  // Estado: 'Scheduled' (agendado), 'Completed' (concluído) ou 'Cancelled' (cancelado).

  // Devolve os próximos treinos pessoais agendados do membro, com o nome do treinador.
  // O id do treino (personal_session_id) é preciso para o botão "Cancelar" da página de marcações.
  // Usada em: dashboard.php ("Próximos treinos pessoais") e bookings.php ("Os meus próximos treinos").
  function getUpcomingPersonalSessionsByMember($member) {  //Próximos treinos
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT Personal_Training_Session.personal_session_id,
              Personal_Training_Session.date, Personal_Training_Session.start_time,
              Personal_Training_Session.end_time, User.name AS trainer_name
       FROM Personal_Training_Session
       JOIN User ON Personal_Training_Session.trainer = User.id
       WHERE Personal_Training_Session.member = ?
         AND Personal_Training_Session.status = 'Scheduled'
         AND Personal_Training_Session.date >= date('now')
       ORDER BY Personal_Training_Session.date, Personal_Training_Session.start_time"
    );
    // O treinador também é um User, por isso o JOIN com User dá o seu nome.
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Conta os treinos (não cancelados) que se sobrepõem a um horário,
  // do mesmo membro OU do mesmo treinador.
  // Dois horários sobrepõem-se se um começa antes de o outro acabar e acaba depois de o outro começar.
  // Usada em: action_book_training.php (regra da sobreposição, que era um trigger na Entrega 1).
  // Impacto no site: um treinador nunca fica com dois treinos à mesma hora,
  // nem o membro marca dois treinos ao mesmo tempo. Os cancelados não contam (<> 'Cancelled').
  function countPersonalOverlaps($member, $trainer, $date, $start, $end) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Personal_Training_Session
       WHERE status <> 'Cancelled'
         AND date = ?
         AND (member = ? OR trainer = ?)
         AND start_time < ?
         AND end_time > ?"
    );
    // Os valores vão pela ordem dos ?: o fim do novo horário compara com o início dos existentes e vice-versa
    $stmt->execute(array($date, $member, $trainer, $end, $start));
    $row = $stmt->fetch();
    return $row['total'];
  }

  // Conta os treinos (não cancelados) do membro que se sobrepõem a um horário.
  // Usada ao marcar uma consulta: o membro não pode estar num treino à mesma hora.
  // Usada em: action_book_consultation.php.
  function countMemberPersonalOverlaps($member, $date, $start, $end) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Personal_Training_Session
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

  // Cria um treino pessoal novo, agendado
  // Usada em: action_book_training.php, depois de todas as verificações.
  // Impacto no site: o treino aparece no painel e na tabela "Os meus próximos treinos",
  // e esse horário passa a contar como ocupado para o membro e para o treinador.
  function insertPersonalSession($member, $trainer, $date, $start, $end) {
    global $dbh;
    $stmt = $dbh->prepare(
      "INSERT INTO Personal_Training_Session (date, start_time, end_time, status, member, trainer)
       VALUES (?, ?, ?, 'Scheduled', ?, ?)"
    );
    // O personal_session_id não é indicado: o SQLite dá-lhe o número seguinte (INTEGER PRIMARY KEY)
    $stmt->execute(array($date, $start, $end, $member, $trainer));
  }

  // Devolve um treino do membro que ainda pode ser cancelado (agendado e de hoje em diante),
  // ou false se não existir, não for deste membro ou já tiver passado.
  // Usada em: action_cancel_training.php.
  // Impacto no site: um membro não consegue cancelar o treino de outra pessoa, mesmo mudando o id à mão.
  function getUpcomingPersonalSession($session, $member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT personal_session_id
       FROM Personal_Training_Session
       WHERE personal_session_id = ?
         AND member = ?
         AND status = 'Scheduled'
         AND date >= date('now')"
    );
    $stmt->execute(array($session, $member));
    return $stmt->fetch();
  }

  // Cancela um treino (a linha fica guardada, só muda o estado)
  // Usada em: action_cancel_training.php.
  // Impacto no site: o treino sai das tabelas e o horário fica livre para outra marcação.
  function cancelPersonalSession($session) {
    global $dbh;
    $stmt = $dbh->prepare(
      "UPDATE Personal_Training_Session
       SET status = 'Cancelled'
       WHERE personal_session_id = ?"
    );
    $stmt->execute(array($session));
  }
?>
