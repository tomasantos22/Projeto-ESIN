<?php
  // Funções de acesso à tabela User.
  // A tabela User guarda os dados comuns a todos (membros, treinadores, nutricionistas, administradores):
  // nome, telefone, email e o hash da palavra-passe.

  // cada função usa a ligação $dbh, que a página cria antes de incluir este ficheiro.

  // Devolve os dados de um utilizador (sem a password) a partir do seu id
  // Usada em: dashboard.php, para escrever "Olá, Nome".
  function getUserById($id) {
    global $dbh; // usa a variável $dbh criada fora da função
    $stmt = $dbh->prepare('SELECT id, name, phone, email FROM User WHERE id = ?'); // o ? evita SQL injection(mistura), no fundo dá-me o id, o nome, o telefone e o email do utilizador com este id
    $stmt->execute(array($id));
    return $stmt->fetch(); // devolve uma linha (array associativo) ou false se não existir
  }

  // Devolve os dados do perfil de um membro: os dados de User e a data de inscrição no ginásio (Member)
  // Usada em: profile.php, para a tabela "Os meus dados" e para preencher o formulário de alteração.
  function getMemberProfile($id) {
    global $dbh;
    // O JOIN junta a linha de User com a linha de Member do mesmo id (o membro também é um User)
    $stmt = $dbh->prepare(
      'SELECT User.name, User.phone, User.email, Member.registration_date
       FROM User
       JOIN Member ON User.id = Member.id
       WHERE User.id = ?'
    );
    $stmt->execute(array($id));
    return $stmt->fetch();
  }

  // Procura um utilizador pelo email. Devolve a linha (com o id) ou false.
  // Serve para não deixar dois utilizadores com o mesmo email (a coluna email é UNIQUE).
  // Usada em: action_edit_profile.php.
  // Impacto no site: se o email já for de outra conta, o membro vê uma mensagem de erro em vez de um erro da base de dados.
  function getUserByEmail($email) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT id FROM User WHERE email = ?');
    $stmt->execute(array($email));
    return $stmt->fetch();
  }

  // Atualiza o nome, o telefone e o email de um utilizador
  // Usada em: action_edit_profile.php.
  // Impacto no site: o novo nome aparece logo no painel ("Olá, ...") e o novo email passa a ser o do login.
  function updateUserProfile($id, $name, $phone, $email) {
    global $dbh;
    // Os quatro ? são substituídos pela ordem do array: nome, telefone, email e, por fim, o id do WHERE
    $stmt = $dbh->prepare('UPDATE User SET name = ?, phone = ?, email = ? WHERE id = ?');
    $stmt->execute(array($name, $phone, $email, $id));
  }

  // Devolve o hash da palavra-passe guardado na base de dados (para o password_verify)
  // Usada em: action_change_password.php, para confirmar a palavra-passe atual.
  function getPasswordHash($id) {
    global $dbh;
    $stmt = $dbh->prepare('SELECT password_hash FROM User WHERE id = ?');
    $stmt->execute(array($id));
    $row = $stmt->fetch();
    return $row['password_hash'];
  }

  // Guarda o hash de uma palavra-passe nova (nunca a palavra-passe em texto)
  // Usada em: action_change_password.php.
  // Impacto no site: a partir daqui o login só aceita a palavra-passe nova.
  function updatePasswordHash($id, $hash) {
    global $dbh;
    $stmt = $dbh->prepare('UPDATE User SET password_hash = ? WHERE id = ?');
    $stmt->execute(array($hash, $id));
  }
?>
