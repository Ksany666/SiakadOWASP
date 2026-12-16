<?php
/**
 * Vulnerable App - Database Configuration
 * 
 * INTENTIONALLY INSECURE:
 * - Uses mysqli with string concatenation (no prepared statements)
 * - Root user with empty password (default Laragon)
 * - No error handling/exceptions
 * - Exposes connection globally
 */

// Database credentials (DEFAULT LARAGON - INSECURE)
define('DB_HOST', 'localhost');
define('DB_NAME', 'siakad_vuln');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Get mysqli connection (VULNERABLE - no exception handling)
 * @return mysqli|false
 */
function getVulnConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        // VULNERABLE: Exposes internal error details
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset(DB_CHARSET);
    return $conn;
}

/**
 * Execute query directly (VULNERABLE - encourages string concatenation)
 * @param string $sql
 * @return mysqli_result|bool
 */
function vulnQuery($sql) {
    $conn = getVulnConnection();
    $result = $conn->query($sql);
    $conn->close();
    return $result;
}

/**
 * Fetch single row (VULNERABLE - no prepared statements)
 * @param string $sql
 * @return array|null
 */
function vulnFetchOne($sql) {
    $conn = getVulnConnection();
    $result = $conn->query($sql);
    $row = $result ? $result->fetch_assoc() : null;
    $conn->close();
    return $row;
}

/**
 * Fetch all rows (VULNERABLE - no prepared statements)
 * @param string $sql
 * @return array
 */
function vulnFetchAll($sql) {
    $conn = getVulnConnection();
    $result = $conn->query($sql);
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    $conn->close();
    return $rows;
}

/**
 * Execute INSERT/UPDATE/DELETE (VULNERABLE - returns insert_id)
 * @param string $sql
 * @return int|bool
 */
function vulnExecute($sql) {
    $conn = getVulnConnection();
    $result = $conn->query($sql);
    $insertId = $conn->insert_id;
    $conn->close();
    return $result ? $insertId : false;
}