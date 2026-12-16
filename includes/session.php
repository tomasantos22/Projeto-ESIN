<?php
declare(strict_types=1);

// Criar cookie de sessão seguro e iniciar a sessão do utilizador
if (session_status() === PHP_SESSION_NONE) { // Se ainda não existir uma sessão iniciada
    session_set_cookie_params([ // Define os parâmetros do cookie da sessão
        'lifetime' => 0,     // cookie expira quando o navegador é fechado
        'httponly' => true,  // cookie não pode ser acedido via JavaScript (proteção contra XSS)
        'samesite' => 'Lax', // cookie só é enviado em pedidos do mesmo site (proteção contra CSRF)
        'secure'   => !empty($_SERVER['HTTPS']), // cookie só é enviado em conexões HTTPS
    ]);
    session_start(); // Inicia a sessão do utilizador
}

// A função addMessage permite guardar mensagens temporárias na sessão

function addMessage(string $type, string $text): void 
{
    // $_SESSION é uma variável superglobal do PHP que permite guardar informação sobre 
    // um utilizador enquanto ele navega no site

    $_SESSION['messages'][] = ['type' => $type, 'text' => $text];
}

// A função takeMessages permite obter as mensagens guardadas na sessão 
// e apagá-las depois de as obter

function takeMessages(): array
{
    $messages = $_SESSION['messages'] ?? [];
    unset($_SESSION['messages']); // unset() elimina as mensagens da sessão
    return $messages;
}