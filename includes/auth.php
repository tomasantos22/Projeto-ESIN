<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

// Função checkCredentials verifica se o email e a password introduzidos pelo utilizador correspondem a uma conta existente na base de dados. Retorna o user id, ou null se não corresponderem.
// $email: email introduzido
// $password: password introduzida
// O ?int significa que a função pode devolver um número inteiro ou null
// O ponto de interrogação (?) é um parâmetro preparado. Evita colocar diretamente o email na instrução SQL e ajuda a prevenir SQL Injection

function checkCredentials(string $email, string $password): ?int
{
    $stmt = getDatabaseConnection()->prepare('SELECT id, password_hash FROM User WHERE email = ?');
    $stmt->execute([$email]); // Executa a consulta
    $user = $stmt->fetch(); // Obtém a primeira linha do resultado da consulta como um array associativo

    // Se o utilizador existir e a password corresponder, retorna o id do utilizador, caso contrário retorna null
    if ($user !== false && password_verify($password, $user['password_hash'])) {
        return (int) $user['id'];
    }
    return null;
}

// session_regenerate_id(true) esta instrução cria um novo identificador de sessão, o objetivo é proteger contra um ataque chamado Session Fixation...
// este ataque acontece quando alguém tenta forçar um utilizador a utilizar um identificador de sessão conhecido pelo atacante,
// o true indica que o identificador antigo deve ser eliminado.

function loginUser(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

function logoutUser(): void
{
    // Eliminar todos os dados guardados na sessão
    $_SESSION = [];

    // Um cookie é um pequeno ficheiro de informação que um site guarda no navegador (Chrome) para conseguir reconhecer o utilizador quando este navega no site

    // Verificar se a sessão utiliza cookies e obtem os parâmetros do cookie da sessão atual
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [ // A função setcookie() permite criar ou modificar um cookie no navegador
            'expires'  => time() - 42000, // Define a data de expiração do cookie para uma data passada, efetivamente eliminando o cookie
            'path'     => $params['path'], // Define o caminho do site onde o cookie é válido
            'domain'   => $params['domain'], // Define o domínio do site onde o cookie é válido
            'secure'   => $params['secure'], // Define se o cookie deve ser enviado apenas em conexões seguras (HTTPS)
            'httponly' => $params['httponly'], // Define se o cookie deve ser acessível apenas através do protocolo HTTP, não permitindo acesso via JavaScript
            'samesite' => $params['samesite'] ?? 'Lax' // Define a política SameSite do cookie, que ajuda a proteger contra ataques CSRF. Se não estiver definido, usa 'Lax' como padrão
        ]);
    }

    // Destruir a sessão no servidor quando a sessão estiver ativa
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function currentUserId(): ?int // Devolve o ID do utilizador atualmente autenticado, ou null se não houver nenhum utilizador autenticado
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function isLoggedIn(): bool // Verifica se existe um utilizador autenticado
{
    return currentUserId() !== null;
}

// ---------------------------------------------------------------------
// Roles: 'member', 'trainer', 'nutritionist', 'admin'
// Checked in the database on every call, so a role granted or removed
// by an administrator takes effect immediately.
// ---------------------------------------------------------------------

// Criar uma constante ROLE_TABLES que mapeia os nomes das funções para os nomes das tabelas correspondentes na base de dados,
// esta constante é usada para verificar se um utilizador tem uma função específica, consultando a tabela apropriada na base de dados.
const ROLE_TABLES = [
    'member'       => 'Member',
    'trainer'      => 'Trainer',
    'nutritionist' => 'Nutritionist',
    'admin'        => 'Administrator',
];

// A função userHasRole verifica se um utilizador específico tem uma determinada função (role)
function userHasRole(int $userId, string $role): bool
{
    if (!array_key_exists($role, ROLE_TABLES)) { // array_key_exists() verifica se uma determinada chave existe num array
        return false;
    }
    // Table name comes from the fixed list above, never from user input
    $stmt = getDatabaseConnection()->prepare('SELECT 1 FROM ' . ROLE_TABLES[$role] . ' WHERE id = ?'); // Prepara uma instrução SQL para selecionar 1 da tabela correspondente à função, onde o id do utilizador corresponde ao fornecido
    $stmt->execute([$userId]); // Executa a instrução SQL com o id do utilizador como parâmetro
    return $stmt->fetchColumn() !== false; // Verifica se a consulta encontrou algum resultado
}

// A função currentUserHasRole verifica se o utilizador atualmente autenticado tem uma determinada função (role)
function currentUserHasRole(string $role): bool
{
    $userId = currentUserId();
    return $userId !== null && userHasRole($userId, $role); // Devolve true se o utilizador estiver autenticado e tiver a função especificada, caso contrário devolve false
}

/**
 * Put at the top of any page that requires login.
 */

// Esta função serve para proteger páginas que exigem que o utilizador tenha iniciado sessão
function requireLogin(): void
{
    if (!isLoggedIn()) { // Verifica se o utilizador não tem sessão iniciada
        addMessage('error', 'Please log in to continue.');
        redirect('/login.php');
    }
}

/**
 * Put at the top of any page/action restricted to one role.
 */

// Esta função serve para proteger páginas que exigem que o utilizador tenha uma função específica
function requireRole(string $role): void
{
    requireLogin();
    if (!currentUserHasRole($role)) { // Verifica se o utilizador autenticado não tem a função especificada
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}