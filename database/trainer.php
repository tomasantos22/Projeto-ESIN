<?php
  // Funções SQL sobre treinadores (Trainer) e as aulas que lhes estão
  // atribuídas (Trainer_Assignment).
  // Precisa de database/init.php incluído antes (usa a variável global $dbh).

  // ---------------------------------------------------------------------
  // Perfis
  // ---------------------------------------------------------------------

  // Lista todos os treinadores com o nome e o email (JOIN com User)
  function getAllTrainers() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT User.id, User.name, User.email, Trainer.specialization, Trainer.biography
                           FROM Trainer JOIN User ON User.id = Trainer.id
                           ORDER BY User.name');
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Perfil de um treinador (ou false se o id não for de um treinador)
  function getTrainerById($id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT User.id, User.name, User.email, User.phone,
                                  Trainer.specialization, Trainer.biography
                           FROM Trainer JOIN User ON User.id = Trainer.id
                           WHERE Trainer.id = ?');
    $stmt->execute(array($id));
    return $stmt->fetch();
  }

  // Dá o papel de treinador a um utilizador (feito pelo administrador)
  function insertTrainer($id, $specialization, $biography) {
    global $dbh;
    $stmt = $dbh->prepare('INSERT INTO Trainer (id, specialization, biography) VALUES (?, ?, ?)');
    $stmt->execute(array($id, $specialization, $biography));
  }

  // O treinador altera a sua especialização e biografia
  function updateTrainerProfile($id, $specialization, $biography) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Trainer SET specialization = ?, biography = ? WHERE id = ?');
    $stmt->execute(array($specialization, $biography, $id));
  }

  // ---------------------------------------------------------------------
  // Atribuição de treinadores a aulas
  // ---------------------------------------------------------------------

  // Aulas atribuídas a um treinador, com a data de início da atribuição
  function getClassesByTrainer($trainer) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT Fitness_Class.class_id, Fitness_Class.name, Trainer_Assignment.start_date
                           FROM Trainer_Assignment JOIN Fitness_Class
                                ON Fitness_Class.class_id = Trainer_Assignment.fitness_class
                           WHERE Trainer_Assignment.trainer = ?
                           ORDER BY Fitness_Class.name');
    $stmt->execute(array($trainer));
    return $stmt->fetchAll();
  }

  // Treinadores de uma aula
  function getTrainersByClass($class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT User.id, User.name, Trainer.specialization, Trainer_Assignment.start_date
                           FROM Trainer_Assignment
                                JOIN Trainer ON Trainer.id = Trainer_Assignment.trainer
                                JOIN User ON User.id = Trainer.id
                           WHERE Trainer_Assignment.fitness_class = ?
                           ORDER BY User.name');
    $stmt->execute(array($class_id));
    return $stmt->fetchAll();
  }

  // Devolve true se o treinador já estiver atribuído a esta aula
  // (só pode existir um registo por par treinador/aula)
  function isTrainerAssigned($trainer, $class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Trainer_Assignment WHERE trainer = ? AND fitness_class = ?');
    $stmt->execute(array($trainer, $class_id));
    $row = $stmt->fetch();
    return $row['n'] > 0;
  }

  // O administrador atribui um treinador a uma aula.
  // Devolve uma mensagem de erro, ou null se correu bem.
  function assignTrainer($trainer, $class_id, $start_date, $administrator) {
    global $dbh;
    if (isTrainerAssigned($trainer, $class_id)) {
      return 'Este treinador já está atribuído a esta aula.';
    }
    $stmt = $dbh->prepare('INSERT INTO Trainer_Assignment (trainer, fitness_class, start_date, administrator)
                           VALUES (?, ?, ?, ?)');
    $stmt->execute(array($trainer, $class_id, $start_date, $administrator));
    return null;
  }

  // Retira um treinador de uma aula
  function removeAssignment($trainer, $class_id) {
    global $dbh;
    $stmt = $dbh->prepare('DELETE FROM Trainer_Assignment WHERE trainer = ? AND fitness_class = ?');
    $stmt->execute(array($trainer, $class_id));
  }

  // Devolve true se este treinador der a aula desta sessão
  // (para garantir que um treinador só vê os inscritos das suas aulas)
  function trainerTeachesSession($trainer, $session_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n
                           FROM Class_Session JOIN Trainer_Assignment
                                ON Trainer_Assignment.fitness_class = Class_Session.fitness_class
                           WHERE Class_Session.session_id = ? AND Trainer_Assignment.trainer = ?');
    $stmt->execute(array($session_id, $trainer));
    $row = $stmt->fetch();
    return $row['n'] > 0;
  }
?>
