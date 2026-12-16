<?php
/**
 * Secure App - Authentication Service
 * 
 * Handles all authentication logic securely
 */

require_once __DIR__ . '/../config/database.php';

class AuthService {
    private PDO $pdo;
    
    public function __construct() {
        $this->pdo = getPDO();
    }
    
    /**
     * Authenticate user
     * @param string $username
     * @param string $password
     * @return array ['success' => bool, 'user' => array|null, 'message' => string]
     */
    public function login(string $username, string $password): array {
        // Input validation
        if (empty($username) || empty($password)) {
            return ['success' => false, 'user' => null, 'message' => 'Username dan password wajib diisi'];
        }
        
        // Prepared statement - prevents SQL injection
        $stmt = $this->pdo->prepare("
            SELECT u.*, 
                   m.nama AS mahasiswa_nama, m.nim,
                   d.nama AS dosen_nama, d.nidn
            FROM users u
            LEFT JOIN mahasiswa m ON u.id = m.user_id
            LEFT JOIN dosen d ON u.id = d.user_id
            WHERE u.username = ? AND u.is_active = 1
        ");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        if (!$user) {
            // Use same delay whether user exists or not (timing attack prevention)
            usleep(100000); // 100ms
            return ['success' => false, 'user' => null, 'message' => 'Username atau password salah'];
        }
        
        // Verify password hash
        if (!password_verify($password, $user['password_hash'])) {
            // Update failed attempts (optional: implement account lockout)
            $this->incrementFailedAttempts($user['id']);
            return ['success' => false, 'user' => null, 'message' => 'Username atau password salah'];
        }
        
        // Check if account locked
        if ($user['locked_until'] && new DateTime($user['locked_until']) > new DateTime()) {
            return ['success' => false, 'user' => null, 'message' => 'Akun terkunci. Silakan coba lagi nanti.'];
        }
        
        // Reset failed attempts on successful login
        $this->resetFailedAttempts($user['id']);
        
        // Update last login
        $this->updateLastLogin($user['id']);
        
        // Build user data (exclude sensitive fields)
        $userData = [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
            'name' => $user['role'] === ROLE_MAHASISWA ? $user['mahasiswa_nama'] 
                        : ($user['role'] === ROLE_DOSEN ? $user['dosen_nama'] : 'Administrator'),
        ];
        
        return ['success' => true, 'user' => $userData, 'message' => 'Login berhasil'];
    }
    
    /**
     * Register new user (admin only)
     * @param string $username
     * @param string $password
     * @param string $role
     * @return array
     */
    public function register(string $username, string $password, string $role): array {
        // Validate input
        if (empty($username) || empty($password)) {
            return ['success' => false, 'message' => 'Username dan password wajib diisi'];
        }
        
        if (!in_array($role, [ROLE_ADMIN, ROLE_DOSEN, ROLE_MAHASISWA], true)) {
            return ['success' => false, 'message' => 'Role tidak valid'];
        }
        
        // Password strength validation
        $passwordError = $this->validatePasswordStrength($password);
        if ($passwordError) {
            return ['success' => false, 'message' => $passwordError];
        }
        
        // Check username exists
        $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            return ['success' => false, 'message' => 'Username sudah terdaftar'];
        }
        
        // Hash password
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Insert user
        $stmt = $this->pdo->prepare("INSERT INTO users (username, password_hash, role, is_active) VALUES (?, ?, ?, 1)");
        $stmt->execute([$username, $hash, $role]);
        
        return ['success' => true, 'message' => 'User berhasil dibuat', 'id' => $this->pdo->lastInsertId()];
    }
    
    /**
     * Change password
     * @param int $userId
     * @param string $oldPassword
     * @param string $newPassword
     * @return array
     */
    public function changePassword(int $userId, string $oldPassword, string $newPassword): array {
        // Get current hash
        $stmt = $this->pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return ['success' => false, 'message' => 'User tidak ditemukan'];
        }
        
        // Verify old password
        if (!password_verify($oldPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Password lama salah'];
        }
        
        // Validate new password strength
        $passwordError = $this->validatePasswordStrength($newPassword);
        if ($passwordError) {
            return ['success' => false, 'message' => $passwordError];
        }
        
        // Hash new password
        $newHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        
        // Update
        $stmt = $this->pdo->prepare("UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?");
        $stmt->execute([$newHash, $userId]);
        
        return ['success' => true, 'message' => 'Password berhasil diubah'];
    }
    
    /**
     * Validate password strength
     * @param string $password
     * @return string|null Error message or null if valid
     */
    private function validatePasswordStrength(string $password): ?string {
        if (strlen($password) < 8) {
            return 'Password minimal 8 karakter';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            return 'Password harus mengandung huruf besar';
        }
        if (!preg_match('/[a-z]/', $password)) {
            return 'Password harus mengandung huruf kecil';
        }
        if (!preg_match('/[0-9]/', $password)) {
            return 'Password harus mengandung angka';
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            return 'Password harus mengandung karakter khusus';
        }
        return null;
    }
    
    /**
     * Increment failed login attempts
     */
    private function incrementFailedAttempts(int $userId): void {
        $stmt = $this->pdo->prepare("
            UPDATE users 
            SET failed_login_attempts = failed_login_attempts + 1,
                locked_until = CASE 
                    WHEN failed_login_attempts + 1 >= 5 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE)
                    ELSE locked_until
                END
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
    }
    
    /**
     * Reset failed login attempts
     */
    private function resetFailedAttempts(int $userId): void {
        $stmt = $this->pdo->prepare("
            UPDATE users 
            SET failed_login_attempts = 0, locked_until = NULL
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
    }
    
    /**
     * Update last login timestamp
     */
    private function updateLastLogin(int $userId): void {
        $stmt = $this->pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$userId]);
    }
    
    /**
     * Get user by ID (for session validation)
     */
    public function getUserById(int $userId): ?array {
        $stmt = $this->pdo->prepare("
            SELECT u.*, 
                   m.nama AS mahasiswa_nama, m.nim,
                   d.nama AS dosen_nama, d.nidn
            FROM users u
            LEFT JOIN mahasiswa m ON u.id = m.user_id
            LEFT JOIN dosen d ON u.id = d.user_id
            WHERE u.id = ? AND u.is_active = 1
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }
}