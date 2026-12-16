<?php
/**
 * Secure App - Database Configuration
 * 
 * SECURE PRACTICES:
 * - PDO with prepared statements (emulation disabled)
 * - Exception error mode
 * - Connection singleton pattern
 * - Proper charset configuration
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'siakad_secure');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// PDO Options for security
const PDO_OPTIONS = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,  // Critical: Use native prepared statements
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET . " COLLATE " . DB_CHARSET . "_unicode_ci",
];

/**
 * Get PDO connection (singleton)
 * @return PDO
 * @throws PDOException
 */
function getPDO(): PDO {
    static $pdo = null;
    
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, PDO_OPTIONS);
    }
    
    return $pdo;
}

/**
 * Execute SELECT query with prepared statement
 * @param string $sql
 * @param array $params
 * @return array
 */
function fetchAll(string $sql, array $params = []): array {
    $pdo = getPDO();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Execute SELECT query, return single row
 * @param string $sql
 * @param array $params
 * @return array|false
 */
function fetchOne(string $sql, array $params = []) {
    $pdo = getPDO();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch() ?: false;
}

/**
 * Execute INSERT/UPDATE/DELETE with prepared statement
 * @param string $sql
 * @param array $params
 * @return int|bool  Affected rows or insert_id
 */
function execute(string $sql, array $params = []) {
    $pdo = getPDO();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount() > 0 ? $pdo->lastInsertId() : false;
}

/**
 * Execute in transaction
 * @param callable $callback  Function(PDO $pdo): mixed
 * @return mixed
 * @throws Exception
 */
function transaction(callable $callback) {
    $pdo = getPDO();
    $pdo->beginTransaction();
    try {
        $result = $callback($pdo);
        $pdo->commit();
        return $result;
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/**
 * Helper: Build WHERE clause with named parameters
 * @param array $conditions  ['column' => value, ...]
 * @param string $prefix     Parameter prefix (default: ':')
 * @return array ['where' => 'col1 = :col1 AND col2 = :col2', 'params' => ['col1' => val1, ...]]
 */
function buildWhere(array $conditions, string $prefix = ':'): array {
    $whereParts = [];
    $params = [];
    foreach ($conditions as $col => $val) {
        $param = $prefix . $col;
        $whereParts[] = "`$col` = $param";
        $params[$col] = $val;
    }
    return [
        'where' => implode(' AND ', $whereParts),
        'params' => $params
    ];
}