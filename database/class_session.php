<?php
  // Funções de acesso à tabela Class_Session (sessões das aulas, com data e horário).
  // Uma aula (ex.: Yoga) tem várias sessões (ex.: Yoga no dia 11 às 9h, Yoga no dia 18 às 9h).
  // Estas funções são usadas pela página das aulas e pelas ações de inscrever e cancelar.

  // Devolve as próximas sessões agendadas de uma aula (de hoje em diante), por ordem de data e hora.
  // Usada em: member/classes.php, para escrever a tabela de sessões de cada aula.
  // Impacto no site: as sessões passadas, canceladas ou concluídas não aparecem, porque já não aceitam inscrições.
  function getUpcomingSessionsByClass($class) {
    global $dbh; // usa a ligação $dbh criada pela página
    // 'Scheduled' = agendada; date('now') = data de hoje no SQLite.
    // ORDER BY date, start_time põe a sessão mais próxima no topo da tabela.
    $stmt = $dbh->prepare(
      "SELECT session_id, date, start_time, end_time, capacity
       FROM Class_Session
       WHERE fitness_class = ?
         AND status = 'Scheduled'
         AND date >= date('now')
       ORDER BY date, start_time"
    );
    $stmt->execute(array($class)); // o id da aula entra no lugar do ? (proteção contra SQL injection)
    return $stmt->fetchAll(); // lista de sessões (array vazio se a aula não tiver sessões futuras)
  }

  // Devolve uma sessão só se ainda for possível inscrever-se ou cancelar:
  // tem de estar agendada ('Scheduled') e ser de hoje em diante.
  // Devolve false se a sessão não existir, já tiver passado ou estiver cancelada/concluída.
  // Usada em: action_enroll.php e action_cancel_enrollment.php (primeira verificação).
  // Impacto no site: impede inscrições ou cancelamentos em sessões antigas, mesmo que alguém
  // envie o formulário à mão com o número de uma sessão que já passou.
  function getOpenSessionById($session) {
    global $dbh;
    // Também devolve a capacidade, que o action_enroll.php usa para ver se a sessão está cheia
    $stmt = $dbh->prepare(
      "SELECT session_id, capacity
       FROM Class_Session
       WHERE session_id = ?
         AND status = 'Scheduled'
         AND date >= date('now')"
    );
    $stmt->execute(array($session));
    return $stmt->fetch(); // uma linha, ou false se a sessão não servir
  }

  // Conta quantas inscrições ativas tem uma sessão.
  // Só as inscrições 'Active' ocupam lugar (as canceladas não contam para a capacidade).
  // Usada em: classes.php (para mostrar "X de Y" lugares livres) e action_enroll.php (regra da capacidade).
  // Impacto no site: é por causa deste número que uma sessão aparece como "Esgotada".
  function countActiveEnrollments($session) {
    global $dbh;
    // COUNT(*) conta as linhas; "AS total" dá um nome à coluna do resultado
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Class_Enrollment
       WHERE class_session = ? AND status = 'Active'"
    );
    $stmt->execute(array($session));
    $row = $stmt->fetch(); // COUNT devolve sempre uma linha, com a coluna total
    return $row['total'];  // ex.: 2 (dois membros inscritos)
  }
?>
