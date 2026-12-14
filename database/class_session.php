<?php
  // Funções de acesso à tabela Class_Session (sessões das aulas, com data e horário).

  // Devolve as próximas sessões agendadas de uma aula (de hoje em diante), por ordem de data e hora
  function getUpcomingSessionsByClass($class) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT session_id, date, start_time, end_time, capacity
       FROM Class_Session
       WHERE fitness_class = ?
         AND status = 'Scheduled'
         AND date >= date('now')
       ORDER BY date, start_time"
    );
    $stmt->execute(array($class));
    return $stmt->fetchAll();
  }

  // Devolve uma sessão só se ainda for possível inscrever-se ou cancelar:
  // tem de estar agendada ('Scheduled') e ser de hoje em diante.
  // Devolve false se a sessão não existir, já tiver passado ou estiver cancelada/concluída.
  function getOpenSessionById($session) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT session_id, capacity
       FROM Class_Session
       WHERE session_id = ?
         AND status = 'Scheduled'
         AND date >= date('now')"
    );
    $stmt->execute(array($session));
    return $stmt->fetch();
  }

  // Conta quantas inscrições ativas tem uma sessão.
  // Só as inscrições 'Active' ocupam lugar (as canceladas não contam para a capacidade).
  function countActiveEnrollments($session) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Class_Enrollment
       WHERE class_session = ? AND status = 'Active'"
    );
    $stmt->execute(array($session));
    $row = $stmt->fetch(); // COUNT devolve sempre uma linha, com a coluna total
    return $row['total'];
  }
?>
