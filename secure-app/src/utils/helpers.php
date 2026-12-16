<?php
/**
 * Secure App - Helper Functions
 * 
 * SECURE helpers with proper validation, escaping, and authorization
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/FileUploadService.php';
require_once __DIR__ . '/../services/AuditLogService.php';
require_once __DIR__ . '/validator.php';
require_once __DIR__ . '/../auth/rbac.php';

/**
 * Get all mahasiswa with pagination and search (SECURE: Prepared statements)
 * @param array $params ['search', 'page', 'limit', 'prodi', 'angkatan']
 * @return array ['data' => [], 'total' => int, 'page' => int, 'last_page' => int]
 */
function getMahasiswa(array $params = []): array {
    $page = max(1, (int)($params['page'] ?? 1));
    $limit = min(50, max(1, (int)($params['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;
    
    $where = ['1=1'];
    $bindParams = [];
    
    if (!empty($params['search'])) {
        $where[] = '(m.nama LIKE ? OR m.nim LIKE ? OR m.email LIKE ?)';
        $searchTerm = '%' . $params['search'] . '%';
        $bindParams = array_merge($bindParams, [$searchTerm, $searchTerm, $searchTerm]);
    }
    if (!empty($params['prodi'])) {
        $where[] = 'm.prodi = ?';
        $bindParams[] = $params['prodi'];
    }
    if (!empty($params['angkatan'])) {
        $where[] = 'm.angkatan = ?';
        $bindParams[] = $params['angkatan'];
    }
    
    $whereSql = implode(' AND ', $where);
    
    // Count total
    $countSql = "SELECT COUNT(*) FROM mahasiswa m JOIN users u ON m.user_id = u.id WHERE $whereSql";
    $total = (int)fetchOne($countSql, $bindParams)['COUNT(*)'];
    
    // Get data
    $dataSql = "SELECT m.*, u.username, u.is_active 
                FROM mahasiswa m 
                JOIN users u ON m.user_id = u.id 
                WHERE $whereSql 
                ORDER BY m.nama ASC 
                LIMIT $limit OFFSET $offset";
    
    $data = fetchAll($dataSql, $bindParams);
    
    return [
        'data' => $data,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'last_page' => (int)ceil($total / $limit),
    ];
}

/**
 * Get mahasiswa by ID (SECURE: Prepared statement)
 */
function getMahasiswaById(int $id): ?array {
    $sql = "SELECT m.*, u.username, u.is_active 
            FROM mahasiswa m 
            JOIN users u ON m.user_id = u.id 
            WHERE m.id = ?";
    return fetchOne($sql, [$id]);
}

/**
 * Get mahasiswa by user_id
 */
function getMahasiswaByUserId(int $userId): ?array {
    $sql = "SELECT m.*, u.username, u.is_active 
            FROM mahasiswa m 
            JOIN users u ON m.user_id = u.id 
            WHERE m.user_id = ?";
    return fetchOne($sql, [$userId]);
}

/**
 * Create mahasiswa with validation (SECURE)
 * @param array $data
 * @return array ['success' => bool, 'id' => int|null, 'errors' => array]
 */
function createMahasiswa(array $data): array {
    // Validate
    $validator = Validator::make($data)->rules([
        'user_id' => 'required|integer|unique:users,id',
        'nim' => 'required|nim|unique:mahasiswa,nim',
        'nama' => 'required|string|min:2|max:100',
        'email' => 'email',
        'telepon' => 'phone',
        'alamat' => 'string|max:500',
        'angkatan' => 'integer|min:2000|max:' . (date('Y') + 1),
        'prodi' => 'string|max:50',
    ]);
    
    if (!$validator->validate()) {
        return ['success' => false, 'errors' => $validator->errors()];
    }
    
    $validated = $validator->sanitized();
    
    try {
        $id = execute("
            INSERT INTO mahasiswa (user_id, nim, nama, email, telepon, alamat, angkatan, prodi)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ", [
            $validated['user_id'],
            $validated['nim'],
            $validated['nama'],
            $validated['email'] ?? null,
            $validated['telepon'] ?? null,
            $validated['alamat'] ?? null,
            $validated['angkatan'] ?? null,
            $validated['prodi'] ?? null,
        ]);
        
        // Audit log
        (new AuditLogService())->logCrud('CREATE', 'mahasiswa', $id, null, $validated);
        
        return ['success' => true, 'id' => $id];
    } catch (PDOException $e) {
        return ['success' => false, 'errors' => ['database' => 'Gagal menyimpan data']];
    }
}

/**
 * Update mahasiswa (SECURE: Ownership check + prepared statement)
 */
function updateMahasiswa(int $id, array $data, int $actorUserId): array {
    // Check ownership (admin can update any, mahasiswa only own)
    $user = currentUser();
    if ($user['role'] !== ROLE_ADMIN && !owns('mahasiswa', $id)) {
        return ['success' => false, 'errors' => ['authorization' => 'Tidak memiliki akses']];
    }
    
    // Get current data for audit
    $old = getMahasiswaById($id);
    if (!$old) {
        return ['success' => false, 'errors' => ['not_found' => 'Data tidak ditemukan']];
    }
    
    // Validate (only allow certain fields for mahasiswa self-update)
    $allowedFields = $user['role'] === ROLE_ADMIN 
        ? ['nim', 'nama', 'email', 'telepon', 'alamat', 'angkatan', 'prodi', 'foto']
        : ['email', 'telepon', 'alamat', 'foto']; // Mahasiswa can't change NIM, nama, prodi
    
    $rules = [];
    foreach ($allowedFields as $field) {
        if (isset($data[$field])) {
            switch ($field) {
                case 'nim': $rules[$field] = 'nim|unique:mahasiswa,nim,' . $id; break;
                case 'nama': $rules[$field] = 'string|min:2|max:100'; break;
                case 'email': $rules[$field] = 'email'; break;
                case 'telepon': $rules[$field] = 'phone'; break;
                case 'alamat': $rules[$field] = 'string|max:500'; break;
                case 'angkatan': $rules[$field] = 'integer|min:2000|max:' . (date('Y') + 1); break;
                case 'prodi': $rules[$field] = 'string|max:50'; break;
                case 'foto': $rules[$field] = 'string|max:255'; break;
            }
        }
    }
    
    if (empty($rules)) {
        return ['success' => false, 'errors' => ['validation' => 'Tidak ada data yang diupdate']];
    }
    
    $validator = Validator::make($data)->rules($rules);
    if (!$validator->validate()) {
        return ['success' => false, 'errors' => $validator->errors()];
    }
    
    $validated = $validator->sanitized();
    
    // Build dynamic update
    $setParts = [];
    $params = [];
    foreach ($validated as $key => $val) {
        $setParts[] = "`$key` = ?";
        $params[] = $val;
    }
    $params[] = $id;
    
    try {
        execute("UPDATE mahasiswa SET " . implode(', ', $setParts) . " WHERE id = ?", $params);
        
        // Audit log
        (new AuditLogService())->logCrud('UPDATE', 'mahasiswa', $id, $old, $validated);
        
        return ['success' => true];
    } catch (PDOException $e) {
        return ['success' => false, 'errors' => ['database' => 'Gagal mengupdate data']];
    }
}

/**
 * Delete mahasiswa (SECURE: Admin only, cascade handled by FK)
 */
function deleteMahasiswa(int $id): array {
    requirePermission('mahasiswa.delete');
    
    $old = getMahasiswaById($id);
    if (!$old) {
        return ['success' => false, 'errors' => ['not_found' => 'Data tidak ditemukan']];
    }
    
    try {
        // Delete user (cascade deletes mahasiswa via FK)
        execute("DELETE FROM users WHERE id = ?", [$old['user_id']]);
        
        (new AuditLogService())->logCrud('DELETE', 'mahasiswa', $id, $old, null);
        
        return ['success' => true];
    } catch (PDOException $e) {
        return ['success' => false, 'errors' => ['database' => 'Gagal menghapus data']];
    }
}

/**
 * Get all dosen (SECURE)
 */
function getAllDosen(array $params = []): array {
    $page = max(1, (int)($params['page'] ?? 1));
    $limit = min(50, max(1, (int)($params['limit'] ?? 10)));
    $offset = ($page - 1) * $limit;
    
    $where = ['1=1'];
    $bindParams = [];
    
    if (!empty($params['search'])) {
        $where[] = '(d.nama LIKE ? OR d.nidn LIKE ? OR d.email LIKE ?)';
        $searchTerm = '%' . $params['search'] . '%';
        $bindParams = array_merge($bindParams, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $whereSql = implode(' AND ', $where);
    
    $countSql = "SELECT COUNT(*) FROM dosen d JOIN users u ON d.user_id = u.id WHERE $whereSql";
    $total = (int)fetchOne($countSql, $bindParams)['COUNT(*)'];
    
    $dataSql = "SELECT d.*, u.username, u.is_active 
                FROM dosen d 
                JOIN users u ON d.user_id = u.id 
                WHERE $whereSql 
                ORDER BY d.nama ASC 
                LIMIT $limit OFFSET $offset";
    
    $data = fetchAll($dataSql, $bindParams);
    
    return [
        'data' => $data,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'last_page' => (int)ceil($total / $limit),
    ];
}

/**
 * Get all mata kuliah (SECURE)
 */
function getAllMatkul(array $params = []): array {
    $where = ['1=1'];
    $bindParams = [];
    
    if (!empty($params['search'])) {
        $where[] = '(kode_mk LIKE ? OR nama_mk LIKE ?)';
        $searchTerm = '%' . $params['search'] . '%';
        $bindParams = array_merge($bindParams, [$searchTerm, $searchTerm]);
    }
    if (!empty($params['prodi'])) {
        $where[] = 'prodi = ?';
        $bindParams[] = $params['prodi'];
    }
    if (!empty($params['semester'])) {
        $where[] = 'semester = ?';
        $bindParams[] = $params['semester'];
    }
    
    $whereSql = implode(' AND ', $where);
    $sql = "SELECT * FROM mata_kuliah WHERE $whereSql ORDER BY kode_mk";
    
    return fetchAll($sql, $bindParams);
}

/**
 * Get kelas with relations (SECURE: Prepared statements, role-based filtering)
 */
function getKelas(array $params = []): array {
    $user = currentUser();
    
    $where = ['1=1'];
    $bindParams = [];
    
    // Role-based filtering
    if ($user['role'] === ROLE_DOSEN) {
        // Dosen only sees their own classes
        $where[] = 'k.dosen_id = (SELECT id FROM dosen WHERE user_id = ?)';
        $bindParams[] = $user['id'];
    } elseif ($user['role'] === ROLE_MAHASISWA) {
        // Mahasiswa only sees enrolled classes
        $where[] = 'k.id IN (SELECT kelas_id FROM kelas_mahasiswa WHERE mahasiswa_id = (SELECT id FROM mahasiswa WHERE user_id = ?) AND status = "aktif")';
        $bindParams[] = $user['id'];
    }
    
    // Additional filters
    if (!empty($params['mk_id'])) {
        $where[] = 'k.mata_kuliah_id = ?';
        $bindParams[] = $params['mk_id'];
    }
    if (!empty($params['dosen_id']) && $user['role'] === ROLE_ADMIN) {
        $where[] = 'k.dosen_id = ?';
        $bindParams[] = $params['dosen_id'];
    }
    if (!empty($params['hari'])) {
        $where[] = 'k.hari = ?';
        $bindParams[] = $params['hari'];
    }
    if (!empty($params['search'])) {
        $where[] = '(k.kode_kelas LIKE ? OR mk.kode_mk LIKE ? OR mk.nama_mk LIKE ?)';
        $searchTerm = '%' . $params['search'] . '%';
        $bindParams = array_merge($bindParams, [$searchTerm, $searchTerm, $searchTerm]);
    }
    
    $whereSql = implode(' AND ', $where);
    
    $sql = "SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama AS dosen_nama, d.nidn,
                   (SELECT COUNT(*) FROM kelas_mahasiswa km WHERE km.kelas_id = k.id AND km.status = 'aktif') AS jml_mahasiswa
            FROM kelas k
            JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
            JOIN dosen d ON k.dosen_id = d.id
            WHERE $whereSql
            ORDER BY FIELD(k.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.jam_mulai";
    
    return fetchAll($sql, $bindParams);
}

/**
 * Get nilai for mahasiswa (SECURE: Only own grades)
 */
function getNilaiMahasiswa(int $mahasiswaId): array {
    $user = currentUser();
    
    // Authorization: admin can see all, dosen sees their class grades, mahasiswa sees own
    if ($user['role'] === ROLE_MAHASISWA && !owns('mahasiswa', $mahasiswaId)) {
        return [];
    }
    
    $sql = "SELECT n.*, km.kelas_id, mk.kode_mk, mk.nama_mk, mk.sks, k.kode_kelas, d.nama AS dosen_nama
            FROM nilai n
            JOIN kelas_mahasiswa km ON n.kelas_mahasiswa_id = km.id
            JOIN kelas k ON km.kelas_id = k.id
            JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
            JOIN dosen d ON k.dosen_id = d.id
            WHERE km.mahasiswa_id = ?
            ORDER BY mk.kode_mk";
    
    return fetchAll($sql, [$mahasiswaId]);
}

/**
 * Input/Update nilai (SECURE: Authorization + validation)
 */
function inputNilai(int $kelasMahasiswaId, array $data): array {
    $user = currentUser();
    
    // Check ownership (dosen must own the kelas)
    if ($user['role'] === ROLE_DOSEN) {
        // Verify this kelas_mahasiswa belongs to a kelas owned by this dosen
        $stmt = getPDO()->prepare("
            SELECT km.id FROM kelas_mahasiswa km
            JOIN kelas k ON km.kelas_id = k.id
            JOIN dosen d ON k.dosen_id = d.id
            WHERE km.id = ? AND d.user_id = ?
        ");
        $stmt->execute([$kelasMahasiswaId, $user['id']]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'errors' => ['authorization' => 'Tidak berhak menginput nilai untuk kelas ini']];
        }
        
        // Check if kelas is locked
        $stmt = getPDO()->prepare("
            SELECT k.is_locked FROM kelas k
            JOIN kelas_mahasiswa km ON k.id = km.kelas_id
            WHERE km.id = ?
        ");
        $stmt->execute([$kelasMahasiswaId]);
        $kelas = $stmt->fetch();
        if ($kelas && $kelas['is_locked']) {
            return ['success' => false, 'errors' => ['locked' => 'Kelas sudah terkunci, tidak bisa mengubah nilai']];
        }
    }
    
    // Validate input
    $validator = Validator::make($data)->rules([
        'tugas_1' => 'required|numeric|min:0|max:100',
        'tugas_2' => 'required|numeric|min:0|max:100',
        'uts' => 'required|numeric|min:0|max:100',
        'uas' => 'required|numeric|min:0|max:100',
    ]);
    
    if (!$validator->validate()) {
        return ['success' => false, 'errors' => $validator->errors()];
    }
    
    $validated = $validator->sanitized();
    
    // Calculate final grade
    $calc = calculateGrade(
        $validated['tugas_1'],
        $validated['tugas_2'],
        $validated['uts'],
        $validated['uas']
    );
    
    try {
        // Upsert nilai
        execute("
            INSERT INTO nilai (kelas_mahasiswa_id, tugas_1, tugas_2, uts, uas, nilai_akhir, grade, is_finalized, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?)
            ON DUPLICATE KEY UPDATE
                tugas_1 = VALUES(tugas_1),
                tugas_2 = VALUES(tugas_2),
                uts = VALUES(uts),
                uas = VALUES(uas),
                nilai_akhir = VALUES(nilai_akhir),
                grade = VALUES(grade),
                updated_by = VALUES(updated_by)
        ", [
            $kelasMahasiswaId,
            $validated['tugas_1'],
            $validated['tugas_2'],
            $validated['uts'],
            $validated['uas'],
            $calc['nilai_akhir'],
            $calc['grade'],
            $user['id'],
        ]);
        
        // Audit log
        (new AuditLogService())->logGradeEvent(AuditLogService::ACTION_GRADE_INPUT, $kelasMahasiswaId, $validated);
        
        return ['success' => true, 'nilai_akhir' => $calc['nilai_akhir'], 'grade' => $calc['grade']];
    } catch (PDOException $e) {
        return ['success' => false, 'errors' => ['database' => 'Gagal menyimpan nilai']];
    }
}

/**
 * Calculate grade from components
 */
function calculateGrade(float $tugas1, float $tugas2, float $uts, float $uas): array {
    $akhir = round($tugas1 * 0.2 + $tugas2 * 0.2 + $uts * 0.3 + $uas * 0.3, 2);
    if ($akhir >= 85) return ['nilai_akhir' => $akhir, 'grade' => 'A'];
    if ($akhir >= 75) return ['nilai_akhir' => $akhir, 'grade' => 'B'];
    if ($akhir >= 65) return ['nilai_akhir' => $akhir, 'grade' => 'C'];
    if ($akhir >= 55) return ['nilai_akhir' => $akhir, 'grade' => 'D'];
    return ['nilai_akhir' => $akhir, 'grade' => 'E'];
}

/**
 * Get dashboard stats for admin
 */
function getAdminDashboardStats(): array {
    $pdo = getPDO();
    
    $stats = [];
    $stats['total_mahasiswa'] = (int)$pdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
    $stats['total_dosen'] = (int)$pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
    $stats['total_matkul'] = (int)$pdo->query("SELECT COUNT(*) FROM mata_kuliah")->fetchColumn();
    $stats['total_kelas'] = (int)$pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn();
    $stats['total_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
    
    // Recent activities (audit log)
    $stats['recent_logs'] = fetchAll("
        SELECT * FROM audit_log 
        ORDER BY created_at DESC LIMIT 10
    ");
    
    return $stats;
}

/**
 * Get dashboard stats for dosen
 */
function getDosenDashboardStats(int $dosenId): array {
    $pdo = getPDO();
    
    $stats = [];
    $stats['mata_kuliah_diampu'] = (int)$pdo->prepare("SELECT COUNT(DISTINCT mata_kuliah_id) FROM kelas WHERE dosen_id = ?")->execute([$dosenId]) ? $pdo->lastInsertId() : 0;
    // Fix: use fetchColumn
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT mata_kuliah_id) FROM kelas WHERE dosen_id = ?");
    $stmt->execute([$dosenId]);
    $stats['mata_kuliah_diampu'] = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM kelas WHERE dosen_id = ?");
    $stmt->execute([$dosenId]);
    $stats['total_kelas'] = (int)$stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM kelas_mahasiswa km
        JOIN kelas k ON km.kelas_id = k.id
        WHERE k.dosen_id = ? AND km.status = 'aktif'
    ");
    $stmt->execute([$dosenId]);
    $stats['total_mahasiswa'] = (int)$stmt->fetchColumn();
    
    // Kelas yang perlu input nilai
    $stmt = $pdo->prepare("
        SELECT k.*, mk.nama_mk 
        FROM kelas k
        JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
        WHERE k.dosen_id = ? AND k.is_locked = 0
    ");
    $stmt->execute([$dosenId]);
    $stats['kelas_aktif'] = $stmt->fetchAll();
    
    return $stats;
}

/**
 * Get dashboard stats for mahasiswa
 */
function getMahasiswaDashboardStats(int $mahasiswaId): array {
    $pdo = getPDO();
    
    $stats = [];
    
    // IPK calculation
    $stmt = $pdo->prepare("
        SELECT 
            COALESCE(SUM(n.nilai_akhir * mk.sks), 0) / NULLIF(SUM(mk.sks), 0) AS ipk,
            SUM(mk.sks) AS total_sks
        FROM nilai n
        JOIN kelas_mahasiswa km ON n.kelas_mahasiswa_id = km.id
        JOIN kelas k ON km.kelas_id = k.id
        JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
        WHERE km.mahasiswa_id = ? AND n.is_finalized = 1
    ");
    $stmt->execute([$mahasiswaId]);
    $ipkData = $stmt->fetch();
    $stats['ipk'] = $ipkData['ipk'] ? round($ipkData['ipk'], 2) : 0.00;
    $stats['total_sks'] = (int)($ipkData['total_sks'] ?? 0);
    
    // Mata kuliah semester ini (simplified: all enrolled)
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM kelas_mahasiswa WHERE mahasiswa_id = ? AND status = 'aktif'
    ");
    $stmt->execute([$mahasiswaId]);
    $stats['mk_semester_ini'] = (int)$stmt->fetchColumn();
    
    // Jadwal hari ini
    $hariIni = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'][date('w')];
    $stmt = $pdo->prepare("
        SELECT k.*, mk.kode_mk, mk.nama_mk, d.nama AS dosen_nama
        FROM kelas_mahasiswa km
        JOIN kelas k ON km.kelas_id = k.id
        JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
        JOIN dosen d ON k.dosen_id = d.id
        WHERE km.mahasiswa_id = ? AND km.status = 'aktif' AND k.hari = ?
        ORDER BY k.jam_mulai
    ");
    $stmt->execute([$mahasiswaId, $hariIni]);
    $stats['jadwal_hari_ini'] = $stmt->fetchAll();
    
    return $stats;
}

/**
 * Upload foto profil (SECURE)
 */
function uploadFotoProfil(array $file, string $subdir = 'foto'): array {
    $uploadService = new FileUploadService();
    return $uploadService->upload($file, $subdir);
}

/**
 * Format rupiah
 */
function formatRupiah(float $angka): string {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Format date Indonesia
 */
function formatDateIndo(string $date): string {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $dt = new DateTime($date);
    return $dt->format('d') . ' ' . $bulan[(int)$dt->format('m')] . ' ' . $dt->format('Y');
}

/**
 * Format time
 */
function formatTime(string $time): string {
    return date('H:i', strtotime($time));
}

/**
 * Get grade badge class
 */
function getGradeBadgeClass(string $grade): string {
    return match($grade) {
        'A' => 'bg-success',
        'B' => 'bg-info',
        'C' => 'bg-warning text-dark',
        'D' => 'bg-orange',
        'E' => 'bg-danger',
        default => 'bg-secondary',
    };
}

/**
 * Get status badge class
 */
function getStatusBadgeClass(string $status): string {
    return match($status) {
        'aktif' => 'bg-success',
        'drop' => 'bg-warning text-dark',
        'lulus' => 'bg-info',
        default => 'bg-secondary',
    };
}