<?php
  // Funções de acesso à tabela Fitness_Class (aulas) e aos treinadores de cada aula.
  // Uma "aula" é o tipo de atividade (Yoga, HIIT, ...); as datas e horas estão nas sessões (class_session.php).

  // Devolve todas as aulas, ordenadas pelo nome
  // Usada em: classes.php (um cartão por aula) e reviews.php (média e comentários de cada aula).
  function getAllClasses() {
    global $dbh;
    // Não tem ? porque não depende de nenhum valor; ORDER BY name põe as aulas por ordem alfabética
    $stmt = $dbh->prepare('SELECT class_id, name, description FROM Fitness_Class ORDER BY name');
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Devolve os treinadores atribuídos a uma aula (nome e especialização).
  // Trainer_Assignment liga o treinador à aula; o nome do treinador está na tabela User.
  // Usada em: classes.php, para as etiquetas "Treinadores: ..." de cada aula.
  // Impacto no site: se a administração atribuir um treinador a uma aula, ele aparece logo nesse cartão.
  function getTrainersByClass($class) {
    global $dbh;
    // 1.º JOIN: da atribuição para o treinador (especialização); 2.º JOIN: do treinador para o User (nome)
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
  // Usada em: trainers.php, para as etiquetas "Aulas: ..." no cartão de cada treinador.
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
