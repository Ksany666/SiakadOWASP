<?php
/**
 * Vulnerable App - Application Configuration
 * 
 * INTENTIONALLY INSECURE SETTINGS:
 * - Display errors ON (exposes stack traces)
 * - No security headers
 * - Insecure session config
 * - No CSRF protection
 * - No rate limiting
 */

// Error Reporting (VULNERABLE: Shows errors to users)
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

// Session Configuration (VULNERABLE)
ini_set('session.cookie_httponly', '0');      // JavaScript can access session cookie
ini_set('session.cookie_secure', '0');        // Not HTTPS-only (dev only, but still bad practice)
ini_set('session.cookie_samesite', '');       // No CSRF protection via SameSite
ini_set('session.use_strict_mode', '0');      // Allows uninitialized session IDs
ini_set('session.gc_maxlifetime', '7200');    // 2 hours

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application Constants
define('APP_NAME', 'SIAKAD Lite (Vulnerable)');
define('APP_VERSION', '1.0.0-vuln');
$basePath = (strpos($_SERVER['REQUEST_URI'] ?? '', '/SIAKAD-OWASP/') === 0) ? '/SIAKAD-OWASP' : '';
define('BASE_URL', $basePath . '/vulnerable-app/public');
define('UPLOAD_DIR', __DIR__ . '/../../storage/uploads');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);   // 5MB

// Role constants
define('ROLE_ADMIN', 'admin');
define('ROLE_DOSEN', 'dosen');
define('ROLE_MAHASISWA', 'mahasiswa');

// Vulnerable helper: Direct SQL escape (NOT SAFE for all contexts)
function vulnEscape($conn, $string) {
    return $conn->real_escape_string($string);
}

// Vulnerable helper: Direct output (XSS vulnerable)
function vulnEcho($string) {
    echo $string;  // No htmlspecialchars!
}

// Flash message (stored in session, displayed once)
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Redirect helper
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

// Check if user logged in (VULNERABLE: No session regeneration, no timeout check)
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get current user (VULNERABLE: No validation)
function currentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
    ];
}

// Vulnerable role check (can be bypassed if session manipulated)
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}

// Vulnerable: Require role or die (no logging, generic message)
function requireRole($role) {
    if (!hasRole($role)) {
        die("Akses ditolak. Halaman ini untuk role: $role");
    }
}

// Generate CSRF token (VULNERABLE: Not used anywhere)
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF (VULNERABLE: Not enforced)
function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}