<?php
  // Funções de acesso à tabela Equipment (equipamentos do ginásio).

  // Devolve todos os equipamentos, ordenados pelo tipo e, dentro de cada tipo, pelo nome
  function getAllEquipment() {
    global $dbh;
    $stmt = $dbh->prepare(
      'SELECT equipment_id, name, type, availability
       FROM Equipment
       ORDER BY type, name'
    );
    // Não tem ? porque não depende de nenhum valor
    $stmt->execute();
    return $stmt->fetchAll();
  }
?>
