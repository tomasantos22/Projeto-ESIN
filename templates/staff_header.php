<?php
declare(strict_types=1);
//ABRE PHP E ATIVA TIPAGEM ESTRITA
// Cabeçalho das áreas do treinador e do nutricionista.
// Tal como o admin_header.php, reutiliza o header do site (templates/header.php) e acrescenta
// o menu da área e as mensagens. O menu escolhe-se pela pasta da página: /trainer ou /nutritionist.
//ACRESCENTA SUFIXO |GRIND SE A PAGINA JA TIVER DEFINIDO $PAGE TITLE, OU USA GRIND
$pageTitle = isset($pageTitle) ? $pageTitle . ' | GRIND' : 'GRIND';
$mainClass = 'admin-main';   // usa os estilos de css/admin.css (zona larga, tabelas, botões)

require __DIR__ . '/header.php'; //CABECALHO COMUM AO SITE

// Pasta da página atual ("trainer" ou "nutritionist") e ficheiro atual (por exemplo "classes.php").
$area = basename(dirname($_SERVER['SCRIPT_NAME'])); //EXTRAI O NOME DA PAGINAL ATUAL (TRAINER OU NUTRICIONIST) A PARTIR DO CAMINHO DO POST
$currentPage = basename($_SERVER['SCRIPT_NAME']); //EXTRAI O NOME DO FICHIERO PHP ATUAL

$menus = [ //MAPA DE NAVEGACAO POR AREA
    'trainer' => [ //SUBMENU DA AREA DO TREINADOR
        'dashboard.php' => 'Painel', //LIGACAO PARA O PAINEL DO TREINADOR
        'profile.php'   => 'Perfil', //LIGACAO PARA O PERFIL DO TREINADOR
        'classes.php'   => 'Aulas', //LIGACAO PARA AS AULAS DO TREINADOR
        'members.php'   => 'Membros', //LIGACAO PARA MEMBROS ASSOCIADOS
        'sessions.php'  => 'Treinos pessoais', //LIGACAO PARA SESSOES DE TREINO PESSOAL
    ],
    'nutritionist' => [ //SUBMENU DA AREA DE NUTRICIONISTA
        'dashboard.php'     => 'Painel', //LIGACAO PARA O PAINEL DO NUTRICIONISTA
        'profile.php'       => 'Perfil', //LIGACAO PARA O PERFIL DO NUTRICIONISTA
        'consultations.php' => 'Consultas', //LIGACAO PARA AS CONSULTAS DE NUTRICICAO
    ],
];
$staffMenu = $menus[$area] ?? []; //SELECIONA O MENU DA PASTA ATUAL OU UM ARRAY VAZIO SE NAO CORRESPONDER
?>
<!-- HTML -->
<link rel="stylesheet" href="/css/admin.css"> <!-- CARREGA A FOLHA DE ESTILOS PARILHADA DA AREA DE GESTAO -->

<nav class="admin-menu"> <!-- ABRE A BARRA DE NAVEGACAO SECUNDARIA -->
    <?php foreach ($staffMenu as $file => $label): ?> <!-- PERCORRE CADA ITEM DO MENU ATIVO-->
        <a href="/<?= e($area) ?>/<?= e($file) ?>" class="<?= $currentPage === $file ? 'active' : '' ?>"><?= e($label) ?></a> <!-- GERA O LINK DA AREA E MARCA ACTIVE NA PAGINA ATUAL, ESCAPANDO TUDO COM E() -->
    <?php endforeach; ?> <!-- FECHA CICLO DO MENU -->
</nav>  <!-- FECHA NAVEGACAO-->

<!--   Mensagens guardadas na sessão (aparecem uma só vez) -->
<?php foreach (takeMessages() as $message): ?> <!-- LE E LIMPA DA SESSAO AS MENSAGENS PENDENTES -->
    <p class="<?= e($message['type']) ?>"><?= e($message['text']) ?></p> <!-- RENDERIZA CADA MENSAGEM COM A CLASSE DO TIPO (SECESS, ERROR, ETC) E TEXTO ESCAPADO -->
<?php endforeach; ?>