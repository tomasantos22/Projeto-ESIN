<?php
declare(strict_types=1);

// ---------------------------------------------------------------------
// Session start (runs automatically when this file is included)
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,                    // cookie not readable by scripts (XSS)
        'samesite' => 'Lax',                   // not sent on cross-site POSTs (CSRF)
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// ---------------------------------------------------------------------
// Flash messages (shown once on the next page, e.g. "Enrollment saved")
// Types used: 'success', 'error'
// ---------------------------------------------------------------------
function addMessage(string $type, string $text): void
{
    $_SESSION['messages'][] = ['type' => $type, 'text' => $text];
}

/**
 * Returns the pending messages and clears them.
 */
function takeMessages(): array
{
    $messages = $_SESSION['messages'] ?? [];
    unset($_SESSION['messages']);
    return $messages;
}