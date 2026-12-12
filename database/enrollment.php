<?php
  // Funções SQL sobre inscrições de membros em sessões (Class_Enrollment).
  // Precisa de database/init.php incluído antes (usa a variável global $dbh)
  // e de database/class.php (usa getSessionById e countActiveEnrollments).

  // ---------------------------------------------------------------------
  // Verificações (substituem o antigo trigger da capacidade)
  // ---------------------------------------------------------------------

  // Devolve true se a sessão ainda tiver lugares livres
  // (inscrições ativas < capacidade)
  function sessionHasFreeSpots($session_id) {
    $session = getSessionById($session_id);   // função de database/class.php
    if (!$session) {
      return false; // a sessão não existe
    }
    return countActiveEnrollments($session_id) < $session['capacity'];
  }

  // Devolve a inscrição de um membro numa sessão (ou false se nunca se inscreveu)
  function getEnrollment($member, $session_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM Class_Enrollment WHERE member = ? AND class_session = ?');
    $stmt->execute(array($member, $session_id));
    return $stmt->fetch();
  }

  // ---------------------------------------------------------------------
  // Inscrever / cancelar
  // ---------------------------------------------------------------------

  // Inscreve um membro numa sessão.
  // Como a chave primária é (member, class_session), se o membro já teve uma
  // inscrição cancelada nesta sessão, essa inscrição volta a ficar 'Active'.
  // Devolve uma mensagem de erro, ou null se correu bem.
  function enrollMember($member, $session_id) {
    global $dbh;

    $session = getSessionById($session_id);   // função de database/class.php
    if (!$session) {
      return 'Esta sessão não existe.';
    }
    if ($session['status'] != 'Scheduled') {
      return 'Só te podes inscrever em sessões agendadas.';
    }

    $enrollment = getEnrollment($member, $session_id);
    if ($enrollment && $enrollment['status'] == 'Active') {
      return 'Já estás inscrito nesta sessão.';
    }

    // Regra: inscrições ativas <= capacidade
    if (!sessionHasFreeSpots($session_id)) {
      return 'Esta sessão já está cheia.';
    }

    // date('now') é a data de hoje dada pelo SQLite
    if ($enrollment) {
      // Já existia (cancelada): volta a ativar
      $stmt = $dbh->prepare("UPDATE Class_Enrollment SET status = ?, enrollment_date = date('now')
                             WHERE member = ? AND class_session = ?");
      $stmt->execute(array('Active', $member, $session_id));
    } else {
      $stmt = $dbh->prepare("INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status)
                             VALUES (?, ?, date('now'), ?)");
      $stmt->execute(array($member, $session_id, 'Active'));
    }
    return null;
  }

  // Cancela a inscrição de um membro numa sessão
  function cancelEnrollment($member, $session_id) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Class_Enrollment SET status = ? WHERE member = ? AND class_session = ?');
    $stmt->execute(array('Cancelled', $member, $session_id));
  }

  // ---------------------------------------------------------------------
  // Listagens
  // ---------------------------------------------------------------------

  // Inscrições de um membro, com os dados da sessão e o nome da aula
  function getEnrollmentsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT Class_Enrollment.status AS enrollment_status,
                                  Class_Enrollment.enrollment_date,
                                  Class_Session.session_id, Class_Session.date,
                                  Class_Session.start_time, Class_Session.end_time,
                                  Class_Session.status AS session_status,
                                  Fitness_Class.class_id, Fitness_Class.name AS class_name
                           FROM Class_Enrollment
                                JOIN Class_Session ON Class_Session.session_id = Class_Enrollment.class_session
                                JOIN Fitness_Class ON Fitness_Class.class_id = Class_Session.fitness_class
                           WHERE Class_Enrollment.member = ?
                           ORDER BY Class_Session.date DESC, Class_Session.start_time');
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Membros com inscrição ativa numa sessão (para o treinador ver quem vem)
  function getMembersBySession($session_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT User.id, User.name, User.email, User.phone, Class_Enrollment.enrollment_date
                           FROM Class_Enrollment JOIN User ON User.id = Class_Enrollment.member
                           WHERE Class_Enrollment.class_session = ? AND Class_Enrollment.status = ?
                           ORDER BY User.name');
    $stmt->execute(array($session_id, 'Active'));
    return $stmt->fetchAll();
  }
?>
