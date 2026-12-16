<?php
/**
 * Secure App - Audit Log Service
 * 
 * Comprehensive audit logging for security events
 * Logs to both database (audit_log table) and file (security.log)
 */

require_once __DIR__ . '/../config/database.php';

class AuditLogService {
    private PDO $pdo;
    
    // Action constants
    public const ACTION_LOGIN_SUCCESS = 'LOGIN_SUCCESS';
    public const ACTION_LOGIN_FAILED = 'LOGIN_FAILED';
    public const ACTION_LOGOUT = 'LOGOUT';
    public const ACTION_PASSWORD_CHANGE = 'PASSWORD_CHANGE';
    
    public const ACTION_CREATE = 'CREATE';
    public const ACTION_READ = 'READ';
    public const ACTION_UPDATE = 'UPDATE';
    public const ACTION_DELETE = 'DELETE';
    public const ACTION_EXPORT = 'EXPORT';
    public const ACTION_IMPORT = 'IMPORT';
    
    public const ACTION_GRADE_INPUT = 'GRADE_INPUT';
    public const ACTION_GRADE_OVERRIDE = 'GRADE_OVERRIDE';
    public const ACTION_GRADE_FINALIZE = 'GRADE_FINALIZE';
    
    public const ACTION_UNAUTHORIZED_ACCESS = 'UNAUTHORIZED_ACCESS';
    public const ACTION_PERMISSION_DENIED = 'PERMISSION_DENIED';
    public const ACTION_OWNERSHIP_DENIED = 'OWNERSHIP_DENIED';
    public const ACTION_CSRF_FAILED = 'CSRF_FAILED';
    public const ACTION_RATE_LIMITED = 'RATE_LIMITED';
    
    public function __construct() {
        $this->pdo = getPDO();
    }
    
    /**
     * Log an audit event
     * @param string $action
     * @param string $description
     * @param array $context Additional context (resource_type, resource_id, old_values, new_values, etc.)
     * @param string $status 'success' or 'failed'
     * @return int|null Log ID
     */
    public function log(string $action, string $description = '', array $context = [], string $status = 'success'): ?int {
        $user = $this->getCurrentUser();
        
        $logData = [
            'user_id' => $user['id'] ?? null,
            'username' => $user['username'] ?? 'anonymous',
            'role' => $user['role'] ?? 'unknown',
            'action' => $action,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'status' => $status,
        ];
        
        // Merge context into description if provided
        if (!empty($context)) {
            $contextStr = json_encode($context, JSON_UNESCAPED_UNICODE);
            $logData['description'] = $description . ' | Context: ' . $contextStr;
        }
        
        // Insert to database
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO audit_log (user_id, username, role, action, description, ip_address, user_agent, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $logData['user_id'],
                $logData['username'],
                $logData['role'],
                $logData['action'],
                $logData['description'],
                $logData['ip_address'],
                $logData['user_agent'],
                $logData['status'],
            ]);
            $logId = (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            // Fallback to file only if DB fails
            error_log("AuditLog DB Error: " . $e->getMessage());
            $logId = null;
        }
        
        // Always write to file (immutable log)
        $this->writeToFile($logData);
        
