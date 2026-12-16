<?php
  // Funções de acesso à tabela Personal_Training_Session (treinos pessoais).

  // Devolve os próximos treinos pessoais agendados do membro, com o nome do treinador.
  function getUpcomingPersonalSessionsByMember($member) {  //Próximos treinos
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT Personal_Training_Session.date, Personal_Training_Session.start_time,
              Personal_Training_Session.end_time, User.name AS trainer_name
       FROM Personal_Training_Session
       JOIN User ON Personal_Training_Session.trainer = User.id
       WHERE Personal_Training_Session.member = ?
         AND Personal_Training_Session.status = 'Scheduled'
         AND Personal_Training_Session.date >= date('now')
       ORDER BY Personal_Training_Session.date, Personal_Training_Session.start_time"
    );
    // O treinador também é um User, por isso o JOIN com User dá o seu nome.
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }
?>
