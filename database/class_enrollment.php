<?php
  // Funções de acesso à tabela Class_Enrollment (inscrições nas sessões de aulas).
  // Cada linha diz que um membro (member) está inscrito numa sessão (class_session),
  // em que dia se inscreveu (enrollment_date) e o estado: 'Active', 'Cancelled' ou 'Completed'.
  // Estas funções são usadas pelo painel, pela página das aulas, pela página "As minhas inscrições"
  // e pelas ações de inscrever e cancelar.

  // Devolve as próximas sessões de aulas em que o membro está inscrito:
  // inscrição ativa, sessão agendada e com data de hoje em diante.
  // Usada em: dashboard.php (tabela "Próximas aulas") e enrollments.php (tabela com o botão "Cancelar").
  // Impacto no site: é esta lista que o membro vê como "as aulas a que vou".
  function getUpcomingEnrollmentsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT Class_Session.session_id, Fitness_Class.name AS class_name,
              Class_Session.date, Class_Session.start_time, Class_Session.end_time,
              Class_Enrollment.enrollment_date
       FROM Class_Enrollment
       JOIN Class_Session ON Class_Enrollment.class_session = Class_Session.session_id
       JOIN Fitness_Class ON Class_Session.fitness_class = Fitness_Class.class_id
       WHERE Class_Enrollment.member = ?
         AND Class_Enrollment.status = 'Active'  --Inscrições que estão ativas--
         AND Class_Session.status = 'Scheduled'  --Inscrições que estão agendadas--
         AND Class_Session.date >= date('now')
       ORDER BY Class_Session.date, Class_Session.start_time"  //coloca a mais próxima primeiro
    );
    // JOIN junta as três tabelas para obter o nome da aula de cada sessão.
    // date('now') é a data de hoje no SQLite
    // ORDER BY ordena pela data e, em caso de empate, pela hora de início.
    // O session_id é preciso no enrollments.php: é o valor escondido do botão "Cancelar".
    $stmt->execute(array($member));
    return $stmt->fetchAll(); // devolve todas as linhas (pode ser um array vazio)
  }

  // Devolve o histórico de inscrições do membro: todas as que NÃO são próximas
  // (inscrição cancelada ou concluída, sessão cancelada/concluída, ou sessão que já passou).
  // DESC ordena da mais recente para a mais antiga.
  // Usada em: enrollments.php (tabela "Histórico").
  // Impacto no site: uma inscrição sai das "próximas" e passa para aqui assim que é cancelada ou a data passa.
  function getPastEnrollmentsByMember($member) {
    global $dbh;
    // Devolve os dois estados (session_status = da sessão, status = da inscrição),
    // para a página escolher o texto certo: "Sessão cancelada pelo ginásio", "Cancelada por ti", etc.
    // O OR faz com que basta UMA das três condições ser verdade para a linha entrar no histórico.
    $stmt = $dbh->prepare(
      "SELECT Fitness_Class.name AS class_name, Class_Session.date,
              Class_Session.start_time, Class_Session.end_time,
              Class_Session.status AS session_status, Class_Enrollment.status
       FROM Class_Enrollment
       JOIN Class_Session ON Class_Enrollment.class_session = Class_Session.session_id
       JOIN Fitness_Class ON Class_Session.fitness_class = Fitness_Class.class_id
       WHERE Class_Enrollment.member = ?
         AND (Class_Enrollment.status <> 'Active'
              OR Class_Session.status <> 'Scheduled'
              OR Class_Session.date < date('now'))
       ORDER BY Class_Session.date DESC, Class_Session.start_time DESC"
    );
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Verifica se o membro tem uma inscrição ativa numa sessão.
  // Devolve true se tiver e false se não tiver (ou se a inscrição estiver cancelada).
  // Usada em: classes.php (mostra "Estás inscrito" em vez do botão) e action_cancel_enrollment.php
  // (só se cancela o que está ativo, por isso carregar duas vezes em "Cancelar" dá erro e não estraga nada).
  function isMemberEnrolled($member, $session) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT member
       FROM Class_Enrollment
       WHERE member = ? AND class_session = ? AND status = 'Active'"
    );
    $stmt->execute(array($member, $session));
    $row = $stmt->fetch(); // false se não encontrar nenhuma linha
    if ($row == false) {
      return false;
    }
    return true;
  }

  // Devolve a inscrição do membro numa sessão (qualquer estado), ou false se nunca se inscreveu.
  // Serve para saber se é preciso criar uma linha nova ou reativar uma inscrição cancelada.
  // Usada em: action_enroll.php (verificação "já estás inscrito" e escolha entre inserir ou reativar).
  function getEnrollment($member, $session) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT member, class_session, status
       FROM Class_Enrollment
       WHERE member = ? AND class_session = ?'
    );
    $stmt->execute(array($member, $session));
    return $stmt->fetch();
  }

  // Cria uma inscrição nova, ativa, com a data de hoje
  // Usada em: action_enroll.php, quando o membro nunca se tinha inscrito nesta sessão.
  // Impacto no site: a sessão passa a mostrar "Estás inscrito", os lugares livres descem 1
  // e a aula aparece no painel e em "As minhas inscrições".
  function insertEnrollment($member, $session) {
    global $dbh;
    // INSERT INTO cria uma linha nova; os valores fixos ('Active' e date('now')) vão escritos no SQL
    $stmt = $dbh->prepare(
      "INSERT INTO Class_Enrollment (member, class_session, enrollment_date, status)
       VALUES (?, ?, date('now'), 'Active')"
    );
    $stmt->execute(array($member, $session));
  }

  // Volta a ativar uma inscrição que tinha sido cancelada.
  // É preciso porque a chave primária é (member, class_session): não pode haver duas linhas iguais.
  // Usada em: action_enroll.php, quando o membro se inscreve de novo numa sessão que tinha cancelado.
  // Impacto no site: o mesmo de insertEnrollment (a inscrição volta a contar como ativa).
  function reactivateEnrollment($member, $session) {
    global $dbh;
    // UPDATE muda a linha que já existe; o WHERE garante que só mexe na linha deste membro e desta sessão
    $stmt = $dbh->prepare(
      "UPDATE Class_Enrollment
       SET status = 'Active', enrollment_date = date('now')
       WHERE member = ? AND class_session = ?"
    );
    $stmt->execute(array($member, $session));
  }

  // Cancela a inscrição ativa do membro numa sessão (a linha fica guardada como histórico)
  // Usada em: action_cancel_enrollment.php.
  // Impacto no site: o lugar fica livre logo (só as ativas contam) e a inscrição passa para o histórico
  // como "Cancelada por ti". Não apagamos a linha para não perder o histórico.
  function cancelEnrollment($member, $session) {
    global $dbh;
    $stmt = $dbh->prepare(
      "UPDATE Class_Enrollment
       SET status = 'Cancelled'
       WHERE member = ? AND class_session = ? AND status = 'Active'"
    );
    $stmt->execute(array($member, $session));
  }
?>
