<?php
  // Funções de acesso à tabela Equipment (equipamentos do ginásio).
  // Cada equipamento tem um nome, um tipo (Cardio, Strength, ...) e um estado:
  // 'Available' (disponível), 'In use' (em uso) ou 'Maintenance' (em manutenção).

  // Devolve todos os equipamentos, ordenados pelo tipo e, dentro de cada tipo, pelo nome
  // Usada em: equipment.php, para a tabela de equipamentos.
  // Impacto no site: quando a administração muda o estado de um equipamento, o membro vê-o logo nesta tabela.
  function getAllEquipment() {
    global $dbh;
    // ORDER BY type, name: primeiro agrupa pelo tipo, depois ordena pelo nome dentro do mesmo tipo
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
