<?php
// VISTA: só MOSTRA dados. Quem altera são action_save_user.php e action_delete_user.php.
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
$search = trim((string) ($_GET['q'] ?? ''));
$like = $search !== '' ? '%' . $search . '%' : null;

// Modo de edição: /admin/users.php?edit=3
// Nunca vamos buscar o password_hash: não é preciso para editar nem para mostrar.
$editUser = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId !== false && $editId !== null) {
    $stmt = $db->prepare('SELECT id, name, email, phone FROM User WHERE id = ?');
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch() ?: null;
}

// Lista de utilizadores. Os EXISTS devolvem 1 ou 0 conforme o utilizador tenha
// ou não cada papel (cada papel é uma tabela com o mesmo id do User).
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
$stmt->execute([$like, $like, $like]);
$users = $stmt->fetchAll();

// Nome e classe CSS de cada papel, para as etiquetas.
$roleBadges = [
    'is_member'       => ['Membro', 'badge-ok'],
    'is_trainer'      => ['Treinador', 'badge-info'],
    'is_nutritionist' => ['Nutricionista', 'badge-warn'],
    'is_admin'        => ['Administrador', 'badge-bad'],
];

$myId = currentUserId();

// ---------------------------------------------------------------
// 2. HTML
// ---------------------------------------------------------------
$pageTitle = 'Utilizadores';
require __DIR__ . '/../templates/admin_header.php';
?>

<h1>Utilizadores</h1>
<p class="admin-note">Cria, edita e elimina utilizadores. Os papéis de cada um gerem-se em "Papéis".</p>

<section class="admin-card">
    <h2><?= $editUser ? 'Editar utilizador' : 'Novo utilizador' ?></h2>
    <?php if (!$editUser): ?>
        <p class="admin-note">O novo utilizador é criado como Membro. Depois podes juntar outros papéis.</p>
    <?php endif; ?>

    <form method="post" action="/admin/action_save_user.php">
        <?php csrfField(); ?>
        <?php if ($editUser): ?>
            <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>">
        <?php endif; ?>

        <div class="admin-fields">
            <div class="admin-field">
                <label for="name">Nome</label>
                <input id="name" name="name" maxlength="100" required value="<?= e($editUser['name'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="150" required
                       value="<?= e($editUser['email'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="phone">Telefone</label>
                <input id="phone" name="phone" maxlength="20" value="<?= e($editUser['phone'] ?? '') ?>">
            </div>
            <div class="admin-field">
                <label for="password">Password</label>
                <?php /* Ao criar é obrigatória. Ao editar, em branco = manter a atual */ ?>
                <input type="password" id="password" name="password" minlength="8"
                       autocomplete="new-password" <?= $editUser ? '' : 'required' ?>>
                <?php if ($editUser): ?>
                    <small>Deixa em branco para manter a atual.</small>
                <?php endif; ?>
            </div>
        </div>

        <button class="admin-button" type="submit"><?= $editUser ? 'Guardar' : 'Criar utilizador' ?></button>
        <?php if ($editUser): ?>
            <a class="admin-button admin-button-secondary" href="/admin/users.php">Cancelar</a>
        <?php endif; ?>
    </form>
</section>

<?php /* Pesquisa: GET, porque só lê dados (não precisa de token) */ ?>
<form method="get" class="admin-filters">
    <input name="q" placeholder="Pesquisar nome ou email" value="<?= e($search) ?>">
    <button class="admin-button" type="submit">Pesquisar</button>
    <?php if ($like !== null): ?>
        <a class="admin-button admin-button-secondary" href="/admin/users.php">Limpar</a>
    <?php endif; ?>
</form>

<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Nome</th><th>Email</th><th>Telefone</th><th>Papéis</th><th></th>
        </tr>
        <?php foreach ($users as $user): ?>
            <tr>
                <td><?= e($user['name']) ?></td>
                <td><?= e($user['email']) ?></td>
                <td><?= e($user['phone']) ?></td>
                <td>
                    <?php foreach ($roleBadges as $column => $badge): ?>
                        <?php if ($user[$column]): ?>
                            <span class="admin-badge <?= $badge[1] ?>"><?= e($badge[0]) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </td>
                <td class="admin-actions">
                    <a class="admin-button admin-button-small"
                       href="/admin/users.php?edit=<?= (int) $user['id'] ?>">Editar</a>
                    <a class="admin-button admin-button-small admin-button-secondary"
                       href="/admin/roles.php?user=<?= (int) $user['id'] ?>">Papéis</a>

                    <?php if ((int) $user['id'] === $myId): ?>
                        <?php /* Um admin não pode eliminar a própria conta */ ?>
                        <button class="admin-button admin-button-small admin-button-danger" type="button" disabled>Eliminar</button>
                    <?php else: ?>
                        <form method="post" action="/admin/action_delete_user.php" class="admin-inline"
                              onsubmit="return confirm('Eliminar este utilizador apaga também todos os dados associados (inscrições, treinos, consultas, avaliações). Continuar?');">
                            <?php csrfField(); ?>
                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                            <button class="admin-button admin-button-small admin-button-danger" type="submit">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?>
            <tr><td colspan="5" class="admin-empty">Nenhum utilizador encontrado.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>