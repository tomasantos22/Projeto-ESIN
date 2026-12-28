<?php
  // Ação: alterar o nome, o email e o telefone do membro.
  // Recebe o formulário (POST) da página do perfil, valida os dados,
  // grava na base de dados e volta ao perfil com uma mensagem.
  // As validações são feitas por ordem: se uma falhar, nada é gravado.

  // ADAPTAÇÃO AO CÓDIGO: sessão, papéis, addMessage() e redirect()
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: verifyCsrf() faz o mesmo que o verify_csrf() do exemplo das aulas
  require_once('../includes/csrf.php');

  requireRole('member'); // ADAPTAÇÃO AO CÓDIGO: só membros
  verifyCsrf();          // recusa o pedido se não vier do nosso formulário (proteção CSRF)

  $dbh = getDatabaseConnection(); // ADAPTAÇÃO AO CÓDIGO: ligação à base de dados

  require_once('../database/user.php'); // getUserByEmail, updateUserProfile

  // Só se pode alterar o próprio perfil: o id vem da sessão, nunca do formulário
  $member_id = $_SESSION['user_id'];

  // Os três campos têm de ter chegado (o telefone pode vir vazio, mas o campo tem de existir)
  if (!isset($_POST['name']) || !isset($_POST['email']) || !isset($_POST['phone'])) {
    addMessage('error', 'Preenche todos os campos.');
    redirect('/member/profile.php');
  }
  $name = $_POST['name'];
  $email = $_POST['email'];
  $phone = $_POST['phone'];

  // 1. Nome: obrigatório e no máximo 100 caracteres
  if (strlen($name) == 0 || strlen($name) > 100) {
    addMessage('error', 'Escreve um nome com até 100 caracteres.');
    redirect('/member/profile.php');
  }

  // 2. Email: formato nome@exemplo.pt, só com minúsculas, no máximo 254 caracteres.
  //    preg_match valida o formato com uma expressão regular (slides de Web Security, "Validate input").
  //    Só aceitamos minúsculas porque o login do colega procura o email em minúsculas.
  //    Impacto: se aceitássemos maiúsculas, o membro deixava de conseguir entrar com o novo email.
  //    Leitura da expressão: ^ início; [a-z0-9._-]+ uma ou mais letras, algarismos, ponto, _ ou -;
  //    @; depois o domínio; \. um ponto; [a-z]+ a terminação (pt, com...); $ fim.
  if (!preg_match("/^[a-z0-9._-]+@[a-z0-9.-]+\.[a-z]+$/", $email) || strlen($email) > 254) {
    addMessage('error', 'Escreve um email válido, só com letras minúsculas (ex.: nome@exemplo.pt).');
    redirect('/member/profile.php');
  }

  // 3. Telefone: opcional; se vier, só algarismos, espaços e "+", no máximo 30 caracteres
  //    O * (em vez de +) deixa o texto estar vazio, porque o telefone é opcional.
  if (!preg_match("/^[0-9 +]*$/", $phone) || strlen($phone) > 30) {
    addMessage('error', 'O telefone só pode ter algarismos, espaços e "+" (até 30 caracteres).');
    redirect('/member/profile.php');
  }
  if (strlen($phone) == 0) {
    $phone = null; //Telefone vazio fica guardado como NULL, como no registo do colega
  }

  try {
    // 4. O email não pode ser de outro utilizador (a coluna email é UNIQUE)
    //    Se o email encontrado for do próprio membro (não o mudou), está tudo bem.
    $other = getUserByEmail($email);
    if ($other != false && $other['id'] != $member_id) {
      addMessage('error', 'Este email já está a ser usado por outra conta.');
      redirect('/member/profile.php');
    }

    // 5. Gravar
    updateUserProfile($member_id, $name, $phone, $email);
  } catch (PDOException $e) {
    addMessage('error', 'Não foi possível guardar as alterações. Tente novamente.');
    redirect('/member/profile.php');
  }

  // Impacto no site: o novo nome aparece no "Olá, ..." do painel e o novo email passa a ser o do login
  addMessage('success', 'Perfil atualizado.');
  redirect('/member/profile.php');
?>
