<?php
// VISTA: só MOSTRA dados. Quem altera são action_save_user.php e action_delete_user.php.
//ATIVA TIPAGEM ESTRITA, AUTENTICAÇAO E HELPERS CSRF, EXIGE ADM E LIGA A BD
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Pesquisa opcional por nome ou email: /admin/users.php?q=ana
// O LIKE com % à volta procura o texto em qualquer posição. Sem pesquisa fica null.
//LE O TERMO DE PESQUISA VIA GET, FORÇA STRING E REMOVE ESPACOS NAS PONTAS
//SE HOUVER PESQUISA, CRIA O PADRAO LIKE COM % DOS DOIS LADOS, SE ESTIVER VAZIO FICA NULL
$search = trim((string) ($_GET['q'] ?? ''));
$like = $search !== '' ? '%' . $search . '%' : null;

// Modo de edição: /admin/users.php?edit=3
// Nunca vamos buscar o password_hash: não é preciso para editar nem para mostrar.
$editUser = null; //POR DEFEITO NAO ESTAMOS A EDITTAR
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT); //LE E VALIDA O ID EM ?edit=3
if ($editId !== false && $editId !== null) { //SO CONSULTA BD SE VIER UM INTEIRO VALIDO
    $stmt = $db->prepare('SELECT id, name, email, phone FROM User WHERE id = ?'); //PREPARA O SELECT SEM password_hash 
    $stmt->execute([$editId]); //EXECUTA COM ID
    $editUser = $stmt->fetch() ?: null; //GUARDA O UTILIZADOR OU NULL SE NAO EXISTIR
}

// Lista de utilizadores. Os EXISTS devolvem 1 ou 0 conforme o utilizador tenha
// ou não cada papel (cada papel é uma tabela com o mesmo id do User).
//QUERY PRINCIPAL DA LISTA DE UTILIZADORES
//CAMPOS DE BASE DA TABELA USER DA BD
//DEVOLVE 1 OU 0 CONFORME O UTILIZADOR EXISTA NA TABELA MEMBER, O MESMO PARA TRAINER, NUTRICIONIST E ADMINISTRADOR
// DA TABELA PRINCIPAL USER U
//PESQUISA OPCIONAL NO NOME OU EMAIL WHERE
//ORDENA ALFABETICAMENTE POR NOME
$stmt = $db->prepare( 
    'SELECT u.id, u.name, u.email, u.phone, 
            EXISTS (SELECT 1 FROM Member m        WHERE m.id = u.id) AS is_member,
            EXISTS (SELECT 1 FROM Trainer t       WHERE t.id = u.id) AS is_trainer,
            EXISTS (SELECT 1 FROM Nutritionist n  WHERE n.id = u.id) AS is_nutritionist,
            EXISTS (SELECT 1 FROM Administrator a WHERE a.id = u.id) AS is_admin
     FROM User u
     WHERE (? IS NULL OR u.name LIKE ? OR u.email LIKE ?)
     ORDER BY u.name'
);
$stmt->execute([$like, $like, $like]); //PASSA O $LIKE 3X (UMA PARA CADA ?)
$users = $stmt->fetchAll(); //GUARDA TODOS OS UTILIZADORES DEVOLVIDOS

// Nome e classe CSS de cada papel, para as etiquetas.
$roleBadges = [ //MAPEIA A COLUNA IS_* PARA TEXTO VISIBEL E A CLASSE CSS DA ETIQUETA (BADGE)
    'is_member'       => ['Membro', 'badge-ok'],
    'is_trainer'      => ['Treinador', 'badge-info'],
    'is_nutritionist' => ['Nutricionista', 'badge-warn'],
    'is_admin'        => ['Administrador', 'badge-bad'],
];

$myId = currentUserId(); //GUARDA ID DO ADMINISTRADOR ATUALMENTE AUTENTICADO

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Utilizadores';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Utilizadores</h1> <!-- TITULO PRINCIPAL -->
<p class="admin-note">Cria, edita e elimina utilizadores. Os papéis de cada um gerem-se em "Papéis".</p> <!-- NOTA EXPLICATIVA -->

