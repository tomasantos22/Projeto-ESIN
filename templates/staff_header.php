<?php
declare(strict_types=1);

// Cabeçalho das áreas do treinador e do nutricionista.
// Tal como o admin_header.php, reutiliza o header do site (templates/header.php) e acrescenta
// o menu da área e as mensagens. O menu escolhe-se pela pasta da página: /trainer ou /nutritionist.

$pageTitle = isset($pageTitle) ? $pageTitle . ' | GRIND' : 'GRIND';
$mainClass = 'admin-main';   // usa os estilos de css/admin.css (zona larga, tabelas, botões)

require __DIR__ . '/header.php';

// Pasta da página atual ("trainer" ou "nutritionist") e ficheiro atual (por exemplo "classes.php").
$area = basename(dirname($_SERVER['SCRIPT_NAME']));
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$menus = [
    'trainer' => [
        'dashboard.php' => 'Painel',
        'profile.php'   => 'Perfil',
        'classes.php'   => 'Aulas',
        'members.php'   => 'Membros',
        'sessions.php'  => 'Treinos pessoais',
    ],
    'nutritionist' => [
        'dashboard.php'     => 'Painel',
        'profile.php'       => 'Perfil',
        'consultations.php' => 'Consultas',
    ],
];
$staffMenu = $menus[$area] ?? [];
?>
<link rel="stylesheet" href="/css/admin.css">

<nav class="admin-menu">
    <?php foreach ($staffMenu as $file => $label): ?>
        <a href="/<?= e($area) ?>/<?= e($file) ?>" class="<?= $currentPage === $file ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php /* Mensagens guardadas na sessão (aparecem uma só vez) */ ?>
<?php foreach (takeMessages() as $message): ?>
    <p class="<?= e($message['type']) ?>"><?= e($message['text']) ?></p>
<?php endforeach; ?>