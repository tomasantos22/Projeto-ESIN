<?php
  // Funções de acesso à tabela Trainer (perfis dos treinadores).
  // O nome do treinador está na tabela User, porque um treinador também é um utilizador.

  // Devolve todos os treinadores (id, nome, especialização e biografia), ordenados pelo nome
  function getAllTrainers() {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT Trainer.id, User.name, Trainer.specialization, Trainer.biography
       FROM Trainer
       JOIN User ON Trainer.id = User.id
       ORDER BY User.name'
    );
    // Não tem ? porque não depende de nenhum valor
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Devolve um treinador a partir do id, ou false se esse id não for de um treinador.
  // Serve para confirmar que o treinador escolhido no formulário existe mesmo.
  function getTrainerById($id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT id FROM Trainer WHERE id = ?');
    $stmt->execute(array($id));
    return $stmt->fetch();
  }
?>
