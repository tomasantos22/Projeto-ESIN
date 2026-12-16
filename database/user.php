<?php
  // Funções de acesso à tabela User.
  
  // cada função usa a ligação $dbh, que a página cria antes de incluir este ficheiro.

  // Devolve os dados de um utilizador (sem a password) a partir do seu id
  function getUserById($id) {
    global $dbh; // usa a variável $dbh criada fora da função
    $stmt = $dbh->prepare('SELECT id, name, phone, email FROM User WHERE id = ?'); // o ? evita SQL injection(mistura), no fundo dá-me o id, o nome, o telefone e o email do utilizador com este id
    $stmt->execute(array($id));
    return $stmt->fetch(); // devolve uma linha (array associativo) ou false se não existir
  }
?>
