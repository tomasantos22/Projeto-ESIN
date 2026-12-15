<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

requireRole('nutritionist');

$pageTitle = 'Nutritionist Dashboard';

require_once __DIR__ . '/../templates/header.php';
?>

<h1>O Meu Perfil</h1>

<p>Bem-vindo à área de nutricionista do GRIND!</p>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>