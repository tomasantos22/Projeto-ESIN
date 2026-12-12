<?php
  // Funções SQL sobre nutricionistas (Nutritionist) e consultas de nutrição
  // (Nutrition_Consultation).
  // Precisa de database/init.php incluído antes (usa a variável global $dbh).

  // ---------------------------------------------------------------------
  // Perfis
  // ---------------------------------------------------------------------

  // Lista todos os nutricionistas com o nome e o email (JOIN com User)
  function getAllNutritionists() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT User.id, User.name, User.email, Nutritionist.specialization, Nutritionist.biography
                           FROM Nutritionist JOIN User ON User.id = Nutritionist.id
                           ORDER BY User.name');
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Perfil de um nutricionista (ou false se o id não for de um nutricionista)
  function getNutritionistById($id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT User.id, User.name, User.email, User.phone,
                                  Nutritionist.specialization, Nutritionist.biography
                           FROM Nutritionist JOIN User ON User.id = Nutritionist.id
                           WHERE Nutritionist.id = ?');
    $stmt->execute(array($id));
    return $stmt->fetch();
  }

  // Dá o papel de nutricionista a um utilizador (feito pelo administrador)
  function insertNutritionist($id, $specialization, $biography) {
    global $dbh;
    $stmt = $dbh->prepare('INSERT INTO Nutritionist (id, specialization, biography) VALUES (?, ?, ?)');
    $stmt->execute(array($id, $specialization, $biography));
  }

  // O nutricionista altera a sua especialização e biografia
  function updateNutritionistProfile($id, $specialization, $biography) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Nutritionist SET specialization = ?, biography = ? WHERE id = ?');
    $stmt->execute(array($specialization, $biography, $id));
  }

  // ---------------------------------------------------------------------
  // Verificação (substitui o antigo trigger de sobreposição)
  //
  // Dois horários sobrepõem-se quando são no mesmo dia e:
  //     novo.início < outro.fim   E   novo.fim > outro.início
  // As marcações canceladas não contam.
  // ---------------------------------------------------------------------

  // Devolve uma mensagem a dizer com o que choca, ou null se não houver sobreposição:
  //   - o membro não pode ter outra consulta nesse horário;
  //   - o nutricionista não pode ter outra consulta nesse horário;
  //   - o membro não pode ter um treino personalizado nesse horário.
  function consultationOverlap($date, $start_time, $end_time, $member, $nutritionist) {
    global $dbh;

    // Consultas do mesmo membro que se sobrepõem
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Nutrition_Consultation
                           WHERE date = ? AND status <> ? AND member = ?
                             AND start_time < ? AND end_time > ?');
    $stmt->execute(array($date, 'Cancelled', $member, $end_time, $start_time));
    $row = $stmt->fetch();
    if ($row['n'] > 0) {
      return 'Já tens uma consulta de nutrição marcada nesse horário.';
    }

    // Consultas do mesmo nutricionista que se sobrepõem
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Nutrition_Consultation
                           WHERE date = ? AND status <> ? AND nutritionist = ?
                             AND start_time < ? AND end_time > ?');
    $stmt->execute(array($date, 'Cancelled', $nutritionist, $end_time, $start_time));
    $row = $stmt->fetch();
    if ($row['n'] > 0) {
      return 'O nutricionista já tem uma consulta marcada nesse horário.';
    }

    // Treinos personalizados do mesmo membro que se sobrepõem
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Personal_Training_Session
                           WHERE date = ? AND status <> ? AND member = ?
                             AND start_time < ? AND end_time > ?');
    $stmt->execute(array($date, 'Cancelled', $member, $end_time, $start_time));
    $row = $stmt->fetch();
    if ($row['n'] > 0) {
      return 'Já tens um treino personalizado marcado nesse horário.';
    }

    return null;
  }

  // ---------------------------------------------------------------------
  // Marcar / alterar estado
  // ---------------------------------------------------------------------

  // Marca uma consulta depois de verificar as sobreposições.
  // Devolve uma mensagem de erro, ou null se correu bem.
  function bookConsultation($date, $start_time, $end_time, $member, $nutritionist) {
    global $dbh;

    if ($member == $nutritionist) {
      return 'Não podes marcar uma consulta contigo próprio.';
    }

    $error = consultationOverlap($date, $start_time, $end_time, $member, $nutritionist);
    if ($error != null) {
      return $error;
    }

    $stmt = $dbh->prepare('INSERT INTO Nutrition_Consultation (date, start_time, end_time, status, member, nutritionist)
                           VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute(array($date, $start_time, $end_time, 'Scheduled', $member, $nutritionist));
    return null;
  }

  // Muda o estado de uma consulta ('Scheduled', 'Completed' ou 'Cancelled')
  function updateConsultationStatus($consultation_id, $status) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Nutrition_Consultation SET status = ? WHERE consultation_id = ?');
    $stmt->execute(array($status, $consultation_id));
  }

  // ---------------------------------------------------------------------
  // Listagens
  // ---------------------------------------------------------------------

  // Uma consulta pelo id, com os nomes do membro e do nutricionista
  // (User aparece duas vezes, por isso usa os aliases M e N)
  function getConsultationById($consultation_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT C.consultation_id, C.date, C.start_time, C.end_time,
                                  C.status, C.member, C.nutritionist,
                                  M.name AS member_name, N.name AS nutritionist_name
                           FROM Nutrition_Consultation AS C
                                JOIN User AS M ON M.id = C.member
                                JOIN User AS N ON N.id = C.nutritionist
                           WHERE C.consultation_id = ?');
    $stmt->execute(array($consultation_id));
    return $stmt->fetch();
  }

  // Consultas de um membro, com o nome do nutricionista
  function getConsultationsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT C.consultation_id, C.date, C.start_time, C.end_time,
                                  C.status, C.member, C.nutritionist,
                                  User.name AS nutritionist_name
                           FROM Nutrition_Consultation AS C JOIN User ON User.id = C.nutritionist
                           WHERE C.member = ?
                           ORDER BY C.date DESC, C.start_time');
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Consultas de um nutricionista, com o nome do membro
  function getConsultationsByNutritionist($nutritionist) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT C.consultation_id, C.date, C.start_time, C.end_time,
                                  C.status, C.member, C.nutritionist,
                                  User.name AS member_name
                           FROM Nutrition_Consultation AS C JOIN User ON User.id = C.member
                           WHERE C.nutritionist = ?
                           ORDER BY C.date DESC, C.start_time');
    $stmt->execute(array($nutritionist));
    return $stmt->fetchAll();
  }
?>
