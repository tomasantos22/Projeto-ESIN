<?php
  // Abre a ligação à base de dados SQLite.
  // Todas as páginas incluem este ficheiro e depois usam a variável $dbh
  // (dentro das funções acede-se com "global $dbh;").
  try {
    // __DIR__ é a pasta deste ficheiro (database/), por isso o caminho
    // funciona seja qual for a página que inclui o init.php
    $dbh = new PDO('sqlite:' . __DIR__ . '/gym.db');

    // Os resultados vêm como arrays indexados pelo nome da coluna
    $dbh->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Qualquer erro de SQL lança uma PDOException
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // O SQLite só verifica as chaves estrangeiras (e o ON DELETE CASCADE)
    // se isto estiver ligado, e tem de ser ligado em cada nova ligação
    $stmt = $dbh->prepare('PRAGMA foreign_keys = ON');
    $stmt->execute();
  } catch (PDOException $e) {
    // Se não for possível abrir a base de dados, pára aqui e mostra o erro
    die($e->getMessage());
  }
?>
