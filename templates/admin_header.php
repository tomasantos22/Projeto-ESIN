<?php
declare(strict_types=1);

// Cabeçalho da área de administração.
// Não repete o HTML do site: reutiliza o templates/header.php dos colegas (logótipo, menu
// "Conta / Sair", estilos) e só acrescenta o menu e as mensagens da administração.
// Assim, se o header do site mudar, a administração muda com ele.

// O header.php usa estas duas variáveis: o título do separador e a classe CSS da zona principal.
$pageTitle = isset($pageTitle) ? $pageTitle . ' | Admin' : 'Admin';
$mainClass = 'admin-main';

require __DIR__ . '/header.php';

// Página atual (por exemplo "classes.php"), para destacar o botão do menu.
$currentPage = basename($_SERVER['SCRIPT_NAME']);

// Atalhos da administração: ficheiro => texto do botão.
$adminLinks = [
    'dashboard.php'   => 'Painel',
    'classes.php'     => 'Aulas',
    'sessions.php'    => 'Sessões',
    'enrollments.php' => 'Inscrições',
    'assignments.php' => 'Treinadores',
    'equipment.php'   => 'Equipamento',
    'users.php'       => 'Utilizadores',
    'roles.php'       => 'Papéis',
    'profiles.php'    => 'Perfis',
    'appointments.php' => 'Treinos e consultas',
];
?>
<?php /* O style.css já é carregado pelo header.php; este ficheiro só tem os estilos da administração */ ?>
<link rel="stylesheet" href="/css/admin.css">

<nav class="admin-menu">
    <?php foreach ($adminLinks as $file => $label): ?>
        <a href="/admin/<?= e($file) ?>" class="<?= $currentPage === $file ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<?php /* Mensagens guardadas na sessão (aparecem uma só vez). A classe é "error" ou "success", como no resto do site */ ?>
<?php foreach (takeMessages() as $message): ?>
    <p class="<?= e($message['type']) ?>"><?= e($message['text']) ?></p>
<?php endforeach; ?>