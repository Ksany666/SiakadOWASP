<?php
/**
 * Vulnerable App - Login Handler
 * 
 * INTENTIONALLY VULNERABLE:
 * - SQL Injection via string concatenation
 * - Plaintext/MD5 password comparison
 * - No rate limiting
 * - No session regeneration
 * - Verbose error messages
 * - SQL error exposure
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

// Already logged in? Redirect to dashboard
if (isLoggedIn()) {
    redirect('/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // VULNERABLE: Direct string concatenation (SQL Injection)
    // Try: username: admin' --  password: anything
    $sql = "SELECT * FROM `users` WHERE `username` = '$username' AND `password_hash` = '$password'";
    
    // Also vulnerable: MD5 comparison (if password stored as MD5)
    $sqlMd5 = "SELECT * FROM `users` WHERE `username` = '$username' AND `password_hash` = MD5('$password')";
    
    $conn = getVulnConnection();
    
    // Try plaintext first
    $result = $conn->query($sql);
    
    // If not found, try MD5
    if (!$result || $result->num_rows === 0) {
        $result = $conn->query($sqlMd5);
    }
    
    // VULNERABLE: Exposes SQL error details
    if (!$result) {
        $error = "Database error: " . $conn->error;
    } elseif ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // VULNERABLE: No session regeneration (session fixation)
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        
        // VULNERABLE: No last_activity tracking, no timeout
        
        // Redirect based on role
        switch ($user['role']) {
            case 'admin':
                redirect('/admin/index.php');
                break;
            case 'dosen':
                redirect('/dosen/index.php');
                break;
            case 'mahasiswa':
                redirect('/mahasiswa/index.php');
                break;
            default:
                redirect('/dashboard.php');
        }
    } else {
        // VULNERABLE: Reveals if username exists (user enumeration)
        $error = "Username atau password salah";
    }
    
    $conn->close();
}