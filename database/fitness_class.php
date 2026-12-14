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
?>
