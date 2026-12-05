<?php
declare(strict_types=1);

/**
 * Escapes text before printing it in HTML (XSS protection).
 * Use it on EVERY value that comes from the database or from the user:
 *   <p><?= e($user['name']) ?></p>
 */
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sends the browser to another page and stops the script.
 * Used after every POST action (Post/Redirect/Get), so refreshing
 * the page does not submit the form again.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}