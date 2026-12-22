<?php
// VISTA: perfil do treinador. Só MOSTRA dados. Quem altera é action_save_profile.php.
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireRole('trainer');
$db = getDatabaseConnection();

// Cada treinador só vê e edita o seu próprio perfil (o id vem da sessão, nunca do formulário).
$stmt = $db->prepare(
    'SELECT u.name, u.email, u.phone, t.specialization, t.biography
     FROM Trainer t
     JOIN User u ON u.id = t.id
     WHERE t.id = ?'
);
$stmt->execute([currentUserId()]);
$profile = $stmt->fetch();

$pageTitle = 'Perfil';
require __DIR__ . '/../templates/staff_header.php';
?>

<h1>O meu perfil</h1>
<p class="admin-note">
    <?= e($profile['name']) ?> &middot; <?= e($profile['email']) ?>
    <?php if ($profile['phone']): ?> &middot; <?= e($profile['phone']) ?><?php endif; ?>
</p>

<section class="admin-card">
    <h2>Especialização e biografia</h2>

    <form method="post" action="/trainer/action_save_profile.php">
        <?php csrfField(); ?>

        <div class="admin-fields">
            <div class="admin-field">
                <label for="specialization">Especialização</label>
                <input id="specialization" name="specialization" maxlength="100" required
                       value="<?= e($profile['specialization']) ?>">
            </div>
        </div>
        <div class="admin-fields">
            <div class="admin-field">
                <label for="biography">Biografia</label>
                <textarea id="biography" name="biography" rows="6" maxlength="1000" required><?= e($profile['biography']) ?></textarea>
            </div>
        </div>

        <button class="admin-button" type="submit">Guardar</button>
    </form>
</section>

<?php require __DIR__ . '/../templates/staff_footer.php'; ?>