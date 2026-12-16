<?php
/**
 * Vulnerable App - Logout Handler
 * 
 * INSECURE: Basic session destroy only
 */

require_once __DIR__ . '/../src/config/app.php';

// Simple logout
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

redirect('/login.php');