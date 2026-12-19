<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

// Só permite terminar a sessão através de POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

// Verificar o token CSRF
verifyCsrf();

// Função definida em includes/auth.php que termina a sessão do utilizador
logoutUser();

redirect('/login.php');