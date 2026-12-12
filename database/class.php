<?php
  // Funções SQL sobre aulas de grupo (Fitness_Class) e as suas sessões (Class_Session).
  // Precisa de database/init.php incluído antes (usa a variável global $dbh).

  // ---------------------------------------------------------------------
  // Aulas
  // ---------------------------------------------------------------------

  // Devolve uma página de aulas, com a média das avaliações de cada uma.
  // LEFT JOIN para aparecerem também as aulas ainda sem avaliações.
  function getClasses($page, $per_page) {
    global $dbh;
    $offset = ($page - 1) * $per_page;
    $stmt = $dbh->prepare('SELECT Fitness_Class.class_id, Fitness_Class.name, Fitness_Class.description,
                                  AVG(Review.rating) AS average_rating,
                                  COUNT(Review.review_id) AS number_of_reviews
                           FROM Fitness_Class LEFT JOIN Review
                                ON Review.fitness_class = Fitness_Class.class_id
                           GROUP BY Fitness_Class.class_id, Fitness_Class.name, Fitness_Class.description
                           ORDER BY Fitness_Class.name
                           LIMIT ? OFFSET ?');
    $stmt->execute(array($per_page, $offset));
    return $stmt->fetchAll();
  }

  // Número total de aulas (para saber quantas páginas há)
  function countClasses() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Fitness_Class');
    $stmt->execute();
    $row = $stmt->fetch();
    return $row['n'];
  }

  // Pesquisa aulas pelo nome (ex.: "yo" encontra "Yoga")
  function searchClasses($name) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT class_id, name, description FROM Fitness_Class
                           WHERE name LIKE ? ORDER BY name');
    $stmt->execute(array('%' . $name . '%'));
    return $stmt->fetchAll();
  }

  // Lista de todas as aulas (id e nome), útil para os <select> dos formulários
  function getAllClasses() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT class_id, name FROM Fitness_Class ORDER BY name');
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Devolve uma aula pelo id, com o nome do administrador responsável
  function getClassById($class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT Fitness_Class.class_id, Fitness_Class.name,
                                  Fitness_Class.description, Fitness_Class.administrator,
                                  User.name AS administrator_name
                           FROM Fitness_Class JOIN User ON User.id = Fitness_Class.administrator
                           WHERE Fitness_Class.class_id = ?');
    $stmt->execute(array($class_id));
    return $stmt->fetch();
  }

  // Cria uma aula nova; $administrator é o id do administrador que a criou
  function insertClass($name, $description, $administrator) {
    global $dbh;
    $stmt = $dbh->prepare('INSERT INTO Fitness_Class (name, description, administrator) VALUES (?, ?, ?)');
    $stmt->execute(array($name, $description, $administrator));
    return $dbh->lastInsertId();
  }

  // Altera o nome e a descrição de uma aula
  function updateClass($class_id, $name, $description) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Fitness_Class SET name = ?, description = ? WHERE class_id = ?');
    $stmt->execute(array($name, $description, $class_id));
  }

  // Apaga uma aula (as sessões, inscrições, atribuições e avaliações
  // dessa aula são apagadas pelo ON DELETE CASCADE)
  function deleteClass($class_id) {
    global $dbh;
    $stmt = $dbh->prepare('DELETE FROM Fitness_Class WHERE class_id = ?');
    $stmt->execute(array($class_id));
  }

  // ---------------------------------------------------------------------
  // Sessões
  // ---------------------------------------------------------------------

  // Número de inscrições ativas numa sessão
  function countActiveEnrollments($session_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM Class_Enrollment
                           WHERE class_session = ? AND status = ?');
    $stmt->execute(array($session_id, 'Active'));
    $row = $stmt->fetch();
    return $row['n'];
  }

  // Sessões de uma aula, com o número de inscrições ativas de cada uma
  function getSessionsByClass($class_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM Class_Session
                           WHERE fitness_class = ?
                           ORDER BY date, start_time');
    $stmt->execute(array($class_id));
    $sessions = $stmt->fetchAll();

    // Acrescenta a cada sessão o número de inscritos
    foreach ($sessions as $key => $session) {
      $sessions[$key]['enrolled'] = countActiveEnrollments($session['session_id']);
    }
    return $sessions;
  }

  // Devolve uma sessão pelo id, com o nome da aula
  function getSessionById($session_id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT Class_Session.session_id, Class_Session.date,
                                  Class_Session.start_time, Class_Session.end_time,
                                  Class_Session.capacity, Class_Session.status,
                                  Class_Session.fitness_class,
                                  Fitness_Class.name AS class_name
                           FROM Class_Session JOIN Fitness_Class
                                ON Fitness_Class.class_id = Class_Session.fitness_class
                           WHERE Class_Session.session_id = ?');
    $stmt->execute(array($session_id));
    return $stmt->fetch();
  }

  // Cria uma sessão nova de uma aula (começa sempre como 'Scheduled')
  function insertSession($class_id, $date, $start_time, $end_time, $capacity) {
    global $dbh;
    $stmt = $dbh->prepare('INSERT INTO Class_Session (date, start_time, end_time, capacity, status, fitness_class)
                           VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute(array($date, $start_time, $end_time, $capacity, 'Scheduled', $class_id));
    return $dbh->lastInsertId();
  }

  // Muda o estado de uma sessão ('Scheduled', 'Completed' ou 'Cancelled')
  function updateSessionStatus($session_id, $status) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE Class_Session SET status = ? WHERE session_id = ?');
    $stmt->execute(array($status, $session_id));
  }
?>
