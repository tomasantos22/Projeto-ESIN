<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/utils.php';

// ---------------------------------------------------------------------
// Login / logout
// Passwords are stored with password_hash() and checked with
// password_verify(); the plain password is never stored.
// ---------------------------------------------------------------------

/**
 * Checks email + password. Returns the user id, or null if they don't match.
 */
function checkCredentials(string $email, string $password): ?int
{
    $stmt = getDatabaseConnection()->prepare('SELECT id, password_hash FROM User WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user !== false && password_verify($password, $user['password_hash'])) {
        return (int) $user['id'];
    }
    return null;
}

function loginUser(int $userId): void
{
    session_regenerate_id(true);   // prevents session fixation
    $_SESSION['user_id'] = $userId;
}

function logoutUser(): void
{
    $_SESSION = [];
    session_destroy();
}

function currentUserId(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function isLoggedIn(): bool
{
    return currentUserId() !== null;
}

// ---------------------------------------------------------------------
// Roles: 'member', 'trainer', 'nutritionist', 'admin'
// Checked in the database on every call, so a role granted or removed
// by an administrator takes effect immediately.
// ---------------------------------------------------------------------
const ROLE_TABLES = [
    'member'       => 'Member',
    'trainer'      => 'Trainer',
    'nutritionist' => 'Nutritionist',
    'admin'        => 'Administrator',
];

function userHasRole(int $userId, string $role): bool
{
    if (!array_key_exists($role, ROLE_TABLES)) {
        return false;
    }
    // Table name comes from the fixed list above, never from user input
    $stmt = getDatabaseConnection()->prepare('SELECT 1 FROM ' . ROLE_TABLES[$role] . ' WHERE id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() !== false;
}

function currentUserHasRole(string $role): bool
{
    $userId = currentUserId();
    return $userId !== null && userHasRole($userId, $role);
}

/**
 * Put at the top of any page that requires login.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        addMessage('error', 'Please log in to continue.');
        redirect('/pages/login.php');
    }
}

/**
 * Put at the top of any page/action restricted to one role.
 */
function requireRole(string $role): void
{
    requireLogin();
    if (!currentUserHasRole($role)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}