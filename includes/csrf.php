<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/utils.php';

// ---------------------------------------------------------------------
// CSRF protection
// Every form that uses POST must include csrfField(), and every action
// that receives a POST must call verifyCsrf() before doing anything.
// ---------------------------------------------------------------------

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Prints the hidden input to put inside every <form method="post">.
 */
function csrfField(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST'
        || !is_string($sent)
        || !hash_equals(csrfToken(), $sent)) {
        http_response_code(403);
        exit('Invalid request.');
    }
}