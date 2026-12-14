<?php
  // Funções de acesso à tabela Nutrition_Consultation (consultas de nutrição).

  // Devolve as próximas consultas agendadas do membro, com o nome do nutricionista.
  function getUpcomingConsultationsByMember($member) {
    global $dbh;
    $stmt = $dbh->prepare(
      "SELECT Nutrition_Consultation.date, Nutrition_Consultation.start_time,
              Nutrition_Consultation.end_time, User.name AS nutritionist_name
       FROM Nutrition_Consultation
       JOIN User ON Nutrition_Consultation.nutritionist = User.id
       WHERE Nutrition_Consultation.member = ?
         AND Nutrition_Consultation.status = 'Scheduled'
         AND Nutrition_Consultation.date >= date('now')
       ORDER BY Nutrition_Consultation.date, Nutrition_Consultation.start_time"
    );
    // O nutricionista também é um User, por isso o JOIN com User dá o seu nome.
    $stmt->execute(array($member));
    return $stmt->fetchAll();
  }
?>
