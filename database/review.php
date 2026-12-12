<?php
  // Funções SQL sobre avaliações de aulas (Review).
  // Precisa de database/init.php incluído antes (usa a variável global $dbh).

  // ---------------------------------------------------------------------
  // Verificações (substituem o antigo trigger das avaliações)
  // ---------------------------------------------------------------------

  // Devolve true se o membro teve uma inscrição ativa em pelo menos uma
  // sessão desta aula
  function memberWasEnrolledInClass($member, $class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n
                           FROM Class_Enrollment JOIN Class_Session
                                ON Class_Session.session_id = Class_Enrollment.class_session
                           WHERE Class_Enrollment.member = ?
                             AND Class_Enrollment.status = ?
                             AND Class_Session.fitness_class = ?');
    $stmt->execute(array($member, 'Active', $class_id));
    $row = $stmt->fetch();
    return $row['n'] > 0;
  }

  // Devolve true se o membro já avaliou esta aula
  // (a base de dados também o impede com UNIQUE(member, fitness_class))
  function memberHasReviewedClass($member, $class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Review WHERE member = ? AND fitness_class = ?');
    $stmt->execute(array($member, $class_id));
    $row = $stmt->fetch();
    return $row['n'] > 0;
  }

  // ---------------------------------------------------------------------
  // Avaliar / apagar
  // ---------------------------------------------------------------------

  // Guarda a avaliação de um membro a uma aula, depois das verificações.
  // $comment pode ser vazio (fica NULL na base de dados).
  // Devolve uma mensagem de erro, ou null se correu bem.
  function addReview($member, $class_id, $rating, $comment) {
    global $dbh;

    if ($rating < 1 || $rating > 5) {
      return 'A classificação tem de ser entre 1 e 5.';
    }
    if (!memberWasEnrolledInClass($member, $class_id)) {
      return 'Só podes avaliar aulas em que estiveste inscrito.';
    }
    if (memberHasReviewedClass($member, $class_id)) {
      return 'Já avaliaste esta aula.';
    }

    if ($comment == '') {
      $comment = null;
    }
    $stmt = $dbh->prepare("INSERT INTO Review (comment, date, rating, member, fitness_class)
                           VALUES (?, date('now'), ?, ?, ?)");
    $stmt->execute(array($comment, $rating, $member, $class_id));
    return null;
  }

  // Apaga uma avaliação (ex.: o administrador remove uma avaliação imprópria)
  function deleteReview($review_id) {
    global $dbh;
    $stmt = $dbh->prepare('DELETE FROM Review WHERE review_id = ?');
    $stmt->execute(array($review_id));
  }

  // ---------------------------------------------------------------------
  // Listagens
  // ---------------------------------------------------------------------

  // Avaliações de uma aula, com o nome de quem avaliou (mais recentes primeiro)
  function getReviewsByClass($class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT Review.review_id, Review.comment, Review.date, Review.rating,
                                  Review.member, Review.fitness_class,
                                  User.name AS member_name
                           FROM Review JOIN User ON User.id = Review.member
                           WHERE Review.fitness_class = ?
                           ORDER BY Review.date DESC');
    $stmt->execute(array($class_id));
    return $stmt->fetchAll();
  }

  // Média das classificações de uma aula (null se ainda não tiver avaliações)
  function getAverageRating($class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT AVG(rating) AS average FROM Review WHERE fitness_class = ?');
    $stmt->execute(array($class_id));
    $row = $stmt->fetch();
    return $row['average'];
  }
?>
