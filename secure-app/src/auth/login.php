<?php
/**
 * Secure App - Login Handler
 * 
 * SECURE PRACTICES:
 * - Prepared statements (PDO)
 * - password_verify() for bcrypt/argon2
 * - Rate limiting (5 attempts per 5 min per IP)
 * - Session regeneration on login
 * - Secure session configuration
 * - Generic error messages (no user enumeration)
 * - Audit logging
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/csrf.php';
require_once __DIR__ . '/../services/AuthService.php';

// Already logged in? Redirect to dashboard
if (isLoggedIn()) {
    redirect('/dashboard.php');
}

$error = '';
$oldUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    verifyCsrfOrDie();
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $oldUsername = e($username);
    
    // Rate limiting by IP
    $rateLimitKey = 'login_' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!checkRateLimit($rateLimitKey, 5, 300)) {
        $error = 'Terlalu banyak percobaan login. Silakan coba lagi dalam 5 menit.';
        logSecurityEvent('LOGIN_RATE_LIMITED', "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    } else {
        // Authenticate using service
        $authService = new AuthService();
        $result = $authService->login($username, $password);
        
        if ($result['success']) {
            // Clear rate limit on success
            clearRateLimit($rateLimitKey);
            
            // Regenerate session ID (prevent fixation)
            session_regenerate_id(true);
            
            // Set session data
            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['username'] = $result['user']['username'];
            $_SESSION['role'] = $result['user']['role'];
            $_SESSION['name'] = $result['user']['name'];
            $_SESSION['last_activity'] = time();
            $_SESSION['created'] = time();
            
            // Rotate CSRF token
            csrfRotate();
            
            // Log successful login
            logSecurityEvent('LOGIN_SUCCESS', "User: {$username}");
            
            // Redirect based on role
            switch ($result['user']['role']) {
                case ROLE_ADMIN:
                    redirect('/admin/index.php');
                    break;
                case ROLE_DOSEN:
                    redirect('/dosen/index.php');
                    break;
                case ROLE_MAHASISWA:
                    redirect('/mahasiswa/index.php');
                    break;
                default:
                    redirect('/dashboard.php');
            }
        } else {
            // Record failed attempt
            recordFailedAttempt($rateLimitKey);
            
            // Generic error (no user enumeration)
            $error = 'Username atau password salah';
            
            // Log failed login
            logSecurityEvent('LOGIN_FAILED', "Username: {$username}, IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        }
    }
}

$csrfToken = csrfGetToken();