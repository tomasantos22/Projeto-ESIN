<?php
  // Ação: mudar a palavra-passe do membro.
  // Pede a palavra-passe atual (para confirmar que é mesmo o dono da conta),
  // guarda só o hash da nova (password_hash) e volta ao perfil com uma mensagem.
  // password_hash() e password_verify() são dos slides de Web Security (password hashing).

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: verifyCsrf() faz o mesmo que o verify_csrf() do exemplo das aulas
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/user.php'); // getPasswordHash, updatePasswordHash

  // Só se muda a palavra-passe do próprio membro com sessão iniciada
  $member_id = $_SESSION['user_id'];

  // Os três campos têm de ter chegado
  if (!isset($_POST['current_password']) || !isset($_POST['new_password']) || !isset($_POST['confirm_password'])) {
    addMessage('error', 'Preenche todos os campos.');
    redirect('/member/profile.php');
  }
  $current = $_POST['current_password'];
  $new = $_POST['new_password'];
  $confirm = $_POST['confirm_password'];

  // 1. A nova palavra-passe tem de ter pelo menos 8 caracteres (a mesma regra do registo do colega)
  if (strlen($new) < 8) {
    addMessage('error', 'A nova palavra-passe tem de ter pelo menos 8 caracteres.');
    redirect('/member/profile.php');
  }

  // 2. A confirmação tem de ser igual à nova palavra-passe
  if ($new != $confirm) {
    addMessage('error', 'A confirmação não é igual à nova palavra-passe.');
    redirect('/member/profile.php');
  }

  try {
    // 3. A palavra-passe atual tem de estar certa.
    //    password_verify compara o que foi escrito com o hash guardado (a palavra-passe nunca é guardada em texto).
    if (!password_verify($current, getPasswordHash($member_id))) {
      addMessage('error', 'A palavra-passe atual está errada.');
      redirect('/member/profile.php');
    }

    // 4. Guardar o hash da nova palavra-passe.
    //    password_hash gera um "salt" aleatório e o hash bcrypt (PASSWORD_DEFAULT).
    updatePasswordHash($member_id, password_hash($new, PASSWORD_DEFAULT));
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível mudar a palavra-passe. Tente novamente.');
    redirect('/member/profile.php');
  }

  // Impacto no site: a partir de agora, o login só aceita a nova palavra-passe
  addMessage('success', 'Palavra-passe alterada.');
  redirect('/member/profile.php');
?>
