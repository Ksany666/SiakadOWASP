<?php
/**
 * Secure App - Role-Based Access Control (RBAC)
 * 
 * Centralized authorization middleware
 * Defines permissions per role and provides helper functions
 */

require_once __DIR__ . '/../config/app.php';

// Permission definitions
const PERMISSIONS = [
    // Admin permissions
    ROLE_ADMIN => [
        // Dashboard
        'dashboard.view',
        // Mahasiswa
        'mahasiswa.create', 'mahasiswa.read', 'mahasiswa.update', 'mahasiswa.delete',
        'mahasiswa.import', 'mahasiswa.export',
        // Dosen
        'dosen.create', 'dosen.read', 'dosen.update', 'dosen.delete',
        // Mata Kuliah
        'matakuliah.create', 'matakuliah.read', 'matakuliah.update', 'matakuliah.delete',
        // Kelas
        'kelas.create', 'kelas.read', 'kelas.update', 'kelas.delete',
        'kelas.lock', 'kelas.unlock',
        // Nilai
        'nilai.create', 'nilai.read', 'nilai.update', 'nilai.delete',
        'nilai.override', 'nilai.export', 'nilai.finalize',
        // Pengguna
        'pengguna.create', 'pengguna.read', 'pengguna.update', 'pengguna.delete',
        'pengguna.reset_password',
        // Audit
        'audit.view',
    ],
    
    // Dosen permissions
    ROLE_DOSEN => [
        'dashboard.view',
        'matakuliah.read',           // Own courses
        'kelas.read',                // Own classes
        'mahasiswa.read',            // Students in own classes
        'nilai.create',              // Input grades for own classes
        'nilai.read',                // View grades for own classes
        'nilai.update',              // Update grades (before lock)
        'nilai.export',              // Export own class grades
        'profil.read', 'profil.update',
    ],
    
    // Mahasiswa permissions
    ROLE_MAHASISWA => [
        'dashboard.view',
        'matakuliah.read',           // Enrolled courses
        'kelas.read',                // Enrolled classes (schedule)
        'nilai.read',                // Own grades only
        'profil.read', 'profil.update',
        'jadwal.view',
        'khs.view', 'khs.export',
    ],
];

/**
 * Check if current user has permission
 * @param string $permission
 * @return bool
 */
function can(string $permission): bool {
    $user = currentUser();
    if (!$user) return false;
    
    $rolePerms = PERMISSIONS[$user['role']] ?? [];
    return in_array($permission, $rolePerms, true);
}

/**
 * Check if user has any of the permissions
 * @param array $permissions
 * @return bool
 */
function canAny(array $permissions): bool {
    foreach ($permissions as $perm) {
        if (can($perm)) return true;
    }
    return false;
}

/**
 * Check if user has all permissions
 * @param array $permissions
 * @return bool
 */
function canAll(array $permissions): bool {
    foreach ($permissions as $perm) {
        if (!can($perm)) return false;
    }
    return true;
}

/**
 * Require permission (die with 403 if not allowed)
 * @param string $permission
 */
function requirePermission(string $permission): void {
    if (!can($permission)) {
        logSecurityEvent('PERMISSION_DENIED', "Required: $permission");
        http_response_code(403);
        include __DIR__ . '/../../public/errors/403.php';
        exit;
    }
}

/**
 * Require any of the permissions
 */
function requireAnyPermission(array $permissions): void {
    if (!canAny($permissions)) {
        logSecurityEvent('PERMISSION_DENIED', "Required any of: " . implode(', ', $permissions));
        http_response_code(403);
        include __DIR__ . '/../../public/errors/403.php';
        exit;
    }
}

/**
 * Get permissions for a role
 * @param string $role
 * @return array
 */
function getRolePermissions(string $role): array {
    return PERMISSIONS[$role] ?? [];
}

/**
 * Check ownership (e.g., dosen owns kelas, mahasiswa owns nilai)
 * @param string $resourceType
 * @param int $resourceId
 * @return bool
 */
function owns(string $resourceType, int $resourceId): bool {
    $user = currentUser();
    if (!$user) return false;
    
    // Admin owns everything
    if ($user['role'] === ROLE_ADMIN) return true;
    
    // Delegate to specific ownership checks
    return match($resourceType) {
        'kelas' => ownsKelas($user, $resourceId),
        'nilai' => ownsNilai($user, $resourceId),
        'mahasiswa' => ownsMahasiswa($user, $resourceId),
        'dosen' => ownsDosen($user, $resourceId),
        default => false,
    };
}

/**
 * Dosen owns kelas if they are the assigned lecturer
 */
function ownsKelas(array $user, int $kelasId): bool {
    if ($user['role'] !== ROLE_DOSEN) return false;
    
    $stmt = getPDO()->prepare("
        SELECT k.id FROM kelas k
        JOIN dosen d ON k.dosen_id = d.id
        JOIN users u ON d.user_id = u.id
        WHERE k.id = ? AND u.id = ?
    ");
    $stmt->execute([$kelasId, $user['id']]);
    return (bool)$stmt->fetch();
}

/**
 * Dosen owns nilai if it's for their kelas
 */
function ownsNilai(array $user, int $nilaiId): bool {
    if ($user['role'] !== ROLE_DOSEN) return false;
    
    $stmt = getPDO()->prepare("
        SELECT n.id FROM nilai n
        JOIN kelas_mahasiswa km ON n.kelas_mahasiswa_id = km.id
        JOIN kelas k ON km.kelas_id = k.id
        JOIN dosen d ON k.dosen_id = d.id
        JOIN users u ON d.user_id = u.id
        WHERE n.id = ? AND u.id = ?
    ");
    $stmt->execute([$nilaiId, $user['id']]);
    return (bool)$stmt->fetch();
}

/**
 * Mahasiswa owns their own profile
 */
function ownsMahasiswa(array $user, int $mahasiswaId): bool {
    if ($user['role'] !== ROLE_MAHASISWA) return false;
    
    $stmt = getPDO()->prepare("
        SELECT m.id FROM mahasiswa m
        JOIN users u ON m.user_id = u.id
        WHERE m.id = ? AND u.id = ?
    ");
    $stmt->execute([$mahasiswaId, $user['id']]);
    return (bool)$stmt->fetch();
}

/**
 * Dosen owns their own profile
 */
function ownsDosen(array $user, int $dosenId): bool {
    if ($user['role'] !== ROLE_DOSEN) return false;
    
    $stmt = getPDO()->prepare("
        SELECT d.id FROM dosen d
        JOIN users u ON d.user_id = u.id
        WHERE d.id = ? AND u.id = ?
    ");
    $stmt->execute([$dosenId, $user['id']]);
    return (bool)$stmt->fetch();
}

/**
 * Middleware: Require ownership OR admin
 * @param string $resourceType
 * @param int $resourceId
 */
function requireOwnershipOrAdmin(string $resourceType, int $resourceId): void {
    $user = currentUser();
    if (!$user) {
        requireAuth();
    }
    if ($user['role'] === ROLE_ADMIN) return;
    if (!owns($resourceType, $resourceId)) {
        logSecurityEvent('OWNERSHIP_DENIED', "Resource: $resourceType/$resourceId");
        http_response_code(403);
        include __DIR__ . '/../../public/errors/403.php';
        exit;
    }
}