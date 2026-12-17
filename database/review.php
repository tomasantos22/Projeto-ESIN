<?php
  // Funções de acesso à tabela Review (avaliações das aulas).
  // Regras (da Entrega 1): só se pode avaliar uma aula que se frequentou (inscrição e sessão concluídas)
  // e cada membro só pode avaliar cada aula uma vez.

  // Devolve as aulas que o membro já frequentou: tem uma inscrição concluída numa sessão concluída.
  // DISTINCT evita que a mesma aula apareça repetida quando o membro foi a várias sessões dela.
  function getCompletedClassesByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT DISTINCT Fitness_Class.class_id, Fitness_Class.name
       FROM Class_Enrollment
       JOIN Class_Session ON Class_Enrollment.class_session = Class_Session.session_id
       JOIN Fitness_Class ON Class_Session.fitness_class = Fitness_Class.class_id
       WHERE Class_Enrollment.member = ?
         AND Class_Enrollment.status = 'Completed'
         AND Class_Session.status = 'Completed'
       ORDER BY Fitness_Class.name"
    );
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Verifica se o membro frequentou uma aula (pelo menos uma inscrição e sessão concluídas).
  // Devolve true ou false. Usada na ação, para ninguém avaliar uma aula a que não foi.
  function hasCompletedClass($member, $class) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Class_Enrollment
       JOIN Class_Session ON Class_Enrollment.class_session = Class_Session.session_id
       WHERE Class_Enrollment.member = ?
         AND Class_Session.fitness_class = ?
         AND Class_Enrollment.status = 'Completed'
         AND Class_Session.status = 'Completed'"
    );
    $stmt->execute(array($member, $class));
    $row = $stmt->fetch();
    if ($row['total'] > 0) {
      return true;
    }
    return false;
  }

  // Verifica se o membro já avaliou uma aula. Devolve true ou false.
  function hasReviewedClass($member, $class) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT review_id
       FROM Review
       WHERE member = ? AND fitness_class = ?'
    );
    $stmt->execute(array($member, $class));
    $row = $stmt->fetch(); // false se não encontrar nenhuma linha
    if ($row == false) {
      return false;
    }
    return true;
  }

  // Grava uma avaliação nova de uma aula, com a data de hoje.
  // As colunas personal_session e consultation ficam vazias (NULL): a avaliação é só da aula.
  function insertClassReview($member, $class, $rating, $comment) {
    global $dbh;
    $stmt = $dbh->prepare(
      "INSERT INTO Review (comment, date, rating, member, fitness_class)
       VALUES (?, date('now'), ?, ?, ?)"
    );
    $stmt->execute(array($comment, $rating, $member, $class));
  }

  // Devolve as avaliações de aulas feitas pelo membro, da mais recente para a mais antiga
  function getClassReviewsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT Fitness_Class.name AS class_name, Review.rating, Review.comment, Review.date
       FROM Review
       JOIN Fitness_Class ON Review.fitness_class = Fitness_Class.class_id
       WHERE Review.member = ?
       ORDER BY Review.date DESC'
    );
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Devolve todas as avaliações de uma aula, com o nome de quem avaliou (o membro também é um User)
  function getReviewsByClass($class) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT User.name, Review.rating, Review.comment, Review.date
       FROM Review
       JOIN User ON Review.member = User.id
       WHERE Review.fitness_class = ?
       ORDER BY Review.date DESC'
    );
    $stmt->execute(array($class));
    return $stmt->fetchAll();
  }

  // Devolve o número de avaliações de uma aula e a média multiplicada por 10.
  // COUNT conta as avaliações; SUM soma as notas (slides de SQL, funções de agregação).
  // Como SUM e COUNT são números inteiros, o SQLite faz uma divisão inteira (sem casas decimais).
  // Multiplicando primeiro por 10, ficamos com uma casa decimal: notas 5 e 4 dão 90 / 2 = 45, ou seja 4.5.
  function getClassRatingSummary($class) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT COUNT(*) AS total, SUM(rating) * 10 / COUNT(*) AS average_x10
       FROM Review
       WHERE fitness_class = ?'
    );
    $stmt->execute(array($class));
    return $stmt->fetch(); // COUNT devolve sempre uma linha; sem avaliações, total = 0
  }
?>
