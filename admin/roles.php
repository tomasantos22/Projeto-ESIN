<?php
// VISTA: só MOSTRA dados. Quem altera são action_add_role.php e action_remove_role.php.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('admin');
$db = getDatabaseConnection();

// ---------------------------------------------------------------
// 1. Consultar os dados ANTES de escrever HTML
// ---------------------------------------------------------------

// Todos os utilizadores, para o select de escolha.
$users = $db->query('SELECT id, name FROM User ORDER BY name')->fetchAll();

// Utilizador escolhido: /admin/roles.php?user=3
$selected = null;
$userId = filter_input(INPUT_GET, 'user', FILTER_VALIDATE_INT);
if ($userId !== false && $userId !== null) {
    $stmt = $db->prepare('SELECT id, name, email FROM User WHERE id = ?');
    $stmt->execute([$userId]);
    $selected = $stmt->fetch() ?: null;
}

// Para cada papel, vamos buscar a linha do utilizador (ou false se não tiver esse papel).
// Cada papel é uma tabela com o mesmo id do User.
$roleData = [];
if ($selected) {
    $queries = [
        'member'       => 'SELECT registration_date FROM Member WHERE id = ?',
        'trainer'      => 'SELECT specialization FROM Trainer WHERE id = ?',
        'nutritionist' => 'SELECT specialization FROM Nutritionist WHERE id = ?',
        'admin'        => 'SELECT id FROM Administrator WHERE id = ?',
    ];
    foreach ($queries as $role => $sql) {
        $stmt = $db->prepare($sql);
        $stmt->execute([$selected['id']]);
        $roleData[$role] = $stmt->fetch();   // array se tem o papel, false se não tem
    }
}

$roleLabels = [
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

<h1>Papéis dos utilizadores</h1>
<p class="admin-note">Um utilizador pode ter vários papéis, mas tem de ter pelo menos um.</p>

<?php /* Escolher o utilizador: GET, só lê dados */ ?>
<form method="get" class="admin-filters">
    <select name="user">
        <?php foreach ($users as $user): ?>
            <option value="<?= (int) $user['id'] ?>"
                <?= $selected && (int) $selected['id'] === (int) $user['id'] ? 'selected' : '' ?>>
                <?= e($user['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button class="admin-button" type="submit">Ver papéis</button>
</form>

<?php if ($selected): ?>

<h2><?= e($selected['name']) ?> <span class="admin-note"><?= e($selected['email']) ?></span></h2>

<div class="admin-table-wrap">
    <table class="admin-table">
        <tr>
            <th>Papel</th><th>Estado</th><th>Detalhe</th><th>Ação</th>
        </tr>
        <?php foreach ($roleLabels as $role => $label): ?>
            <?php $data = $roleData[$role]; ?>
            <tr>
                <td><?= e($label) ?></td>
                <td>
                    <?php if ($data !== false): ?>
                        <span class="admin-badge badge-ok">Tem</span>
                    <?php else: ?>
                        <span class="admin-badge badge-muted">Não tem</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($data !== false && isset($data['registration_date'])): ?>
                        Membro desde <?= e($data['registration_date']) ?>
                    <?php elseif ($data !== false && isset($data['specialization'])): ?>
                        <?= e($data['specialization']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($data !== false): ?>
                        <?php /* Remover papel */ ?>
                        <form method="post" action="/admin/action_remove_role.php" class="admin-inline"
                              onsubmit="return confirm('Remover este papel apaga também os dados que dependem dele (inscrições, treinos, consultas, atribuições...). Continuar?');">
                            <?php csrfField(); ?>
                            <input type="hidden" name="user_id" value="<?= (int) $selected['id'] ?>">
                            <input type="hidden" name="role" value="<?= e($role) ?>">
                            <button class="admin-button admin-button-small admin-button-danger" type="submit">Remover</button>
                        </form>

                    <?php elseif ($role === 'trainer' || $role === 'nutritionist'): ?>
                        <?php /* Treinador e nutricionista precisam de especialização e biografia (NOT NULL no esquema) */ ?>
                        <form method="post" action="/admin/action_add_role.php">
                            <?php csrfField(); ?>
                            <input type="hidden" name="user_id" value="<?= (int) $selected['id'] ?>">
                            <input type="hidden" name="role" value="<?= e($role) ?>">
                            <input name="specialization" maxlength="100" placeholder="Especialização" required>
                            <textarea name="biography" rows="2" maxlength="1000" placeholder="Biografia" required></textarea>
                            <button class="admin-button admin-button-small" type="submit">Adicionar</button>
                        </form>

                    <?php else: ?>
                        <?php /* Membro e administrador não precisam de dados extra */ ?>
                        <form method="post" action="/admin/action_add_role.php" class="admin-inline">
                            <?php csrfField(); ?>
                            <input type="hidden" name="user_id" value="<?= (int) $selected['id'] ?>">
                            <input type="hidden" name="role" value="<?= e($role) ?>">
                            <button class="admin-button admin-button-small" type="submit">Adicionar</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../templates/admin_footer.php'; ?>