        return $logId;
    }
    
    /**
     * Log CRUD operation with before/after values
     */
    public function logCrud(string $operation, string $table, int $recordId, ?array $oldData = null, ?array $newData = null): void {
        $action = match(strtoupper($operation)) {
            'CREATE' => self::ACTION_CREATE,
            'READ' => self::ACTION_READ,
            'UPDATE' => self::ACTION_UPDATE,
            'DELETE' => self::ACTION_DELETE,
            default => strtoupper($operation),
        };
        
        $context = [
            'table' => $table,
            'record_id' => $recordId,
        ];
        
        if ($oldData !== null) {
            $context['old_values'] = $this->sanitizeForLog($oldData);
        }
        if ($newData !== null) {
            $context['new_values'] = $this->sanitizeForLog($newData);
        }
        
        $description = "$action $table #$recordId";
        $this->log($action, $description, $context);
    }
    
    /**
     * Log grade-specific events
     */
    public function logGradeEvent(string $action, int $kelasMahasiswaId, array $gradeData): void {
        $this->log($action, "Grade event for enrollment #$kelasMahasiswaId", [
            'kelas_mahasiswa_id' => $kelasMahasiswaId,
            'grade_data' => $this->sanitizeForLog($gradeData),
        ]);
    }
    
    /**
     * Get audit logs with filters
     * @param array $filters ['user_id', 'action', 'status', 'date_from', 'date_to', 'limit', 'offset']
     * @return array
     */
    public function getLogs(array $filters = []): array {
        $where = ['1=1'];
        $params = [];
        
        if (!empty($filters['user_id'])) {
            $where[] = 'user_id = ?';
            $params[] = $filters['user_id'];
        }
        if (!empty($filters['action'])) {
            $where[] = 'action = ?';
            $params[] = $filters['action'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'created_at >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'created_at <= ?';
            $params[] = $filters['date_to'];
        }
        
        $sql = "SELECT * FROM audit_log WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC";
        
        $limit = $filters['limit'] ?? 50;
        $offset = $filters['offset'] ?? 0;
        $sql .= " LIMIT $limit OFFSET $offset";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get audit log statistics
     */
    public function getStats(): array {
        $stats = [];
        
        // Total logs
        $stats['total'] = (int)$this->pdo->query("SELECT COUNT(*) FROM audit_log")->fetchColumn();
        
        // By status
        $stmt = $this->pdo->query("SELECT status, COUNT(*) as count FROM audit_log GROUP BY status");
        $stats['by_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // By action (top 10)
        $stmt = $this->pdo->query("SELECT action, COUNT(*) as count FROM audit_log GROUP BY action ORDER BY count DESC LIMIT 10");
        $stats['by_action'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // By role
        $stmt = $this->pdo->query("SELECT role, COUNT(*) as count FROM audit_log GROUP BY role");
        $stats['by_role'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        // Recent failed events
        $stmt = $this->pdo->prepare("SELECT * FROM audit_log WHERE status = 'failed' ORDER BY created_at DESC LIMIT 20");
        $stmt->execute();
        $stats['recent_failed'] = $stmt->fetchAll();
        
        return $stats;
    }
    
    /**
     * Get current user from session
     */
    private function getCurrentUser(): array {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return [
            'id' => $_SESSION['user_id'] ?? null,
            'username' => $_SESSION['username'] ?? 'anonymous',
            'role' => $_SESSION['role'] ?? 'unknown',
        ];
    }
    
    /**
     * Log access denied / IDOR attempt
     */
    public function logAccessDenied(string $resource, string $description = ''): void {
        $this->log('ACCESS_DENIED', "[$resource] $description", [], 'failed');
    }

    /**
     * Write log entry to file
     */
    private function writeToFile(array $logData): void {
        $logLine = sprintf(
            "[%s] %s | User: %s (%s) | IP: %s | Action: %s | Status: %s | Desc: %s\n",
            date('Y-m-d H:i:s'),
            $logData['ip_address'],
            $logData['username'],
            $logData['role'],
            $logData['ip_address'],
            $logData['action'],
            $logData['status'],
            $logData['description']
        );
        
        $logFile = __DIR__ . '/../../storage/logs/security.log';
        file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Sanitize data for logging (remove sensitive fields)
     */
    private function sanitizeForLog(array $data): array {
        $sensitiveKeys = ['password', 'password_hash', 'token', 'secret', 'key', 'csrf'];
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            $lowerKey = strtolower($key);
            $isSensitive = false;
            foreach ($sensitiveKeys as $sensitive) {
                if (str_contains($lowerKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }
            $sanitized[$key] = $isSensitive ? '[REDACTED]' : $value;
        }
        
        return $sanitized;
    }
}