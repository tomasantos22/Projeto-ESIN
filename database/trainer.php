<?php
  // Funções de acesso à tabela Trainer (perfis dos treinadores).
  // O nome do treinador está na tabela User, porque um treinador também é um utilizador.

  // Devolve todos os treinadores (id, nome, especialização e biografia), ordenados pelo nome
  // Usada em: trainers.php (um cartão por treinador), bookings.php (a lista de escolha "Treinador")
  // e reviews.php (média e comentários de cada treinador).
  function getAllTrainers() {
    global $dbh;
    // O JOIN com User dá o nome; a especialização e a biografia estão na própria tabela Trainer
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
  // Usada em: action_book_training.php.
  // Impacto no site: se alguém mudar o valor da lista à mão (ex.: o id de um nutricionista),
  // a marcação é recusada com "Treinador inválido."
  function getTrainerById($id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT id FROM Trainer WHERE id = ?');
    $stmt->execute(array($id));
    return $stmt->fetch();
  }
?>
