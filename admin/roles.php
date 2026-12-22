<?php
// VISTA: só MOSTRA dados. Quem altera são action_add_role.php e action_remove_role.php.
//ABRE PHP, TIPAGEM ESTRITA, AUTENTICACAO E HELPERS, HELPERS CSRF, PERFIL ADMIN E ABRE LIGACAO BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// BUSCA TODOS OS UTILIZADORES PARA O SELECT DE ESCOLHA
$users = $db->query('SELECT id, name FROM User ORDER BY name')->fetchAll();

// Utilizador escolhido: /admin/roles.php?user=3
$selected = null; //POR DEFEITO NENHUM UTILIZADOR ESTA SELECIONADO
$userId = filter_input(INPUT_GET, 'user', FILTER_VALIDATE_INT); //LE E VALIDA O ID
if ($userId !== false && $userId !== null) { //SE FOR INTEIRO VALIDO, CARREGA ID NAME E EMAIL DE USER EM $SELECTED OU NULL
    $stmt = $db->prepare('SELECT id, name, email FROM User WHERE id = ?');
    $stmt->execute([$userId]);
    $selected = $stmt->fetch() ?: null;
}

// Para cada papel, vamos buscar a linha do utilizador (ou false se não tiver esse papel).
// Cada papel é uma tabela com o mesmo id do User.
$roleData = []; //VAI GUARDAR O DETALHE DE CADA PAPEL PARA O UTILIZADOR SELECIONADO
if ($selected) { //SO CONSULTA TABELAS DE PAPEIS SE EXISTIR UTILIZADOR SELECIONADO
    $queries = [ //DEFINE UMA CONSULTA PARAMETRIZADA POR PAPEL (MEMBER TRAINER NUTRICIONIST ADMINISTRADOR) USANDO SEMPRE WHERE ID=?
        'member'       => 'SELECT registration_date FROM Member WHERE id = ?',
        'trainer'      => 'SELECT specialization FROM Trainer WHERE id = ?',
        'nutritionist' => 'SELECT specialization FROM Nutritionist WHERE id = ?',
        'admin'        => 'SELECT id FROM Administrator WHERE id = ?',
    ];
    foreach ($queries as $role => $sql) { //GUARDA O ARRAY DE DADOS SE O UTILIZADOR TIVER O PAPEL OU FALSE SE NAO TIVER
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected['id']]);
        $roleData[$role] = $stmt->fetch();   // array se tem o papel, false se não tem
    }
}

$roleLabels = [ //MAPEIA AS CHAVES INTERNAS PARA ROTULOS EM PORTUGUES
    'member'       => 'Membro',
    'trainer'      => 'Treinador',
    'nutritionist' => 'Nutricionista',
    'admin'        => 'Administrador',
];

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Papéis';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Papéis dos utilizadores</h1> <!-- TITULO PRINCIPAL -->
<p class="admin-note">Um utilizador pode ter vários papéis, mas tem de ter pelo menos um.</p> <!-- NOTA EXPLICATIVA -->

<!--   Escolher o utilizador: GET, só lê dados-->
<form method="get" class="admin-filters">
    <select name="user"> <!-- DROPDOWN COM O NOME DO PARAMETRO USER NO GET-->
        <?php foreach ($users as $user): ?> <!-- CICLO POR UTILIZADORES, OPCAO COM ID NUMERIO COMO VALOR, MARCA SELECTED SE FOR O UTILIZADOR ATUALMENTE ESCOLHIDO E FECHA TAG -->
            <option value="<?= (int) $user['id'] ?>" 
                <?= $selected && (int) $selected['id'] === (int) $user['id'] ? 'selected' : '' ?>>
                <?= e($user['name']) ?> <!-- TEXTO VISIVEL COM O NOME ESCAPADO CONTRA XSS -->
            </option>
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Ver papéis</button> <!-- BOTAO QUE DIZ VER PAPEIS QUE VAI SUBEMTER O GET -->
</form>

<?php if ($selected): ?> <!-- TITULO PRINCIPALSO RENDERIZA O DETALHE E A TABELA SE HOUVER UTILIZADOR SELECIONADO
<h2><?= e($selected['name']) ?> <span class="admin-note"><?= e($selected['email']) ?></span></h2> <!-- MOSTRA O NOME E EMAIL ESCAPADOS DO UTILIZADOR ESCOLHIDO -->

