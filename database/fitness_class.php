<?php
  // Funções de acesso à tabela Fitness_Class (aulas) e aos treinadores de cada aula.

  // Devolve todas as aulas, ordenadas pelo nome
  function getAllClasses() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT class_id, name, description FROM Fitness_Class ORDER BY name');
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Devolve os treinadores atribuídos a uma aula (nome e especialização).
  // Trainer_Assignment liga o treinador à aula; o nome do treinador está na tabela User.
  function getTrainersByClass($class) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT User.name, Trainer.specialization
       FROM Trainer_Assignment
       JOIN Trainer ON Trainer_Assignment.trainer = Trainer.id
       JOIN User ON Trainer.id = User.id
       WHERE Trainer_Assignment.fitness_class = ?
       ORDER BY User.name'
    );
    $stmt->execute(array($class));
    return $stmt->fetchAll();
  }

  // Devolve as aulas que um treinador dá (o contrário da função anterior).
  // Trainer_Assignment diz que treinador dá que aula; o nome da aula está em Fitness_Class.
  function getClassesByTrainer($trainer) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT Fitness_Class.class_id, Fitness_Class.name
       FROM Trainer_Assignment
       JOIN Fitness_Class ON Trainer_Assignment.fitness_class = Fitness_Class.class_id
       WHERE Trainer_Assignment.trainer = ?
       ORDER BY Fitness_Class.name'
    );
    $stmt->execute(array($trainer));
    return $stmt->fetchAll();
  }
?>