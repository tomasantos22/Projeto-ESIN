<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/utils.php';

// ---------------------------------------------------------------------
// CSRF protection
// Every form that uses POST must include csrfField(), and every action
// that receives a POST must call verifyCsrf() before doing anything.
// ---------------------------------------------------------------------

// CSRF significa Cross-Site Request Forgery, ou falsificação de pedidos entre sites

// Gerar e guardar o token CSRF na sessão do utilizador
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Gera um token aleatório de 32 bytes e converte para hexadecimal
    }
    return $_SESSION['csrf_token'];
}

// Inserir o token CSRF dentro dos formulários HTML via POST, para que seja enviado junto com os dados do formulário
function csrfField(): void // void não retorna nenhum valor
{
    // input cria um campo de formulário
    // type="hidden" significa que o campo fica oculto ao utilizador
    // name="csrf_token" identifica o campo quando o formulário é enviado
    // value contém o token CSRF
    // e() é uma função transforma determinados caracteres em códigos HTML
    // para que o navegador os interprete como texto normal, 
    // em vez de os interpretar como código HTML
    echo '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// verifyCsrf() verifica se o token CSRF enviado no formulário corresponde ao token armazenado na sessão do utilizador
function verifyCsrf(): void
{
    $sent = $_POST['csrf_token'] ?? ''; // Se o campo não existir, atribui uma string vazia

    if ($_SERVER['REQUEST_METHOD'] !== 'POST'
        || !is_string($sent) // Verifica se o token enviado não é uma string, "||" significa "ou"
        || !hash_equals(csrfToken(), $sent)) { // hash_equals() compara duas strings de forma segura
        http_response_code(403);
        exit('Pedido inválido.');
    }
}