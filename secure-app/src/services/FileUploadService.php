<?php
/**
 * Secure App - File Upload Service
 * 
 * Secure file upload handling:
 * - MIME type validation (not just extension)
 * - File size limits
 * - Random filename generation
 * - Storage outside webroot
 * - Secure serving via script
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

class FileUploadService {
    private string $uploadDir;
    private array $allowedMimes;
    private array $allowedExtensions;
    private int $maxSize;
    
    public function __construct() {
        $this->uploadDir = UPLOAD_DIR;
        $this->allowedMimes = ALLOWED_MIME_TYPES;
        $this->allowedExtensions = ALLOWED_EXTENSIONS;
        $this->maxSize = MAX_UPLOAD_SIZE;
        
        // Ensure upload directory exists
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
        
        // Ensure .htaccess to prevent direct execution
        $this->ensureHtaccess();
    }
    
    /**
     * Handle file upload securely
     * @param array $file $_FILES['field_name']
     * @param string $subdir Subdirectory (e.g., 'foto', 'dokumen')
     * @return array ['success' => bool, 'filename' => string|null, 'path' => string|null, 'error' => string|null]
     */
    public function upload(array $file, string $subdir = ''): array {
        // Validate upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => $this->getUploadErrorMessage($file['error'])];
        }
        
        // Validate file size
        if ($file['size'] > $this->maxSize) {
            return ['success' => false, 'error' => 'Ukuran file melebihi batas maksimum ' . $this->formatBytes($this->maxSize)];
        }
        
        // Validate MIME type (using finfo, not $_FILES['type'] which is user-controlled)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime, $this->allowedMimes, true)) {
            return ['success' => false, 'error' => 'Tipe file tidak diizinkan. Hanya: ' . implode(', ', $this->allowedMimes)];
        }
        
        // Validate extension matches MIME
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $this->allowedExtensions, true)) {
            return ['success' => false, 'error' => 'Ekstensi file tidak diizinkan'];
        }
        
        // Additional check: verify it's actually an image (for image uploads)
        if (str_starts_with($mime, 'image/')) {
            $imageInfo = getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                return ['success' => false, 'error' => 'File bukan gambar valid'];
            }
        }
        
        // Generate secure random filename
        $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
        
        // Create subdirectory if needed
        $targetDir = $this->uploadDir . ($subdir ? '/' . $subdir : '');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        
        $targetPath = $targetDir . '/' . $randomName;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            return ['success' => false, 'error' => 'Gagal menyimpan file'];
        }
        
        // Set restrictive permissions (no execute)
        chmod($targetPath, 0644);
        
        // Return relative path for database storage
        $relativePath = ($subdir ? $subdir . '/' : '') . $randomName;
        
        return [
            'success' => true,
            'filename' => $randomName,
            'original_name' => $file['name'],
            'path' => $relativePath,
            'full_path' => $targetPath,
            'mime' => $mime,
            'size' => $file['size'],
        ];
    }
    
    /**
     * Delete file
     * @param string $relativePath
     * @return bool
     */
    public function delete(string $relativePath): bool {
        // Prevent path traversal
        $relativePath = $this->sanitizePath($relativePath);
        $fullPath = $this->uploadDir . '/' . $relativePath;
        
        // Ensure file is within upload directory
        $realUploadDir = realpath($this->uploadDir);
        $realFilePath = realpath($fullPath);
        
        if ($realFilePath === false || strpos($realFilePath, $realUploadDir) !== 0) {
            return false;
        }
        
        return @unlink($fullPath);
    }
    
    /**
     * Get file info for serving
     * @param string $relativePath
     * @return array|null
     */
    public function getFileInfo(string $relativePath): ?array {
        $relativePath = $this->sanitizePath($relativePath);
        $fullPath = $this->uploadDir . '/' . $relativePath;
        
        // Security: ensure file is within upload directory
        $realUploadDir = realpath($this->uploadDir);
        $realFilePath = realpath($fullPath);
        
        if ($realFilePath === false || strpos($realFilePath, $realUploadDir) !== 0) {
            return null;
        }
        
        if (!is_file($fullPath)) {
            return null;
        }
        
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fullPath);
        finfo_close($finfo);
        
        return [
            'path' => $fullPath,
            'mime' => $mime,
            'size' => filesize($fullPath),
            'name' => basename($relativePath),
        ];
    }
    
    /**
     * Sanitize path to prevent directory traversal
     */
    private function sanitizePath(string $path): string {
        // Remove any directory traversal attempts
        $path = str_replace(['../', '..\\', './', '.\\'], '', $path);
        // Normalize path separators
        $path = str_replace('\\', '/', $path);
        // Remove leading/trailing slashes
        $path = trim($path, '/');
        return $path;
    }
    
    /**
     * Ensure .htaccess exists in upload directory to prevent script execution
     */
    private function ensureHtaccess(): void {
        $htaccessPath = $this->uploadDir . '/.htaccess';
        if (!file_exists($htaccessPath)) {
            $content = <<<HTACCESS
# Prevent direct access to uploaded files
# Serve via PHP script only
Options -ExecCGI
AddHandler cgi-script .php .php3 .php4 .php5 .phtml .pl .py .jsp .asp .htm .html .shtml .sh .cgi
<FilesMatch "\.(php|php3|php4|php5|phtml|pl|py|jsp|asp|htm|html|shtml|sh|cgi)$">
    Require all denied
</FilesMatch>
# Disable PHP engine
<IfModule mod_php.c>
    php_flag engine off
</IfModule>
# Prevent directory listing
Options -Indexes
HTACCESS;
            file_put_contents($htaccessPath, $content);
        }
    }
    
    /**
     * Get human-readable upload error message
     */
    private function getUploadErrorMessage(int $errorCode): string {
        return match($errorCode) {
            UPLOAD_ERR_INI_SIZE => 'File melebihi batas upload_max_filesize di php.ini',
            UPLOAD_ERR_FORM_SIZE => 'File melebihi batas MAX_FILE_SIZE di form',
            UPLOAD_ERR_PARTIAL => 'Upload file hanya sebagian',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
            UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh ekstensi PHP',
            default => 'Error upload tidak diketahui',
        };
    }
    
    /**
     * Format bytes to human readable
     */
    private function formatBytes(int $bytes): string {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}