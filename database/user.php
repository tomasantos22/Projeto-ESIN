<?php
  // Funções SQL sobre utilizadores: login, registo, dados pessoais e papéis.
  // Precisa de database/init.php incluído antes (usa a variável global $dbh).

  // Devolve o utilizador com este email (ou false se não existir)
  function getUserByEmail($email) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM User WHERE email = ?');
    $stmt->execute(array($email));
    return $stmt->fetch();
  }

  // Devolve o utilizador com este id (ou false se não existir)
  function getUserById($id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT * FROM User WHERE id = ?');
    $stmt->execute(array($id));
    return $stmt->fetch();
  }

  // Verifica o email e a password no login.
  // Devolve os dados do utilizador se estiverem certos, ou false se não.
  function checkCredentials($email, $password) {
    $user = getUserByEmail($email);
    // password_verify compara a password escrita com o hash guardado
    if ($user && password_verify($password, $user['password_hash'])) {
      return $user;
    }
    return false;
  }

  // Devolve true se já existir um utilizador com este email
  // ($except_id serve para ignorar o próprio utilizador quando edita o perfil)
  function emailExists($email, $except_id = 0) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM User WHERE email = ? AND id <> ?');
    $stmt->execute(array($email, $except_id));
    $row = $stmt->fetch();
    return $row['n'] > 0;
  }

  // Regista um novo utilizador. Quem se regista no site fica logo como membro.
  // A password nunca é guardada em texto: guarda-se o hash (password_hash).
  // As duas inserções são feitas numa transação: ou ficam as duas, ou nenhuma.
  // Devolve o id do novo utilizador.
  function insertUser($name, $phone, $email, $password) {
    global $dbh;
    $dbh->beginTransaction();
    try {
      $stmt = $dbh->prepare('INSERT INTO User (name, phone, email, password_hash) VALUES (?, ?, ?, ?)');
      $stmt->execute(array($name, $phone, $email, password_hash($password, PASSWORD_DEFAULT)));
      $id = $dbh->lastInsertId();

      // date('now') é a data de hoje dada pelo SQLite
      $stmt = $dbh->prepare("INSERT INTO Member (id, registration_date) VALUES (?, date('now'))");
      $stmt->execute(array($id));

      $dbh->commit();
      return $id;
    } catch (PDOException $e) {
      // Se alguma inserção falhar, desfaz tudo e passa o erro a quem chamou
      $dbh->rollBack();
      throw new Exception($e->getMessage());
    }
  }

  // Altera o nome, o telefone e o email de um utilizador
  function updateUserInfo($id, $name, $phone, $email) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE User SET name = ?, phone = ?, email = ? WHERE id = ?');
    $stmt->execute(array($name, $phone, $email, $id));
  }

  // Altera a password de um utilizador (guarda o novo hash)
  function updatePassword($id, $password) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE User SET password_hash = ? WHERE id = ?');
    $stmt->execute(array(password_hash($password, PASSWORD_DEFAULT), $id));
  }

  // Lista todos os utilizadores (para a página de gestão do administrador)
  function getAllUsers() {
    global $dbh;
    $stmt = $dbh->prepare('SELECT id, name, phone, email FROM User ORDER BY name');
    $stmt->execute();
    return $stmt->fetchAll();
  }

  // Apaga um utilizador. Graças ao ON DELETE CASCADE, os seus papéis,
  // inscrições, marcações e avaliações também são apagados.
  function deleteUser($id) {
    global $dbh;
    $stmt = $dbh->prepare('DELETE FROM User WHERE id = ?');
    $stmt->execute(array($id));
  }

  // ---------------------------------------------------------------------
  // Papéis (Member, Trainer, Nutritionist, Administrator)
  // ---------------------------------------------------------------------

  // Devolve true se o utilizador tiver este papel.
  // O nome da tabela não pode ser passado com "?", por isso só se aceitam
  // os 4 nomes desta lista (assim não há SQL injection).
  function userHasRole($id, $role) {
    global $dbh;
    $roles = array('Member', 'Trainer', 'Nutritionist', 'Administrator');
    if (!in_array($role, $roles)) {
      return false;
    }
    $stmt = $dbh->prepare('SELECT COUNT(*) AS n FROM ' . $role . ' WHERE id = ?');
    $stmt->execute(array($id));
    $row = $stmt->fetch();
    return $row['n'] > 0;
  }

  // Devolve um array com todos os papéis do utilizador, ex.: array('Member', 'Trainer')
  function getUserRoles($id) {
    $result = array();
    foreach (array('Member', 'Trainer', 'Nutritionist', 'Administrator') as $role) {
      if (userHasRole($id, $role)) {
        $result[] = $role;
      }
    }
    return $result;
  }

  // Dá o papel de membro a um utilizador que ainda não o tenha
  function makeMember($id) {
    global $dbh;
    $stmt = $dbh->prepare("INSERT INTO Member (id, registration_date) VALUES (?, date('now'))");
    $stmt->execute(array($id));
  }

  // Dá privilégios de administrador a um utilizador
  function makeAdministrator($id) {
    global $dbh;
    $stmt = $dbh->prepare('INSERT INTO Administrator (id) VALUES (?)');
    $stmt->execute(array($id));
  }

  // Tira os privilégios de administrador a um utilizador
  function removeAdministrator($id) {
    global $dbh;
    $stmt = $dbh->prepare('DELETE FROM Administrator WHERE id = ?');
    $stmt->execute(array($id));
  }
?>