<section class="admin-card"> <!-- CARTAO DO FORMULARIO -->
    <h2><?= $editUser ? 'Editar utilizador' : 'Novo utilizador' ?></h2> <!-- TITULO CONFORME O MODO -->
    <?php if (!$editUser): ?> <!-- AO CRIAR, AVISA QUE O UTILIZADOR COMECA COMO MEMBRO -->
        <p class="admin-note">O novo utilizador é criado como Membro. Depois podes juntar outros papéis.</p>
    <?php endif; ?>

    <form method="post" action="/admin/action_save_user.php"> <!-- ENVIA POR POST PARA SAVE USER -->
        <?php csrfField(); ?> <!-- TOKEN CSRF -->
        <?php if ($editUser): ?> <!-- SE SE ESTIVER A EDITAR, ENVIA O USER ID ESCONDIDO PARA FAZER UPDATE EM VEZ DE INSERT -->
            <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>">
        <?php endif; ?>

        <div class="admin-fields"> <!-- CAMPOS -->
            <div class="admin-field">
                <label for="name">Nome</label> <!-- CAMPO DO NOME -->
                <input id="name" name="name" maxlength="100" required value="<?= e($editUser['name'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="email">Email</label> <!-- CAMPO EMAIL -->
                <input type="email" id="email" name="email" maxlength="150" required
                       value="<?= e($editUser['email'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="phone">Telefone</label> <!-- CAMPO TELEFONE -->
                <input id="phone" name="phone" maxlength="20" value="<?= e($editUser['phone'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="password">Password</label> <!-- CAMPO PASSWPRD, OBRIGATORIO AO CRIAR E OPCIONAL AO EDITAR -->
                <?php /* Ao criar é obrigatória. Ao editar, em branco = manter a atual */ ?>
                <input type="password" id="password" name="password" minlength="8"
                       autocomplete="new-password" <?= $editUser ? '' : 'required' ?>>
                <?php if ($editUser): ?>
                    <small>Deixa em branco para manter a atual.</small>
                <?php endif; ?>
            </div>
        </div>

        <button class="admin-button" type="submit"><?= $editUser ? 'Guardar' : 'Criar utilizador' ?></button> <!-- BOTAO DE SUBMISSAO -->
        <?php if ($editUser): ?>
            <a class="admin-button admin-button-secondary" href="/admin/users.php">Cancelar</a> <!-- SE TIVERMOS A EDITAR APARECE O BOTAO CANCELAR QUE SAI DO MODO EDICAO SEM GUARDAR AS ALTERACOES FEITAS -->
        <?php endif; ?>
    </form>
</section>

<!-- PESQUISA GET PORQUE SO LE -->
<form method="get" class="admin-filters">
    <input name="q" placeholder="Pesquisar nome ou email" value="<?= e($search) ?>"> <!-- CAIXA DE PESQUISA PRESERVANDO O TEXTO ATUAL -->
    <button class="admin-button" type="submit">Pesquisar</button> <!-- BOTAO PESQUISAR QUE SUBMETE A PESQUISA -->
    <?php if ($like !== null): ?>
        <a class="admin-button admin-button-secondary" href="/admin/users.php">Limpar</a> <!-- QUANDO HA PESQUISA ATIVA MOSTRA LIMPAR -->
    <?php endif; ?>
</form>

<!-- TABELA -->
<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Nome</th><th>Email</th><th>Telefone</th><th>Papéis</th><th></th> <!-- CABEÇALHO COM 5 COLUNAS-->
        </tr>
        <?php foreach ($users as $user): ?> <!-- CICLO POR UTILIZADOR -->
            <tr>
                <td><?= e($user['name']) ?></td>
                <td><?= e($user['email']) ?></td>
                <td><?= e($user['phone']) ?></td>
                <td> <!-- CELULA DOS PAPEIS -->
                    <?php foreach ($roleBadges as $column => $badge): ?> <!-- POR CADA PAPEL ATIVO DO UTILIZADOR (1) DESENHA UMA ETIQUETA -->
                        <?php if ($user[$column]): ?>
                            <span class="admin-badge <?= $badge[1] ?>"><?= e($badge[0]) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </td>
                <td class="admin-actions"> <!-- CELULA DAS AÇOES -->
                    <a class="admin-button admin-button-small"
                       href="/admin/users.php?edit=<?= (int) $user['id'] ?>">Editar</a> <!-- BOTAO EDITAR DA TABELA, LINK GET PARA EDITAR O UTILIZADOR -->
                    <a class="admin-button admin-button-small admin-button-secondary"
                       href="/admin/roles.php?user=<?= (int) $user['id'] ?>">Papéis</a> <!-- BOTAO PAPEIS, LINK GET PARA GERIR OS PAPEIS DO UTILIZADOR -->

                    <?php if ((int) $user['id'] === $myId): ?> <!-- SE FOR NA PROPRIA CONTA MOSTRA O BOTAO DESATIVADO (DISABLE) -->
                        <!--  Um admin não pode eliminar a própria conta--> 
                        <button class="admin-button admin-button-small admin-button-danger" type="button" disabled>Eliminar</button>
                    <?php else: ?> <!-- PARA OS OUTROS UTILIZADORES, FORMULARIO POST DE ELIMINACAO COM CONFIRMACAO -->
                        <form method="post" action="/admin/action_delete_user.php" class="admin-inline"
                              onsubmit="return confirm('Eliminar este utilizador apaga também todos os dados associados (inscrições, treinos, consultas, avaliações). Continuar?');">
                            <?php csrfField(); ?> <!-- TOKEN CSRF -->
                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>"> <!-- ENVIA O ID DO UTILIZADOR ESCONDIDO A ELIMINAR -->
                            <button class="admin-button admin-button-small admin-button-danger" type="submit">Eliminar</button> <!-- BOTAO VERMELHO DE ELIMINACAO -->
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?> <!-- ESTADO VAZIO, MENSAGEM A OCUPAR AS 5 COLUNAS -->
            <tr><td colspan="5" class="admin-empty">Nenhum utilizador encontrado.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>