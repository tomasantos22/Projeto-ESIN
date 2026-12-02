<?php
require_once __DIR__ . '/db.php';
session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header('Location: ' . $url); exit; }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        die('Invalid request.');
    }
}

function flash($msg = null, $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = array($msg, $type); return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function user() { return $_SESSION['user'] ?? null; }

// Roles are read from the database on each request, so changes by an admin apply immediately.
function roles() {
    static $roles = null;
    if ($roles === null) {
        $roles = array();
        if (user()) {
            foreach (array('Member', 'Trainer', 'Nutritionist', 'Administrator') as $table) {
                if (q("SELECT 1 FROM $table WHERE id = ?", array(user()['id']))->fetch()) $roles[] = $table;
            }
        }
    }
    return $roles;
}
function has_role($r) { return in_array($r, roles(), true); }
function require_role($r = null) {
    if (!user()) { flash('Please log in first.', 'err'); redirect('login.php'); }
    if ($r !== null && !has_role($r)) { http_response_code(403); die('Forbidden.'); }
}

function valid_date($d) {
    $x = DateTime::createFromFormat('Y-m-d', (string)$d);
    return $x && $x->format('Y-m-d') === $d;
}
function valid_time($t) { return (bool)preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', (string)$t); }
