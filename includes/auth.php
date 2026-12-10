<?php
// Shared setup for every page: session, database and access helpers.
// Each page sets $base before including this file:
//   ''    for pages in the main folder (login.php, profile.php ...)
//   '../' for pages inside customer/ or admin/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$base = $base ?? '';

// Escape text before printing it on the page
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Home page for the logged-in user, based on their role
function home_url($base)
{
    $role = $_SESSION['role'] ?? '';
    return $base . ($role === 'admin' ? 'admin/dashboard.php' : 'customer/dashboard.php');
}

// Send visitors who are not logged in to the login page
function require_login($base)
{
    if (!isset($_SESSION['user_id'])) {
        header("Location: {$base}login.php");
        exit();
    }
}

// Only allow one role (admin or customer); others go back to their own home page
function require_role($role, $base)
{
    require_login($base);

    if (($_SESSION['role'] ?? '') !== $role) {
        header('Location: ' . home_url($base));
        exit();
    }
}

// Same password rule for register and profile
function password_is_strong($password)
{
    return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $password) === 1;
}
