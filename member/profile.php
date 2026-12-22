<?php
  // Página do perfil do membro: mostra os seus dados, deixa alterá-los
  // (nome, telefone e email) e deixa mudar a palavra-passe.
  // Chega-se aqui pelo botão "O meu perfil" do painel. Tem dois formulários:
  //   "Guardar alterações"  -> action_edit_profile.php
  //   "Mudar palavra-passe" -> action_change_password.php
  // As duas ações voltam a esta página com uma mensagem de sucesso ou de erro.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');
  // ADAPTAÇÃO AO CÓDIGO: csrfField() escreve o campo escondido com o token CSRF
  require_once('../includes/csrf.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/user.php'); // getMemberProfile

  // Id do membro com sessão iniciada: cada membro só vê e altera o seu próprio perfil
  $member_id = $_SESSION['user_id'];

  $error_msg = null;
  try {
    $profile = getMemberProfile($member_id); //Dados de User e de Member
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar o perfil. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'O meu perfil';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: mensagens guardadas na sessão (ex.: "Perfil atualizado.")
  foreach (takeMessages() as $message) {
?>
  <p class="<?php echo e($message['type']) ?>"><?php echo e($message['text']) ?></p>
<?php } ?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>O meu perfil</h1>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else { //Se tudo estiver bem, mostra os dados e os dois formulários?>

  <!-- 1. Os dados atuais do membro -->
  <!-- Aqui a tabela é "deitada": o título de cada linha (th) fica à esquerda e o valor (td) à direita -->
  <section class="member-section">
    <h2>Os meus dados</h2>
    <table class="member-table">
      <tr>
        <th>Nome</th>
        <td><?php echo e($profile['name']) ?></td>
      </tr>
      <tr>
        <th>Email</th>
        <td><?php echo e($profile['email']) ?></td>
      </tr>
      <tr>
        <th>Telefone</th>
        <td>
          <?php if ($profile['phone'] == null) { //O telefone é opcional?>
            <span class="member-note">Não indicado</span>
          <?php } else { ?>
            <?php echo e($profile['phone']) ?>
          <?php } ?>
        </td>
      </tr>
      <tr>
        <!-- Data de inscrição no ginásio (tabela Member); o membro não a pode alterar -->
        <th>Membro desde</th>
        <td><?php echo e($profile['registration_date']) ?></td>
      </tr>
    </table>
  </section>

  <!-- 2. Formulário para alterar os dados (já vem preenchido com os valores atuais) -->
  <section class="member-section">
    <h2>Alterar os meus dados</h2>
    <form class="member-form" action="action_edit_profile.php" method="post">
      <?php csrfField(); //campo escondido com o token CSRF?>
      <!-- value= põe o valor atual dentro do campo, passado por e() para não partir o HTML (XSS).
           maxlength e required são só uma ajuda no browser: a ação volta a verificar tudo no servidor. -->
      <div>
        <label for="name">Nome</label>
        <input type="text" id="name" name="name" value="<?php echo e($profile['name']) ?>" maxlength="100" required>
      </div>
      <div>
        <!-- type="email": o browser já avisa se faltar o @ -->
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?php echo e($profile['email']) ?>" maxlength="254" required>
      </div>
      <div>
        <!-- type="tel": nos telemóveis abre o teclado numérico; sem required porque é opcional -->
        <label for="phone">Telefone (opcional)</label>
        <input type="tel" id="phone" name="phone" value="<?php echo e($profile['phone']) ?>" maxlength="30">
      </div>
      <button class="member-button">Guardar alterações</button>
    </form>
  </section>

  <!-- 3. Formulário para mudar a palavra-passe -->
  <!-- type="password" esconde o que se escreve; os campos vêm sempre vazios (nunca mostramos a palavra-passe) -->
  <section class="member-section">
    <h2>Mudar a palavra-passe</h2>
    <form class="member-form" action="action_change_password.php" method="post">
      <?php csrfField(); //campo escondido com o token CSRF?>
      <div>
        <!-- Pedimos a atual para que, se alguém usar o computador com a sessão aberta, não a possa mudar -->
        <label for="current_password">Palavra-passe atual</label>
        <input type="password" id="current_password" name="current_password" required>
      </div>
      <div>
        <label for="new_password">Nova palavra-passe (mínimo 8 caracteres)</label>
        <input type="password" id="new_password" name="new_password" minlength="8" required>
      </div>
      <div>
        <!-- Escrever duas vezes evita gravar uma palavra-passe com um erro de escrita -->
        <label for="confirm_password">Confirmar a nova palavra-passe</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
      </div>
      <button class="member-button">Mudar palavra-passe</button>
    </form>
  </section>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
