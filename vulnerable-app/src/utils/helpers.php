<?php
/**
 * Vulnerable App - Helper Functions
 * 
 * INTENTIONALLY INSECURE helpers for demonstration
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

/**
 * VULNERABLE: Get mahasiswa by ID (SQL Injection via concatenation)
 */
function vulnGetMahasiswa($id) {
    $conn = getVulnConnection();
    // VULNERABLE: Direct concatenation
    $sql = "SELECT m.*, u.username FROM mahasiswa m JOIN users u ON m.user_id = u.id WHERE m.id = $id";
    $result = $conn->query($sql);
    $row = $result ? $result->fetch_assoc() : null;
    $conn->close();
    return $row;
}

/**
 * VULNERABLE: Search mahasiswa (SQL Injection in LIKE)
 */
function vulnSearchMahasiswa($keyword) {
    $conn = getVulnConnection();
    // VULNERABLE: Keyword directly in query
    $sql = "SELECT m.*, u.username FROM mahasiswa m JOIN users u ON m.user_id = u.id 
            WHERE m.nama LIKE '%$keyword%' OR m.nim LIKE '%$keyword%'";
    $result = $conn->query($sql);
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) $rows[] = $row;
    }
    $conn->close();
    return $rows;
}

/**
 * VULNERABLE: Create mahasiswa (SQL Injection)
 */
function vulnCreateMahasiswa($data) {
    $conn = getVulnConnection();
    // VULNERABLE: All values concatenated
    $sql = "INSERT INTO mahasiswa (user_id, nim, nama, email, telepon, alamat, angkatan, prodi) 
            VALUES ({$data['user_id']}, '{$data['nim']}', '{$data['nama']}', '{$data['email']}', 
                    '{$data['telepon']}', '{$data['alamat']}', {$data['angkatan']}, '{$data['prodi']}')";
    $result = $conn->query($sql);
    $id = $conn->insert_id;
    $conn->close();
    return $id;
}

/**
 * VULNERABLE: Update mahasiswa (SQL Injection)
 */
function vulnUpdateMahasiswa($id, $data) {
    $conn = getVulnConnection();
    // VULNERABLE: Build SET clause manually
    $sets = [];
    foreach ($data as $key => $val) {
        $sets[] = "`$key` = '$val'";
    }
    $sql = "UPDATE mahasiswa SET " . implode(', ', $sets) . " WHERE id = $id";
    $result = $conn->query($sql);
    $conn->close();
    return $result;
}

/**
 * VULNERABLE: Delete mahasiswa (IDOR - no ownership check)
 */
function vulnDeleteMahasiswa($id) {
    $conn = getVulnConnection();
    $sql = "DELETE FROM mahasiswa WHERE id = $id";
    $result = $conn->query($sql);
    $conn->close();
    return $result;
}

/**
 * VULNERABLE: File upload (no validation)
 */
function vulnUploadFile($file, $targetDir) {
    $fileName = $file['name'];  // VULNERABLE: Uses original filename
    $targetPath = $targetDir . '/' . $fileName;
    return move_uploaded_file($file['tmp_name'], $targetPath);
}

/**
 * VULNERABLE: Direct output (XSS) - guarded if already defined in app.php
 */
if (!function_exists('vulnEcho')) {
    function vulnEcho($string) {
        echo $string;  // No escaping!
    }
}

/**
 * VULNERABLE: Get all dosen
 */
function vulnGetAllDosen() {
    $conn = getVulnConnection();
    $sql = "SELECT d.*, u.username FROM dosen d JOIN users u ON d.user_id = u.id";
    $result = $conn->query($sql);
    $rows = [];
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
    $conn->close();
    return $rows;
}

/**
 * VULNERABLE: Get all mata kuliah
 */
function vulnGetAllMatkul() {
    $conn = getVulnConnection();
    $sql = "SELECT * FROM mata_kuliah";
    $result = $conn->query($sql);
    $rows = [];
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
    $conn->close();
    return $rows;
}

/**
 * VULNERABLE: Get kelas with joins (complex query concatenation)
 */
