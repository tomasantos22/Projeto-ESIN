<?php
  // Funções SQL sobre o equipamento do ginásio (Equipment).
  // Precisa de database/init.php incluído antes (usa a variável global $dbh).

  // Lista todo o equipamento (para os membros verem a disponibilidade)
  function getAllEquipment() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM Equipment ORDER BY type, name');
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Só o equipamento disponível (para escolher ao marcar um treino)
  function getAvailableEquipment() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM Equipment WHERE availability = ? ORDER BY type, name');
    $stmt->execute(array('Available'));
    return $stmt->fetchAll();
  }

  // Um equipamento pelo id (ou false se não existir)
  function getEquipmentById($equipment_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM Equipment WHERE equipment_id = ?');
    $stmt->execute(array($equipment_id));
    return $stmt->fetch();
  }

  // O administrador acrescenta um equipamento novo
  function insertEquipment($name, $type, $availability) {
    global $dbh;
    $stmt = $dbh->prepare('INSERT INTO Equipment (name, type, availability) VALUES (?, ?, ?)');
    $stmt->execute(array($name, $type, $availability));
  }

  // O administrador altera os dados de um equipamento
  function updateEquipment($equipment_id, $name, $type, $availability) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Equipment SET name = ?, type = ?, availability = ? WHERE equipment_id = ?');
    $stmt->execute(array($name, $type, $availability, $equipment_id));
  }

  // O administrador apaga um equipamento
  // (sai também dos treinos onde estava, pelo ON DELETE CASCADE)
  function deleteEquipment($equipment_id) {
    global $dbh;
    $stmt = $dbh->prepare('DELETE FROM Equipment WHERE equipment_id = ?');
    $stmt->execute(array($equipment_id));
  }
?>
