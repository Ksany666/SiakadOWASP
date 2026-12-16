<?php
/**
 * Secure App - CSRF Protection Configuration
 * 
 * Double-submit cookie pattern with synchronized token
 * Token stored in session, validated on every POST
 */

// CSRF Configuration
define('CSRF_TOKEN_LENGTH', 32);
define('CSRF_COOKIE_NAME', 'csrf_token');
define('CSRF_HEADER_NAME', 'X-CSRF-Token');
define('CSRF_FORM_FIELD', 'csrf_token');

/**
 * Generate and store CSRF token in session
 * @return string
 */
function csrfGenerateToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get current CSRF token (generate if not exists)
 * @return string
 */
function csrfGetToken(): string {
    return csrfGenerateToken();
}

/**
 * Validate CSRF token from request
 * Checks: POST field, Header, Cookie (double-submit)
 * @param string|null $providedToken
 * @return bool
 */
function csrfValidate(?string $providedToken = null): bool {
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    
    if (empty($sessionToken)) {
        return false;
    }
    
    // Check multiple sources
    $token = $providedToken
        ?? ($_POST[CSRF_FORM_FIELD] ?? '')
        ?? ($_SERVER['HTTP_' . strtoupper(str_replace('-', '_', CSRF_HEADER_NAME))] ?? '')
        ?? ($_COOKIE[CSRF_COOKIE_NAME] ?? '');
    
    if (empty($token)) {
        return false;
    }
    
    // Timing-safe comparison
    return hash_equals($sessionToken, $token);
}

/**
 * Generate CSRF token input field for forms
 * @return string HTML input element
 */
if (!function_exists('csrfField')) {
    function csrfField(): string {
        $token = csrfGetToken();
        return '<input type="hidden" name="' . CSRF_FORM_FIELD . '" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}

/**
 * Generate CSRF meta tag for AJAX requests
 * @return string HTML meta tag
 */
function csrfMeta(): string {
    $token = csrfGetToken();
    return '<meta name="csrf-token" content="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Middleware: Verify CSRF on state-changing requests
 * Call at top of POST/PUT/DELETE handlers
 * @throws Exception if validation fails
 */
function csrfVerifyOrFail(): void {
    if (in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE', 'PATCH'])) {
        if (!csrfValidate()) {
            // Log security event
            error_log("CSRF Validation Failed: IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . 
                     " UA=" . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . 
                     " URI=" . ($_SERVER['REQUEST_URI'] ?? 'unknown'));
            
            http_response_code(419); // CSRF Token Mismatch
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'CSRF token validation failed. Please refresh the page and try again.',
                'code' => 'CSRF_FAILED'
            ]);
            exit;
        }
    }
}

/**
 * Rotate CSRF token (call after successful login, password change, etc.)
 */
function csrfRotate(): void {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(CSRF_TOKEN_LENGTH));
}

/**
 * JavaScript helper: Get CSRF token for AJAX
 * Include in your main.js or inline script
 */
function csrfJsConfig(): string {
    $token = csrfGetToken();
    return <<<JS
<script>
window.CSRF_TOKEN = '$token';
window.CSRF_HEADER = '$CSRF_HEADER_NAME';
</script>
JS;
}