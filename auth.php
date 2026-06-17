<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function logged_in_user($pdo)
{
    if (empty($_SESSION['staff_id'])) {
        return null;
    }

    static $cachedUser = null;
    if ($cachedUser !== null && (int) $cachedUser['staff_id'] === (int) $_SESSION['staff_id']) {
        return $cachedUser;
    }

    $statement = $pdo->prepare('SELECT * FROM staff WHERE staff_id = ? AND status = ?');
    $statement->execute([$_SESSION['staff_id'], 'active']);
    $cachedUser = $statement->fetch();

    return $cachedUser ?: null;
}

function require_login($pdo)
{
    if (!logged_in_user($pdo)) {
        set_flash('error', 'Please sign in first.');
        redirect('login.php');
    }
}

function require_role($pdo, $roles)
{
    $user = logged_in_user($pdo);
    $roles = (array) $roles;

    if (!$user || !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        die('Access denied.');
    }
}

function is_role($user, $roles)
{
    return $user && in_array($user['role'], (array) $roles, true);
}
?>