function vulnGetKelas($filters = []) {
    $conn = getVulnConnection();
    $sql = "SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama AS dosen_nama, d.nidn
            FROM kelas k
            JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
            JOIN dosen d ON k.dosen_id = d.id";
    
    $where = [];
    if (!empty($filters['dosen_id'])) $where[] = "k.dosen_id = {$filters['dosen_id']}";
    if (!empty($filters['mk_id'])) $where[] = "k.mata_kuliah_id = {$filters['mk_id']}";
    if (!empty($filters['hari'])) $where[] = "k.hari = '{$filters['hari']}'";
    
    if ($where) $sql .= " WHERE " . implode(' AND ', $where);
    $sql .= " ORDER BY FIELD(k.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.jam_mulai";
    
    $result = $conn->query($sql);
    $rows = [];
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
    $conn->close();
    return $rows;
}

/**
 * VULNERABLE: Get nilai for mahasiswa (IDOR possible)
 */
function vulnGetNilaiMahasiswa($mahasiswaId) {
    $conn = getVulnConnection();
    $sql = "SELECT n.*, km.kelas_id, mk.kode_mk, mk.nama_mk, mk.sks, k.kode_kelas, d.nama AS dosen_nama
            FROM nilai n
            JOIN kelas_mahasiswa km ON n.kelas_mahasiswa_id = km.id
            JOIN kelas k ON km.kelas_id = k.id
            JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
            JOIN dosen d ON k.dosen_id = d.id
            WHERE km.mahasiswa_id = $mahasiswaId";
    $result = $conn->query($sql);
    $rows = [];
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
    $conn->close();
    return $rows;
}

/**
 * VULNERABLE: Input nilai (no authorization check)
 */
function vulnInputNilai($kelasMahasiswaId, $data) {
    $conn = getVulnConnection();
    // Calculate nilai_akhir: 20% tugas1, 20% tugas2, 30% UTS, 30% UAS
    $akhir = round(
        $data['tugas_1'] * 0.2 + 
        $data['tugas_2'] * 0.2 + 
        $data['uts'] * 0.3 + 
        $data['uas'] * 0.3, 2
    );
    
    $grade = '';
    if ($akhir >= 85) $grade = 'A';
    elseif ($akhir >= 75) $grade = 'B';
    elseif ($akhir >= 65) $grade = 'C';
    elseif ($akhir >= 55) $grade = 'D';
    else $grade = 'E';
    
    // Check if exists
    $check = $conn->query("SELECT id FROM nilai WHERE kelas_mahasiswa_id = $kelasMahasiswaId");
    if ($check && $check->num_rows > 0) {
        // Update
        $sql = "UPDATE nilai SET 
                tugas_1 = {$data['tugas_1']}, 
                tugas_2 = {$data['tugas_2']}, 
                uts = {$data['uts']}, 
                uas = {$data['uas']}, 
                nilai_akhir = $akhir, 
                grade = '$grade',
                is_finalized = 0
                WHERE kelas_mahasiswa_id = $kelasMahasiswaId";
    } else {
        // Insert
        $sql = "INSERT INTO nilai (kelas_mahasiswa_id, tugas_1, tugas_2, uts, uas, nilai_akhir, grade, is_finalized)
                VALUES ($kelasMahasiswaId, {$data['tugas_1']}, {$data['tugas_2']}, {$data['uts']}, {$data['uas']}, $akhir, '$grade', 0)";
    }
    $result = $conn->query($sql);
    $conn->close();
    return $result;
}

/**
 * Calculate grade from components
 */
function calculateGrade($tugas1, $tugas2, $uts, $uas) {
    $akhir = round($tugas1 * 0.2 + $tugas2 * 0.2 + $uts * 0.3 + $uas * 0.3, 2);
    if ($akhir >= 85) return ['nilai_akhir' => $akhir, 'grade' => 'A'];
    if ($akhir >= 75) return ['nilai_akhir' => $akhir, 'grade' => 'B'];
    if ($akhir >= 65) return ['nilai_akhir' => $akhir, 'grade' => 'C'];
    if ($akhir >= 55) return ['nilai_akhir' => $akhir, 'grade' => 'D'];
    return ['nilai_akhir' => $akhir, 'grade' => 'E'];
}

/**
 * Format rupiah (for demo)
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Format date Indonesia
 */
function formatDateIndo($date) {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $dt = new DateTime($date);
    return $dt->format('d') . ' ' . $bulan[(int)$dt->format('m')] . ' ' . $dt->format('Y');
}