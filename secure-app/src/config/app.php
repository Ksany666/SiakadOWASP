<?php
/**
 * Secure App - Application Configuration
 * 
 * SECURE SETTINGS:
 * - Display errors OFF (log to file instead)
 * - Security headers via header()
 * - Secure session configuration
 * - CSRF protection enabled
 * - Rate limiting helpers
 */

// Error Reporting (SECURE: Log only, don't display)
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../../storage/logs/error.log');
error_reporting(E_ALL);

// Custom error handler (logs detail, shows generic message)
function secureErrorHandler($errno, $errstr, $errfile, $errline) {
    $msg = "[$errno] $errstr in $errfile:$errline";
    error_log($msg);
    // Don't expose details to user
    if (!(error_reporting() & $errno)) return false;
    return true;
}
set_error_handler('secureErrorHandler');

// Exception handler
function secureExceptionHandler(Throwable $e) {
    error_log("Uncaught Exception: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    // In production, show generic error page
    http_response_code(500);
    if (defined('DEBUG') && DEBUG) {
        echo "<h1>Server Error</h1><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    } else {
        include __DIR__ . '/../../public/errors/500.php';
    }
}
set_exception_handler('secureExceptionHandler');

// Security Headers (applied early)
function sendSecurityHeaders() {
    // Prevent MIME sniffing
    header("X-Content-Type-Options: nosniff");
    // Prevent clickjacking
    header("X-Frame-Options: DENY");
    // XSS Protection (legacy but harmless)
    header("X-XSS-Protection: 1; mode=block");
    // Referrer Policy
    header("Referrer-Policy: strict-origin-when-cross-origin");
    // Permissions Policy (restrict features)
    header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
    // Content Security Policy (restrictive)
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
           "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
           "font-src 'self' https://cdn.jsdelivr.net; " .
           "img-src 'self' data:; " .
           "connect-src 'self'; " .
           "frame-ancestors 'none'; " .
           "base-uri 'self'; " .
           "form-action 'self'";
    header("Content-Security-Policy: $csp");
    // HSTS (only enable in production with HTTPS)
    // header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
}
sendSecurityHeaders();

// Session Configuration (SECURE)
ini_set('session.cookie_httponly', '1');      // Prevent JavaScript access
ini_set('session.cookie_secure', '0');        // Set to 1 in production (HTTPS)
ini_set('session.cookie_samesite', 'Lax');    // CSRF protection
ini_set('session.use_strict_mode', '1');      // Reject uninitialized session IDs
ini_set('session.gc_maxlifetime', '1800');    // 30 minutes
if (PHP_VERSION_ID < 80400) {
    ini_set('session.sid_length', '48');          // Longer session ID
    ini_set('session.sid_bits_per_character', '6'); // More entropy
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Regenerate session ID periodically (prevent fixation)
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time();
    session_regenerate_id(true);
} elseif (time() - $_SESSION['created'] > 1800) { // 30 min
    session_regenerate_id(true);
    $_SESSION['created'] = time();
}

// Application Constants
define('APP_NAME', 'SIAKAD Lite (Secure)');
define('APP_VERSION', '1.0.0-secure');
$basePath = (strpos($_SERVER['REQUEST_URI'] ?? '', '/SIAKAD-OWASP/') === 0) ? '/SIAKAD-OWASP' : '';
define('BASE_URL', $basePath . '/secure-app/public');
define('UPLOAD_DIR', __DIR__ . '/../../storage/uploads');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);  // 2MB (stricter)
define('DEBUG', false);  // Set true only for development

// Role constants
define('ROLE_ADMIN', 'admin');
define('ROLE_DOSEN', 'dosen');
define('ROLE_MAHASISWA', 'mahasiswa');

// Allowed upload MIME types
define('ALLOWED_MIME_TYPES', [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp'
]);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

/**
 * Secure output escaping (HTML context)
 * @param mixed $value
 * @param int $flags
 * @param string $encoding
 * @return string
 */
function e($value, int $flags = ENT_QUOTES | ENT_SUBSTITUTE, string $encoding = 'UTF-8'): string {
    if (is_array($value) || is_object($value)) {
        return '';
    }
    return htmlspecialchars((string)$value, $flags, $encoding);
}

/**
 * Secure output escaping for HTML attribute context
 */
function eAttr($value): string {
    return e($value, ENT_QUOTES | ENT_SUBSTITUTE);
}

/**
 * Secure output escaping for URL context
 */
function eUrl($value): string {
    return rawurlencode((string)$value);
}

/**
 * Set flash message (secure: sanitized on output)
 * @param string $type  success|danger|warning|info
 * @param string $message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 * @return array|null
 */
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Redirect with PRG pattern
 * @param string $path
 * @param int $code
 */
