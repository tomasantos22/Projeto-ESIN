<?php
// PÁGINA DE CONFIRMAÇÃO da administração: pergunta "Tens a certeza?" antes de eliminar.
// Só MOSTRA a pergunta. Quem altera é o script de ação, chamado pelo botão "Sim".
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/confirm_page.php';

requireRole('admin');
$db = getDatabaseConnection();

// O que se quer confirmar vem no URL: ?do=delete_class&id=3.
// "do" só pode ser um dos valores tratados abaixo (lista branca); qualquer outro volta ao painel.
$do      = $_GET['do'] ?? '';
$id      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$trainer = filter_input(INPUT_GET, 'trainer', FILTER_VALIDATE_INT);
$class   = filter_input(INPUT_GET, 'class', FILTER_VALIDATE_INT);
$role    = $_GET['role'] ?? '';

$question = '';
$warning  = '';
$action   = '';
$fields   = [];
$button   = 'Sim, eliminar';
$back     = '/admin/dashboard.php';

if ($do === 'delete_class' && $id !== false && $id !== null) {
    $stmt = $db->prepare('SELECT name FROM Fitness_Class WHERE class_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $question = 'Eliminar a aula «' . $row['name'] . '»?';
        $warning  = 'Isto apaga também as sessões, as inscrições e as avaliações desta aula e não pode ser desfeito.';
        $action   = '/admin/action_delete_class.php';
        $fields   = ['class_id' => $id];
        $back     = '/admin/classes.php';
    }

} elseif ($do === 'delete_session' && $id !== false && $id !== null) {
    $stmt = $db->prepare(
        'SELECT c.name, s.date, s.start_time
         FROM Class_Session s JOIN Fitness_Class c ON c.class_id = s.fitness_class
         WHERE s.session_id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $question = 'Eliminar a sessão de «' . $row['name'] . '» de ' . $row['date'] . ' às ' . $row['start_time'] . '?';
        $warning  = 'Isto apaga também as inscrições desta sessão e não pode ser desfeito.';
        $action   = '/admin/action_delete_session.php';
        $fields   = ['session_id' => $id];
        $back     = '/admin/sessions.php';
    }

} elseif ($do === 'delete_equipment' && $id !== false && $id !== null) {
    $stmt = $db->prepare('SELECT name FROM Equipment WHERE equipment_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $question = 'Eliminar o equipamento «' . $row['name'] . '»?';
        $warning  = 'O equipamento é também removido dos treinos pessoais onde foi usado.';
        $action   = '/admin/action_delete_equipment.php';
        $fields   = ['equipment_id' => $id];
        $back     = '/admin/equipment.php';
    }

} elseif ($do === 'delete_assignment' && $trainer !== false && $trainer !== null
        && $class !== false && $class !== null) {
    $stmt = $db->prepare(
        'SELECT u.name AS trainer_name, c.name AS class_name
         FROM Trainer_Assignment t
         JOIN User u ON u.id = t.trainer
         JOIN Fitness_Class c ON c.class_id = t.fitness_class
         WHERE t.trainer = ? AND t.fitness_class = ?'
    );
    $stmt->execute([$trainer, $class]);
    $row = $stmt->fetch();
    if ($row) {
        $question = 'Remover ' . $row['trainer_name'] . ' da aula «' . $row['class_name'] . '»?';
        $warning  = 'O treinador e a aula continuam a existir; só a atribuição é removida.';
        $action   = '/admin/action_delete_assignment.php';
        $fields   = ['trainer' => $trainer, 'fitness_class' => $class];
        $button   = 'Sim, remover';
        $back     = '/admin/assignments.php';
    }

} elseif ($do === 'delete_user' && $id !== false && $id !== null) {
    // Um admin não pode eliminar a própria conta (o botão já vem desativado na lista).
    if ($id !== currentUserId()) {
        $stmt = $db->prepare('SELECT name FROM User WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $question = 'Eliminar o utilizador «' . $row['name'] . '»?';
            $warning  = 'Isto apaga também os dados associados (inscrições, avaliações...). '
                      . 'Se for treinador com treinos ou nutricionista com consultas, a eliminação é recusada.';
            $action   = '/admin/action_delete_user.php';
            $fields   = ['user_id' => $id];
            $back     = '/admin/users.php';
        }
    }

} elseif ($do === 'remove_role' && $id !== false && $id !== null
        && in_array($role, ['member', 'trainer', 'nutritionist', 'admin'], true)) {
    $roleLabels = [
        'member' => 'Membro', 'trainer' => 'Treinador',
        'nutritionist' => 'Nutricionista', 'admin' => 'Administrador',
    ];
    $stmt = $db->prepare('SELECT name FROM User WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $question = 'Remover o papel de ' . $roleLabels[$role] . ' a «' . $row['name'] . '»?';
        $warning  = 'Isto apaga também os dados que dependem do papel (inscrições, atribuições...). '
                  . 'Se for treinador com treinos ou nutricionista com consultas, é recusado.';
        $action   = '/admin/action_remove_role.php';
        $fields   = ['user_id' => $id, 'role' => $role];
        $button   = 'Sim, remover';
        $back     = '/admin/roles.php?user=' . $id;
    }
}

// Pedido inválido, ou o registo já não existe: volta à página de origem.
if ($action === '') {
    addMessage('error', 'Pedido inválido.');
    redirect($back);
}

$pageTitle = 'Confirmar';
require __DIR__ . '/../templates/admin_header.php';

renderConfirmation($question, $warning, $action, $fields, $button, $back);

require __DIR__ . '/../templates/admin_footer.php';