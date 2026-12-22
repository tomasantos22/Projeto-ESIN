<?php
  // Página dos equipamentos: mostra todos os equipamentos do ginásio,
  // o tipo de cada um e se está disponível, em uso ou em manutenção.
  // Chega-se aqui pelo botão "Equipamentos" do painel. O membro só consulta:
  // quem muda o estado dos equipamentos é a administração. Por isso não há formulários nem token CSRF.

  // ADAPTAÇÃO AO CÓDIGO: o auth.php inicia a sessão e dá acesso às funções do colega
  require_once('../includes/auth.php');

  // ADAPTAÇÃO AO CÓDIGO: só membros com sessão iniciada podem ver esta página
  requireRole('member');

  // ADAPTAÇÃO AO CÓDIGO: ligação criada pelo db.php, guardada em $dbh para as funções de database/
  $dbh = getDatabaseConnection();

  require_once('../database/equipment.php'); // getAllEquipment

  $error_msg = null;
  try {
    $equipment = getAllEquipment(); //Lista de todos os equipamentos
  } catch (PDOException $e) {  //Se algo correr mal, em vez de dar erro no site, aparece a mensagem
    $error_msg = 'Não foi possível carregar os equipamentos. Tente novamente mais tarde.';
  }

  // ADAPTAÇÃO AO CÓDIGO: variáveis usadas pelo header.php
  $pageTitle = 'Equipamentos';
  $mainClass = 'member-main';
  require_once('../templates/header.php');
?>

<p><a href="dashboard.php">&larr; Voltar ao painel</a></p>
<h1>Equipamentos</h1>
<p>Vê os equipamentos do ginásio e se estão disponíveis.</p>

<?php if ($error_msg != null) { //Se houver erro, mostra a mensagem?>

  <p class="error"><?php echo e($error_msg) ?></p>

<?php } else if (count($equipment) == 0) { //Não houve erro, mas não há equipamentos?>

  <p>Ainda não existem equipamentos.</p>

<?php } else { //Se tudo estiver bem, mostra a tabela?>

  <table class="member-table">
    <tr>
      <th>Equipamento</th>
      <th>Tipo</th>
      <th>Estado</th>
    </tr>
    <?php foreach ($equipment as $item) { //Uma linha por equipamento?>
      <tr>
        <td><?php echo e($item['name']) ?></td>
        <td><?php echo e($item['type']) ?></td>
        <td>
          <?php
            // Traduz o estado guardado na base de dados (em inglês) para português.
            // Disponível fica a verde, em manutenção fica a vermelho.
            if ($item['availability'] == 'Available') {
          ?>
            <span class="member-ok">Disponível</span> <!-- member-ok (CSS): verde e a negrito -->
          <?php } else if ($item['availability'] == 'Maintenance') { ?>
            <span class="member-full">Em manutenção</span> <!-- member-full (CSS): vermelho e a negrito -->
          <?php } else { //O único outro estado possível é 'In use'?>
            Em uso
          <?php } ?>
        </td>
      </tr>
    <?php } ?>
  </table>

<?php } //Fecha o "else" do erro?>

<?php
  // ADAPTAÇÃO AO CÓDIGO: o footer.php fecha a página aberta no header.php
  require_once('../templates/footer.php');
?>