<!-- TABELA -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Papel</th><th>Estado</th><th>Detalhe</th><th>Ação</th> <!-- 4 COLUNAS -->
        </tr>
        <?php foreach ($roleLabels as $role => $label): ?> <!-- CICLO PELOS 4 PAPEIS -->
            <?php $data = $roleData[$role]; ?> <!-- ATALHO PARA O RESULTADO DO PAPEL ATUAL (ARRAY OU FALSE) -->
            <tr>
                <td><?= e($label) ?></td> <!-- COLUNA COM O NOME DO PAPEL ESCAPADO -->
                <td>
                    <?php if ($data !== false): ?> <!-- ETIQUETA VERDE "TEM" SE HPUVER REGISTO OU "NAO TEM" SE FOR FALSE-->
                        <span class="admin-badge badge-ok">Tem</span>
                    <?php else: ?>
                        <span class="admin-badge badge-muted">Não tem</span>
                    <?php endif; ?>
                </td>
                <td> <!-- COLUNA DE DETALHE, MOSTRA DATAA DE ADESAO(MEMBRO) OU A ESPECIALIZACAO (TREINADOR/NUTRICIONISTA)-->
                    <?php if ($data !== false && isset($data['registration_date'])): ?> 
                        Membro desde <?= e($data['registration_date']) ?>
                    <?php elseif ($data !== false && isset($data['specialization'])): ?>
                        <?= e($data['specialization']) ?>
                    <?php endif; ?>
                </td>
                <td> <!-- COLUNA ACAO-->
                    <?php if ($data !== false): ?> <!-- 1: O TULIZADOR JA TEM PAPEIS LOGO A ACAO É REMOVER-->
                        <!-- FORMULARIO POST PARA REMOCAO COM CONFIRMACAO NO BROWSER-->
                        <form method="post" action="/admin/action_remove_role.php" class="admin-inline"
                              onsubmit="return confirm('Remover este papel apaga também os dados que dependem dele (inscrições, treinos, consultas, atribuições...). Continuar?');">
                            <?php csrfField(); ?> <!-- CAMPO OCULTO COM TOKEN CSRF-->
                            <input type="hidden" name="user_id" value="<?= (int) $selected['id'] ?>"> <!-- ENVIA CHAVE OCULTA DO PAPEL A REMOVER -->
                            <input type="hidden" name="role" value="<?= e($role) ?>">
                            <button class="admin-button admin-button-small admin-button-danger" type="submit">Remover</button> <!-- BOTAO VERMELHO DE REMOCAO-->
                        </form>

                        <!-- 2:NAO TEM PAPEL E É TRAINER OU NUTRICIONIST-->
                    <?php elseif ($role === 'trainer' || $role === 'nutritionist'): ?>
                        <!-- FORMULARIO POST PARA ADICIONAR PAPEL EM CAMPOS EXTRA-->
                        <form method="post" action="/admin/action_add_role.php">
                            <?php csrfField(); ?> <!-- TOKEN CSRF-->
                            <input type="hidden" name="user_id" value="<?= (int) $selected['id'] ?>">  <!-- ID DO UTILIZADOR E PAPEL A ADICIONAR QUE SAO ENVIADOS ESCONDIDOS POR POST-->
                            <input type="hidden" name="role" value="<?= e($role) ?>">
                            <input name="specialization" maxlength="100" placeholder="Especialização" required> <!-- CAMPO OBRIGATORIO DE ESPECIALIZACAO-->
                            <textarea name="biography" rows="2" maxlength="1000" placeholder="Biografia" required></textarea> <!-- CAMPO OBRIGATORIO DE BIOGRAFIA-->
                            <button class="admin-button admin-button-small" type="submit">Adicionar</button> <!-- BOTAO ADICIONAR-->
                        </form>

                    <?php else: ?>
                       <!-- 3: NAO TEM PAPEL E É MEMBER OU ADMIN(SEM CAMPOS EXTRA)-->
                        <form method="post" action="/admin/action_add_role.php" class="admin-inline"> <!-- FORMULARIO POST COMPACTO PARA ADICIONAR PAPEL-->
                            <?php csrfField(); ?> <!-- TOKEN CSRF-->
                            <input type="hidden" name="user_id" value="<?= (int) $selected['id'] ?>"> <!-- ID DO UTILIZADOR E PAPEL A ADICIONAR QUE VAO ESCONDIDOS-->
                            <input type="hidden" name="role" value="<?= e($role) ?>">
                            <button class="admin-button admin-button-small" type="submit">Adicionar</button> <!-- BOTAO ADICIONAR-->
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>