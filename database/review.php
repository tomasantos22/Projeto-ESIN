<?php
  // Funções de acesso à tabela Review (avaliações das aulas, dos treinos pessoais e das consultas).
  // Cada avaliação é de uma só coisa: tem preenchida só uma das colunas fitness_class,
  // personal_session ou consultation (as outras ficam NULL).
  // Regras: só se pode avaliar o que se frequentou (estado 'Completed')
  // e cada membro só pode avaliar cada aula, treino ou consulta uma vez.
  // Todas estas funções são usadas pela página reviews.php e pela ação action_review.php.
  // O ficheiro está dividido em três partes: AULAS, TREINOS PESSOAIS e CONSULTAS DE NUTRIÇÃO.

  // ---------- AULAS ----------

  // Devolve as aulas que o membro já frequentou: tem uma inscrição concluída numa sessão concluída.
  // DISTINCT evita que a mesma aula apareça repetida quando o membro foi a várias sessões dela.
  // Impacto no site: são estas aulas que podem aparecer em "Por avaliar" (se ainda não foram avaliadas).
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
  // Impacto no site: uma aula já avaliada deixa de aparecer em "Por avaliar"
  // e uma segunda avaliação enviada à mão é recusada.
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
  // Impacto no site: a avaliação aparece em "As minhas avaliações" e conta para a média da aula.
  function insertClassReview($member, $class, $rating, $comment) {
    global $dbh;
    $stmt = $dbh->prepare(
      "INSERT INTO Review (comment, date, rating, member, fitness_class)
       VALUES (?, date('now'), ?, ?, ?)"
    );
    $stmt->execute(array($comment, $rating, $member, $class));
  }

  // Devolve as avaliações de aulas feitas pelo membro, da mais recente para a mais antiga
  // Impacto no site: linhas "Aula: ..." da tabela "As minhas avaliações".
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
  // Impacto no site: os comentários que aparecem no cartão de cada aula em "O que os membros acham".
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
  // (ROUND não foi dado nas aulas; a segunda casa decimal é cortada, por isso 4.25 aparece como 4.2.)
  // Impacto no site: a etiqueta "Média: 4.5 / 5" e o número de avaliações de cada aula.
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

  // ---------- TREINOS PESSOAIS ----------
  // (regra acrescentada pelo colega no constrains.php: o treino tem de ser do membro e estar concluído)
  // Estas funções fazem o mesmo que as das aulas, mas para os treinos. A diferença no site é que a média
  // e os comentários aparecem no cartão do TREINADOR (um treinador tem vários treinos avaliados).

  // Devolve os treinos concluídos do membro, com o nome do treinador
  function getCompletedPersonalSessionsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT Personal_Training_Session.personal_session_id, Personal_Training_Session.date,
              User.name AS trainer_name
       FROM Personal_Training_Session
       JOIN User ON Personal_Training_Session.trainer = User.id
       WHERE Personal_Training_Session.member = ?
         AND Personal_Training_Session.status = 'Completed'
       ORDER BY Personal_Training_Session.date DESC"
    );
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Verifica se um treino é deste membro e está concluído. Devolve true ou false.
  function hasCompletedPersonalSession($member, $session) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Personal_Training_Session
       WHERE personal_session_id = ? AND member = ? AND status = 'Completed'"
    );
    $stmt->execute(array($session, $member));
    $row = $stmt->fetch();
    if ($row['total'] > 0) {
      return true;
    }
    return false;
  }

  // Verifica se o membro já avaliou um treino. Devolve true ou false.
  function hasReviewedPersonalSession($member, $session) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT review_id FROM Review WHERE member = ? AND personal_session = ?');
    $stmt->execute(array($member, $session));
    $row = $stmt->fetch();
    if ($row == false) {
      return false;
    }
    return true;
  }

  // Grava a avaliação de um treino (só a coluna personal_session fica preenchida)
  function insertPersonalSessionReview($member, $session, $rating, $comment) {
    global $dbh;
    $stmt = $dbh->prepare(
      "INSERT INTO Review (comment, date, rating, member, personal_session)
       VALUES (?, date('now'), ?, ?, ?)"
    );
    $stmt->execute(array($comment, $rating, $member, $session));
  }

  // Devolve as avaliações de treinos feitas pelo membro (com a data do treino e o treinador)
  function getPersonalSessionReviewsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT User.name AS trainer_name, Personal_Training_Session.date AS session_date,
              Review.rating, Review.comment, Review.date
       FROM Review
       JOIN Personal_Training_Session ON Review.personal_session = Personal_Training_Session.personal_session_id
       JOIN User ON Personal_Training_Session.trainer = User.id
       WHERE Review.member = ?
       ORDER BY Review.date DESC'
    );
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Devolve as avaliações dos treinos de um treinador, com o nome do membro que avaliou.
  // O primeiro JOIN liga a avaliação ao treino (para saber o treinador),
  // o segundo liga a avaliação ao membro (para saber o nome).
  function getReviewsByTrainer($trainer) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT User.name, Review.rating, Review.comment, Review.date
       FROM Review
       JOIN Personal_Training_Session ON Review.personal_session = Personal_Training_Session.personal_session_id
       JOIN User ON Review.member = User.id
       WHERE Personal_Training_Session.trainer = ?
       ORDER BY Review.date DESC'
    );
    $stmt->execute(array($trainer));
    return $stmt->fetchAll();
  }

  // Número de avaliações dos treinos de um treinador e a média vezes 10 (como em getClassRatingSummary)
  function getTrainerRatingSummary($trainer) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT COUNT(*) AS total, SUM(Review.rating) * 10 / COUNT(*) AS average_x10
       FROM Review
       JOIN Personal_Training_Session ON Review.personal_session = Personal_Training_Session.personal_session_id
       WHERE Personal_Training_Session.trainer = ?'
    );
    $stmt->execute(array($trainer));
    return $stmt->fetch();
  }

  // ---------- CONSULTAS DE NUTRIÇÃO ----------
  // (regra acrescentada pelo colega no constrains.php: a consulta tem de ser do membro e estar concluída)
  // Iguais às dos treinos, mas para as consultas: a média e os comentários aparecem no cartão do NUTRICIONISTA.

  // Devolve as consultas concluídas do membro, com o nome do nutricionista
  function getCompletedConsultationsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT Nutrition_Consultation.consultation_id, Nutrition_Consultation.date,
              User.name AS nutritionist_name
       FROM Nutrition_Consultation
       JOIN User ON Nutrition_Consultation.nutritionist = User.id
       WHERE Nutrition_Consultation.member = ?
         AND Nutrition_Consultation.status = 'Completed'
       ORDER BY Nutrition_Consultation.date DESC"
    );
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Verifica se uma consulta é deste membro e está concluída. Devolve true ou false.
  function hasCompletedConsultation($member, $consultation) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT COUNT(*) AS total
       FROM Nutrition_Consultation
       WHERE consultation_id = ? AND member = ? AND status = 'Completed'"
    );
    $stmt->execute(array($consultation, $member));
    $row = $stmt->fetch();
    if ($row['total'] > 0) {
      return true;
    }
    return false;
  }

  // Verifica se o membro já avaliou uma consulta. Devolve true ou false.
  function hasReviewedConsultation($member, $consultation) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT review_id FROM Review WHERE member = ? AND consultation = ?');
    $stmt->execute(array($member, $consultation));
    $row = $stmt->fetch();
    if ($row == false) {
      return false;
    }
    return true;
  }

  // Grava a avaliação de uma consulta (só a coluna consultation fica preenchida)
  function insertConsultationReview($member, $consultation, $rating, $comment) {
    global $dbh;
    $stmt = $dbh->prepare(
      "INSERT INTO Review (comment, date, rating, member, consultation)
       VALUES (?, date('now'), ?, ?, ?)"
    );
    $stmt->execute(array($comment, $rating, $member, $consultation));
  }

  // Devolve as avaliações de consultas feitas pelo membro (com a data da consulta e o nutricionista)
  function getConsultationReviewsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT User.name AS nutritionist_name, Nutrition_Consultation.date AS consultation_date,
              Review.rating, Review.comment, Review.date
       FROM Review
       JOIN Nutrition_Consultation ON Review.consultation = Nutrition_Consultation.consultation_id
       JOIN User ON Nutrition_Consultation.nutritionist = User.id
       WHERE Review.member = ?
       ORDER BY Review.date DESC'
    );
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }

  // Devolve as avaliações das consultas de um nutricionista, com o nome do membro que avaliou
  function getReviewsByNutritionist($nutritionist) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT User.name, Review.rating, Review.comment, Review.date
       FROM Review
       JOIN Nutrition_Consultation ON Review.consultation = Nutrition_Consultation.consultation_id
       JOIN User ON Review.member = User.id
       WHERE Nutrition_Consultation.nutritionist = ?
       ORDER BY Review.date DESC'
    );
    $stmt->execute(array($nutritionist));
    return $stmt->fetchAll();
  }

  // Número de avaliações das consultas de um nutricionista e a média vezes 10
  function getNutritionistRatingSummary($nutritionist) {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT COUNT(*) AS total, SUM(Review.rating) * 10 / COUNT(*) AS average_x10
       FROM Review
       JOIN Nutrition_Consultation ON Review.consultation = Nutrition_Consultation.consultation_id
       WHERE Nutrition_Consultation.nutritionist = ?'
    );
    $stmt->execute(array($nutritionist));
    return $stmt->fetch();
  }
?>
