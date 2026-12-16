<?php
/**
 * Secure App - Logout Handler
 * 
 * SECURE: Proper session destruction, audit log, CSRF validation
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/csrf.php';

// Verify CSRF
verifyCsrfOrDie();

$user = currentUser();

// Log logout
logSecurityEvent('LOGOUT', "User logged out: {$user['username']}");

// Destroy session completely
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Start new session for flash message
session_start();
setFlash('success', 'Berhasil logout');

redirect('/login.php');