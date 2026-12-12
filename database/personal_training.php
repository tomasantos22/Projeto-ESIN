<?php
  // Funções SQL sobre sessões de treino personalizado (Personal_Training_Session)
  // e o equipamento usado em cada uma (Session_Equipment).
  // Precisa de database/init.php incluído antes (usa a variável global $dbh).

  // ---------------------------------------------------------------------
  // Verificação (substitui o antigo trigger de sobreposição)
  //
  // Dois horários sobrepõem-se quando são no mesmo dia e:
  //     novo.início < outro.fim   E   novo.fim > outro.início
  // (assim 10:00-11:00 seguido de 11:00-12:00 é permitido).
  // As marcações canceladas não contam.
  // ---------------------------------------------------------------------

  // Devolve uma mensagem a dizer com o que choca, ou null se não houver sobreposição:
  //   - o membro não pode ter outro treino personalizado nesse horário;
  //   - o treinador não pode ter outro treino personalizado nesse horário;
  //   - o membro não pode ter uma consulta de nutrição nesse horário.
  function personalTrainingOverlap($date, $start_time, $end_time, $member, $trainer) {
    global $dbh;

    // Treinos do mesmo membro que se sobrepõem
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Personal_Training_Session
                           WHERE date = ? AND status <> ? AND member = ?
                             AND start_time < ? AND end_time > ?');
    $stmt->execute(array($date, 'Cancelled', $member, $end_time, $start_time));
    $row = $stmt->fetch();
    if ($row['n'] > 0) {
      return 'Já tens um treino personalizado marcado nesse horário.';
    }

    // Treinos do mesmo treinador que se sobrepõem
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Personal_Training_Session
                           WHERE date = ? AND status <> ? AND trainer = ?
                             AND start_time < ? AND end_time > ?');
    $stmt->execute(array($date, 'Cancelled', $trainer, $end_time, $start_time));
    $row = $stmt->fetch();
    if ($row['n'] > 0) {
      return 'O treinador já tem um treino marcado nesse horário.';
    }

    // Consultas de nutrição do mesmo membro que se sobrepõem
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Nutrition_Consultation
                           WHERE date = ? AND status <> ? AND member = ?
                             AND start_time < ? AND end_time > ?');
    $stmt->execute(array($date, 'Cancelled', $member, $end_time, $start_time));
    $row = $stmt->fetch();
    if ($row['n'] > 0) {
      return 'Já tens uma consulta de nutrição marcada nesse horário.';
    }

    return null;
  }

  // ---------------------------------------------------------------------
  // Marcar / alterar estado
  // ---------------------------------------------------------------------

  // Marca um treino personalizado depois de verificar as sobreposições.
  // $equipment é um array com os ids do equipamento a usar (pode ser vazio).
  // O treino e o equipamento são guardados numa transação.
  // Devolve uma mensagem de erro, ou null se correu bem.
  function bookPersonalTraining($date, $start_time, $end_time, $member, $trainer, $equipment) {
    global $dbh;

    if ($member == $trainer) {
      return 'Não podes marcar um treino contigo próprio.';
    }

    $error = personalTrainingOverlap($date, $start_time, $end_time, $member, $trainer);
    if ($error != null) {
      return $error;
    }

    $dbh->beginTransaction();
    try {
      $stmt = $dbh->prepare('INSERT INTO Personal_Training_Session (date, start_time, end_time, status, member, trainer)
                             VALUES (?, ?, ?, ?, ?, ?)');
      $stmt->execute(array($date, $start_time, $end_time, 'Scheduled', $member, $trainer));
      $session_id = $dbh->lastInsertId();

      foreach ($equipment as $equipment_id) {
        $stmt = $dbh->prepare('INSERT INTO Session_Equipment (personal_training_session, equipment) VALUES (?, ?)');
        $stmt->execute(array($session_id, $equipment_id));
      }

      $dbh->commit();
    } catch (PDOException $e) {
      $dbh->rollBack();
      throw new Exception($e->getMessage());
    }
    return null;
  }

  // Muda o estado de um treino ('Scheduled', 'Completed' ou 'Cancelled')
  function updatePersonalTrainingStatus($session_id, $status) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Personal_Training_Session SET status = ? WHERE personal_session_id = ?');
    $stmt->execute(array($status, $session_id));
  }

  // ---------------------------------------------------------------------
  // Listagens
  // ---------------------------------------------------------------------

  // Um treino pelo id, com os nomes do membro e do treinador
  // (User aparece duas vezes, por isso usa os aliases M e T)
  function getPersonalTrainingById($session_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT P.personal_session_id, P.date, P.start_time, P.end_time,
                                  P.status, P.member, P.trainer,
                                  M.name AS member_name, T.name AS trainer_name
                           FROM Personal_Training_Session AS P
                                JOIN User AS M ON M.id = P.member
                                JOIN User AS T ON T.id = P.trainer
                           WHERE P.personal_session_id = ?');
    $stmt->execute(array($session_id));
    return $stmt->fetch();
  }

  // Treinos de um membro, com o nome do treinador
  function getPersonalTrainingsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT P.personal_session_id, P.date, P.start_time, P.end_time,
                                  P.status, P.member, P.trainer,
                                  User.name AS trainer_name
                           FROM Personal_Training_Session AS P JOIN User ON User.id = P.trainer
                           WHERE P.member = ?
                           ORDER BY P.date DESC, P.start_time');
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Treinos de um treinador, com o nome do membro
  function getPersonalTrainingsByTrainer($trainer) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT P.personal_session_id, P.date, P.start_time, P.end_time,
                                  P.status, P.member, P.trainer,
                                  User.name AS member_name
                           FROM Personal_Training_Session AS P JOIN User ON User.id = P.member
                           WHERE P.trainer = ?
                           ORDER BY P.date DESC, P.start_time');
    $stmt->execute(array($trainer));
    return $stmt->fetchAll();
  }

  // Equipamento usado num treino
  function getEquipmentBySession($session_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT Equipment.equipment_id, Equipment.name,
                                  Equipment.type, Equipment.availability
                           FROM Session_Equipment JOIN Equipment
                                ON Equipment.equipment_id = Session_Equipment.equipment
                           WHERE Session_Equipment.personal_training_session = ?
                           ORDER BY Equipment.name');
    $stmt->execute(array($session_id));
    return $stmt->fetchAll();
  }
?>
