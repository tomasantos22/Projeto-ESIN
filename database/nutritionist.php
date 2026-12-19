<?php
  // Funções de acesso à tabela Nutritionist (perfis dos nutricionistas).
  // O nome do nutricionista está na tabela User, porque um nutricionista também é um utilizador.

  // Devolve todos os nutricionistas (id, nome, especialização e biografia), ordenados pelo nome
  function getAllNutritionists() {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT Nutritionist.id, User.name, Nutritionist.specialization, Nutritionist.biography
       FROM Nutritionist
       JOIN User ON Nutritionist.id = User.id
       ORDER BY User.name'
    );
    // Não tem ? porque não depende de nenhum valor
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Devolve um nutricionista a partir do id, ou false se esse id não for de um nutricionista.
  // Serve para confirmar que o nutricionista escolhido no formulário existe mesmo.
  function getNutritionistById($id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT id FROM Nutritionist WHERE id = ?');
    $stmt->execute(array($id));
    return $stmt->fetch();
  }
?>
