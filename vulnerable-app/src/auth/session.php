<?php
/**
 * Vulnerable App - Session Management
 * 
 * INTENTIONALLY VULNERABLE:
 * - No session timeout enforcement
 * - No session regeneration on login
 * - Session ID exposed in URL (if trans_sid enabled)
 * - No secure cookie flags
 * - Weak session ID entropy
 */

require_once __DIR__ . '/../config/app.php';

// VULNERABLE: No session security hardening
// ini_set('session.use_only_cookies', '0'); // Allows session ID in URL

/**
 * Simple login function (VULNERABLE)
 * @param int $userId
 * @param string $username
 * @param string $role
 */
function vulnLogin($userId, $username, $role) {
    // VULNERABLE: No session_regenerate_id() - Session Fixation possible
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;
    // VULNERABLE: No last_activity, no IP binding, no user-agent binding
}

/**
 * Simple logout (VULNERABLE)
 */
function vulnLogout() {
    // VULNERABLE: Only unsets session vars, doesn't destroy session properly
    $_SESSION = [];
    // VULNERABLE: Doesn't delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Check if session valid (VULNERABLE: No timeout check)
 */
function vulnCheckSession() {
    return isset($_SESSION['user_id']);
}

/**
 * Get session user (VULNERABLE: No validation)
 */
function vulnGetSessionUser() {
    if (!vulnCheckSession()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
    ];
}