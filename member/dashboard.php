<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('member');

$pageTitle = 'Member Dashboard';

require_once __DIR__ . '/../templates/header.php';
?>

<h1>O Meu Perfil</h1>

<p>Bem-vindo à área de membro do GRIND!</p>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
