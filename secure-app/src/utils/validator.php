<?php
/**
 * Secure App - Input Validator
 * 
 * Server-side validation with whitelist approach
 * All validation happens on server; client-side is UX only
 */

class Validator {
    private array $data;
    private array $rules;
    private array $errors = [];
    private array $sanitized = [];
    
    public function __construct(array $data = []) {
        $this->data = $data;
    }
    
    /**
     * Set validation rules
     * @param array $rules ['field' => 'rule1|rule2:param', ...]
     * @return $this
     */
    public function rules(array $rules): self {
        $this->rules = $rules;
        return $this;
    }
    
    /**
     * Run validation
     * @return bool
     */
    public function validate(): bool {
        $this->errors = [];
        $this->sanitized = [];
        
        foreach ($this->rules as $field => $ruleString) {
            $value = $this->data[$field] ?? null;
            $rules = explode('|', $ruleString);
            
            foreach ($rules as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }
                
                $method = 'validate' . ucfirst($rule);
                if (method_exists($this, $method)) {
                    if (!$this->$method($field, $value, $params)) {
                        break; // Stop on first failure for this field
                    }
                }
            }
        }
        
        return empty($this->errors);
    }
    
    /**
     * Get validation errors
     * @return array
     */
    public function errors(): array {
        return $this->errors;
    }
    
    /**
     * Get sanitized/validated data
     * @return array
     */
    public function sanitized(): array {
        return $this->sanitized;
    }
    
    /**
     * Get first error for field
     */
    public function firstError(string $field): ?string {
        return $this->errors[$field][0] ?? null;
    }
    
    // ============================================================
    // Validation Rules
    // ============================================================
    
    protected function validateRequired(string $field, mixed $value): bool {
        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            $this->addError($field, 'Field ini wajib diisi');
            return false;
        }
        return true;
    }
    
    protected function validateString(string $field, mixed $value): bool {
        if (!is_string($value)) {
            $this->addError($field, 'Field ini harus berupa teks');
            return false;
        }
        $this->sanitized[$field] = trim($value);
        return true;
    }
    
    protected function validateInteger(string $field, mixed $value, array $params): bool {
        $val = filter_var($value, FILTER_VALIDATE_INT);
        if ($val === false) {
            $this->addError($field, 'Field ini harus berupa angka bulat');
            return false;
        }
        
        // Check min/max
        if (isset($params[0]) && $val < (int)$params[0]) {
            $this->addError($field, "Nilai minimal {$params[0]}");
            return false;
        }
        if (isset($params[1]) && $val > (int)$params[1]) {
            $this->addError($field, "Nilai maksimal {$params[1]}");
            return false;
        }
        
        $this->sanitized[$field] = $val;
        return true;
    }
    
    protected function validateNumeric(string $field, mixed $value, array $params): bool {
        $val = filter_var($value, FILTER_VALIDATE_FLOAT);
        if ($val === false) {
            $this->addError($field, 'Field ini harus berupa angka');
            return false;
        }
        
        if (isset($params[0]) && $val < (float)$params[0]) {
            $this->addError($field, "Nilai minimal {$params[0]}");
            return false;
        }
        if (isset($params[1]) && $val > (float)$params[1]) {
            $this->addError($field, "Nilai maksimal {$params[1]}");
            return false;
        }
        
        $this->sanitized[$field] = $val;
        return true;
    }
    
    protected function validateEmail(string $field, mixed $value): bool {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->addError($field, 'Format email tidak valid');
            return false;
        }
        $this->sanitized[$field] = strtolower(trim($value));
        return true;
    }
    
    protected function validateMin(string $field, mixed $value, array $params): bool {
        $min = (int)($params[0] ?? 0);
        $length = is_string($value) ? mb_strlen($value) : (is_array($value) ? count($value) : $value);
        
        if ($length < $min) {
            $this->addError($field, "Minimal $min karakter");
            return false;
        }
        return true;
    }
    
    protected function validateMax(string $field, mixed $value, array $params): bool {
        $max = (int)($params[0] ?? PHP_INT_MAX);
        $length = is_string($value) ? mb_strlen($value) : (is_array($value) ? count($value) : $value);
        
        if ($length > $max) {
            $this->addError($field, "Maksimal $max karakter");
            return false;
        }
        return true;
    }
    
    protected function validateBetween(string $field, mixed $value, array $params): bool {
        $min = (int)($params[0] ?? 0);
        $max = (int)($params[1] ?? PHP_INT_MAX);
        $length = is_string($value) ? mb_strlen($value) : (is_array($value) ? count($value) : $value);
        
        if ($length < $min || $length > $max) {
            $this->addError($field, "Panjang harus antara $min dan $max karakter");
            return false;
        }
        return true;
    }
    
    protected function validateIn(string $field, mixed $value, array $params): bool {
        if (!in_array($value, $params, true)) {
            $this->addError($field, 'Nilai tidak valid');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateNotIn(string $field, mixed $value, array $params): bool {
        if (in_array($value, $params, true)) {
            $this->addError($field, 'Nilai tidak diperbolehkan');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateRegex(string $field, mixed $value, array $params): bool {
        $pattern = $params[0] ?? '';
        if (!$pattern || !preg_match($pattern, $value)) {
            $this->addError($field, 'Format tidak valid');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateAlpha(string $field, mixed $value): bool {
        if (!preg_match('/^[A-Za-z\s]+$/', $value)) {
            $this->addError($field, 'Hanya huruf dan spasi yang diperbolehkan');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateAlphaNum(string $field, mixed $value): bool {
        if (!preg_match('/^[A-Za-z0-9]+$/', $value)) {
            $this->addError($field, 'Hanya huruf dan angka yang diperbolehkan');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateAlphaDash(string $field, mixed $value): bool {
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $value)) {
            $this->addError($field, 'Hanya huruf, angka, underscore, dan dash yang diperbolehkan');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateNim(string $field, mixed $value): bool {
        // NIM format: 8-10 digits, typically starts with year
        if (!preg_match('/^\d{8,10}$/', $value)) {
            $this->addError($field, 'NIM harus 8-10 digit angka');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateNidn(string $field, mixed $value): bool {
        // NIDN: 10 digits
        if (!preg_match('/^\d{10}$/', $value)) {
            $this->addError($field, 'NIDN harus 10 digit angka');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validatePhone(string $field, mixed $value): bool {
        // Indonesian phone: 08xx, +628xx, 628xx (10-13 digits)
        $clean = preg_replace('/[^0-9]/', '', $value);
        if (!preg_match('/^(?:08|628|\+628)\d{8,10}$/', $clean)) {
            $this->addError($field, 'Format nomor telepon tidak valid (contoh: 08123456789)');
            return false;
        }
        $this->sanitized[$field] = $clean;
        return true;
    }
    
    protected function validateDate(string $field, mixed $value): bool {
        $date = DateTime::createFromFormat('Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            $this->addError($field, 'Format tanggal tidak valid (YYYY-MM-DD)');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateTime(string $field, mixed $value): bool {
        $time = DateTime::createFromFormat('H:i', $value);
        if (!$time || $time->format('H:i') !== $value) {
            $this->addError($field, 'Format waktu tidak valid (HH:MM)');
            return false;
        }
        $this->sanitized[$field] = $value;
        return true;
    }
    
    protected function validateFile(string $field, mixed $value, array $params): bool {
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            $this->addError($field, 'File wajib diupload');
            return false;
        }
        
        $file = $_FILES[$field];
        $maxSize = (int)($params[0] ?? MAX_UPLOAD_SIZE);
        
        if ($file['size'] > $maxSize) {
            $this->addError($field, 'Ukuran file melebihi batas');
            return false;
        }
        
        // MIME validation would be done in FileUploadService
        $this->sanitized[$field] = $file;
        return true;
    }
    
    protected function validateConfirmed(string $field, mixed $value, array $params): bool {
        $confirmField = $params[0] ?? $field . '_confirmation';
        $confirmValue = $this->data[$confirmField] ?? null;
        
        if ($value !== $confirmValue) {
            $this->addError($field, 'Konfirmasi tidak cocok');
            return false;
        }
        return true;
    }
    
    protected function validateUnique(string $field, mixed $value, array $params): bool {
        // params: table,column,except_id,except_column
        [$table, $column, $exceptId, $exceptColumn] = array_pad($params, 4, null);
        
        $pdo = getPDO();
        $sql = "SELECT COUNT(*) FROM `$table` WHERE `$column` = ?";
        $params = [$value];
        
        if ($exceptId !== null) {
            $sql .= " AND `$exceptColumn` != ?";
            $params[] = $exceptId;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $count = (int)$stmt->fetchColumn();
        
        if ($count > 0) {
            $this->addError($field, "$field sudah digunakan");
            return false;
        }
        return true;
    }
    
    protected function validateExists(string $field, mixed $value, array $params): bool {
        // params: table,column
        [$table, $column] = array_pad($params, 2, 'id');
        
        $pdo = getPDO();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` WHERE `$column` = ?");
        $stmt->execute([$value]);
        $count = (int)$stmt->fetchColumn();
        
        if ($count === 0) {
            $this->addError($field, "$field tidak ditemukan");
            return false;
        }
        return true;
    }
    
    // ============================================================
    // Helper
    // ============================================================
    
    private function addError(string $field, string $message): void {
        $this->errors[$field][] = $message;
    }
    
    // Static helpers
    public static function make(array $data): self {
        return new self($data);
    }
}