function redirect(string $path, int $code = 302): never {
    header("Location: " . BASE_URL . $path, true, $code);
    exit;
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['last_activity'])
        && (time() - $_SESSION['last_activity'] < 1800); // 30 min timeout
}

/**
 * Get current user (validated)
 * @return array|null
 */
function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    
    // Update last activity
    $_SESSION['last_activity'] = time();
    
    return [
        'id' => (int)$_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'name' => $_SESSION['name'] ?? '',
    ];
}

/**
 * Check if user has specific role
 */
function hasRole(string $role): bool {
    $user = currentUser();
    return $user !== null && $user['role'] === $role;
}

/**
 * Check if user has any of the allowed roles
 */
function hasAnyRole(array $roles): bool {
    $user = currentUser();
    return $user !== null && in_array($user['role'], $roles, true);
}

/**
 * Require authentication (redirect to login if not logged in)
 */
function requireAuth(): void {
    if (!isLoggedIn()) {
        // Store intended URL for redirect after login
        $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('/login.php');
    }
}

/**
 * Require specific role (or array of roles)
 * @param string|array $roles
 */
function requireRole(string|array $roles): void {
    requireAuth();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!hasAnyRole($allowed)) {
        // Log unauthorized access attempt
        logSecurityEvent('UNAUTHORIZED_ACCESS', "Attempted to access " . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
        http_response_code(403);
        include __DIR__ . '/../../public/errors/403.php';
        exit;
    }
}

/**
 * CSRF Token Generation
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRF Token Validation
 */
function validateCsrfToken(string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * CSRF Token Field for forms
 */
if (!function_exists('csrfField')) {
    function csrfField(): string {
        $token = generateCsrfToken();
        return '<input type="hidden" name="csrf_token" value="' . eAttr($token) . '">';
    }
}

/**
 * Verify CSRF on POST requests (call early in POST handlers)
 */
function verifyCsrfOrDie(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!validateCsrfToken($token)) {
            logSecurityEvent('CSRF_VALIDATION_FAILED', 'Invalid CSRF token from IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            http_response_code(419); // CSRF Token Mismatch
            include __DIR__ . '/../../public/errors/419.php';
            exit;
        }
    }
}

/**
 * Log security events to audit log
 */
function logSecurityEvent(string $action, string $description = ''): void {
    $user = currentUser();
    $logData = [
        'user_id' => $user['id'] ?? null,
        'username' => $user['username'] ?? 'anonymous',
        'role' => $user['role'] ?? 'unknown',
        'action' => $action,
        'description' => $description,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'status' => 'success',
    ];
    
    // Write to file (audit_log table handled by AuditLogService)
    $logLine = date('Y-m-d H:i:s') . " | " . json_encode($logData, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    file_put_contents(__DIR__ . '/../../storage/logs/security.log', $logLine, FILE_APPEND | LOCK_EX);
}

/**
 * Rate limiting helper (simple in-memory, use Redis in production)
 */
function checkRateLimit(string $key, int $maxAttempts = 5, int $windowSeconds = 300): bool {
    $storage = __DIR__ . '/../../storage/logs/ratelimit_' . md5($key) . '.json';
    $now = time();
    
    $data = file_exists($storage) ? json_decode(file_get_contents($storage), true) : ['attempts' => [], 'blocked_until' => 0];
    
    // Clean old attempts
    $data['attempts'] = array_filter($data['attempts'], fn($t) => $now - $t < $windowSeconds);
    
    if ($data['blocked_until'] > $now) {
        return false; // Still blocked
    }
    
    if (count($data['attempts']) >= $maxAttempts) {
        $data['blocked_until'] = $now + $windowSeconds;
        file_put_contents($storage, json_encode($data), LOCK_EX);
        return false;
    }
    
    $data['attempts'][] = $now;
    file_put_contents($storage, json_encode($data), LOCK_EX);
    return true;
}

/**
 * Record failed attempt
 */
function recordFailedAttempt(string $key): void {
    checkRateLimit($key); // This will handle blocking
}

/**
 * Clear rate limit (on successful login)
 */
function clearRateLimit(string $key): void {
    $storage = __DIR__ . '/../../storage/logs/ratelimit_' . md5($key) . '.json';
    if (file_exists($storage)) {
        unlink($storage);
    }
}

/**
 * Generate secure random string
 */
function randomString(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

/**
 * Old input helper (for form repopulation)
 */
function old(string $key, string $default = ''): string {
    return $_SESSION['old'][$key] ?? $default;
}

/**
 * Store old input
 */
function storeOldInput(array $input): void {
    $_SESSION['old'] = $input;
}

/**
 * Clear old input
 */
function clearOldInput(): void {
    unset($_SESSION['old']);
}