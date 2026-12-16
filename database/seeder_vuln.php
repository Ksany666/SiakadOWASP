<?php
/**
 * SIAKAD Lite - Vulnerable App Database Seeder
 * 
 * INTENTIONALLY INSECURE:
 * - Passwords stored as PLAINTEXT or MD5 (no salt)
 * - No prepared statements (string concatenation)
 * - Root user with no password (default Laragon)
 * 
 * Run: php database/seeder_vuln.php
 */

require_once __DIR__ . '/../vulnerable-app/src/config/database.php';

echo "=== Seeding VULNERABLE Database (siakad_vuln) ===\n";

// Connect to vulnerable database
$conn = getVulnConnection();

if (!$conn) {
    die("Failed to connect to database. Check Laragon MySQL is running.\n");
}

echo "Connected to MySQL.\n";

// Disable foreign key checks for clean truncate
$conn->query("SET FOREIGN_KEY_CHECKS = 0");

// Truncate tables in correct order
$tables = ['nilai', 'kelas_mahasiswa', 'kelas', 'mata_kuliah', 'dosen', 'mahasiswa', 'users', 'audit_log'];
foreach ($tables as $table) {
    $conn->query("TRUNCATE TABLE `$table`");
    echo "Truncated: $table\n";
}

$conn->query("SET FOREIGN_KEY_CHECKS = 1");

// ============================================================
// USERS - Passwords stored as PLAINTEXT or MD5 (VULNERABLE)
// ============================================================
$users = [
    ['admin', 'admin123', 'admin', 1],           // plaintext
    ['dosen01', 'dosen123', 'dosen', 1],         // plaintext
    ['dosen02', 'dosen456', 'dosen', 1],         // plaintext
    ['mhs001', 'mhs123', 'mahasiswa', 1],        // plaintext
    ['mhs002', 'mhs456', 'mahasiswa', 1],        // plaintext
    ['mhs003', 'mhs789', 'mahasiswa', 1],        // plaintext
    // Extra: one with MD5 to show both patterns
    ['admin2', md5('admin123'), 'admin', 1],     // MD5 (also vulnerable)
];

echo "\nInserting users (PLAINTEXT/MD5 passwords)...\n";
foreach ($users as $u) {
    // VULNERABLE: Direct string concatenation (SQL Injection possible in real app)
    $sql = "INSERT INTO `users` (`username`, `password_hash`, `role`, `is_active`) 
            VALUES ('{$u[0]}', '{$u[1]}', '{$u[2]}', {$u[3]})";
    $conn->query($sql);
    echo "  + {$u[0]} / {$u[1]} ({$u[2]})\n";
}

// ============================================================
// MAHASISWA
// ============================================================
$mahasiswa = [
    [4, '2023001', 'Ahmad Fauzi', 'ahmad@student.test', '081234567001', 'Jl. Merdeka No. 1, Jakarta', 2023, 'Informatika'],
    [5, '2023002', 'Siti Rahayu', 'siti@student.test', '081234567002', 'Jl. Sudirman No. 2, Bandung', 2023, 'Informatika'],
    [6, '2023003', 'Budi Santoso', 'budi@student.test', '081234567003', 'Jl. Gatot Subroto No. 3, Surabaya', 2023, 'Sistem Informasi'],
];

echo "\nInserting mahasiswa...\n";
foreach ($mahasiswa as $mhs) {
    $sql = "INSERT INTO `mahasiswa` (`user_id`, `nim`, `nama`, `email`, `telepon`, `alamat`, `angkatan`, `prodi`) 
            VALUES ({$mhs[0]}, '{$mhs[1]}', '{$mhs[2]}', '{$mhs[3]}', '{$mhs[4]}', '{$mhs[5]}', {$mhs[6]}, '{$mhs[7]}')";
    $conn->query($sql);
    echo "  + {$mhs[1]} - {$mhs[2]}\n";
}

// ============================================================
// DOSEN
// ============================================================
$dosen = [
    [2, '1234567890', 'Dr. Andi Wijaya, M.Kom', 'andi@lecturer.test', '08111111111', 'Jl. Dosen No. 1, Jakarta'],
    [3, '0987654321', 'Prof. Siti Aminah, Ph.D', 'siti@lecturer.test', '08122222222', 'Jl. Akademik No. 2, Bandung'],
];

echo "\nInserting dosen...\n";
foreach ($dosen as $dsn) {
    $sql = "INSERT INTO `dosen` (`user_id`, `nidn`, `nama`, `email`, `telepon`, `alamat`) 
            VALUES ({$dsn[0]}, '{$dsn[1]}', '{$dsn[2]}', '{$dsn[3]}', '{$dsn[4]}', '{$dsn[5]}')";
    $conn->query($sql);
    echo "  + {$dsn[1]} - {$dsn[2]}\n";
}

// ============================================================
// MATA KULIAH
// ============================================================
$matkul = [
    ['IF101', 'Pemrograman Web', 3, 3, 'Informatika', 'Dasar-dasar HTML, CSS, JavaScript, PHP, dan MySQL'],
    ['IF102', 'Basis Data', 3, 3, 'Informatika', 'Relational database, SQL, Normalisasi, Transaksi'],
    ['SI201', 'Analisis Sistem', 3, 3, 'Sistem Informasi', 'SDLC, UML, Requirement Engineering'],
    ['UM001', 'Pendidikan Kewarganegaraan', 2, 1, 'Umum', 'Wawasan Kebangsaan, Pancasila, UUD 1945'],
];

echo "\nInserting mata kuliah...\n";
foreach ($matkul as $mk) {
    $sql = "INSERT INTO `mata_kuliah` (`kode_mk`, `nama_mk`, `sks`, `semester`, `prodi`, `deskripsi`) 
            VALUES ('{$mk[0]}', '{$mk[1]}', {$mk[2]}, {$mk[3]}, '{$mk[4]}', '{$mk[5]}')";
    $conn->query($sql);
    echo "  + {$mk[0]} - {$mk[1]}\n";
}

// ============================================================
// KELAS
// ============================================================
$kelas = [
    ['IF101-A', 1, 1, 'Senin', '08:00:00', '10:30:00', 'Lab. Kom 1', 30, 0],
    ['IF102-A', 2, 1, 'Rabu', '10:00:00', '12:30:00', 'Lab. Kom 2', 30, 0],
    ['SI201-A', 3, 2, 'Selasa', '08:00:00', '10:30:00', 'Ruang 301', 35, 0],
    ['UM001-A', 4, 2, 'Kamis', '13:00:00', '14:30:00', 'Aula', 100, 0],
];

echo "\nInserting kelas...\n";
foreach ($kelas as $kls) {
    $sql = "INSERT INTO `kelas` (`kode_kelas`, `mata_kuliah_id`, `dosen_id`, `hari`, `jam_mulai`, `jam_selesai`, `ruangan`, `kapasitas`, `is_locked`) 
            VALUES ('{$kls[0]}', {$kls[1]}, {$kls[2]}, '{$kls[3]}', '{$kls[4]}', '{$kls[5]}', '{$kls[6]}', {$kls[7]}, {$kls[8]})";
    $conn->query($sql);
    echo "  + {$kls[0]}\n";
}

// ============================================================
// KELAS_MAHASISWA (Enrollment)
// ============================================================
$enrollments = [
    [1, 1], [1, 2], [1, 3],  // IF101-A: all 3 students
    [2, 1], [2, 2],          // IF102-A: student 1,2
    [3, 3],                  // SI201-A: student 3
    [4, 1], [4, 2], [4, 3],  // UM001-A: all 3 students
];

echo "\nInserting enrollments...\n";
foreach ($enrollments as $enr) {
    $sql = "INSERT INTO `kelas_mahasiswa` (`kelas_id`, `mahasiswa_id`) VALUES ({$enr[0]}, {$enr[1]})";
    $conn->query($sql);
    echo "  + Kelas {$enr[0]} <- Mahasiswa {$enr[1]}\n";
}

// ============================================================
// NILAI (Grades)
// ============================================================
$nilai = [
    [1, 85, 90, 80, 88, 86.00, 'A', 1],   // km_id=1 (Ahmad, IF101-A)
    [2, 70, 75, 65, 72, 70.50, 'B', 1],   // km_id=2 (Siti, IF101-A)
    [3, 55, 60, 50, 58, 55.75, 'C', 1],   // km_id=3 (Budi, IF101-A)
];

echo "\nInserting nilai...\n";
foreach ($nilai as $nil) {
    $sql = "INSERT INTO `nilai` (`kelas_mahasiswa_id`, `tugas_1`, `tugas_2`, `uts`, `uas`, `nilai_akhir`, `grade`, `is_finalized`) 
            VALUES ({$nil[0]}, {$nil[1]}, {$nil[2]}, {$nil[3]}, {$nil[4]}, {$nil[5]}, '{$nil[6]}', {$nil[7]})";
    $conn->query($sql);
    echo "  + KM {$nil[0]}: {$nil[5]} ({$nil[6]})\n";
}

echo "\n=== VULNERABLE Database Seeding Complete ===\n";
echo "Database: siakad_vuln\n";
echo "Test Accounts:\n";
echo "  Admin    : admin / admin123\n";
echo "  Admin2   : admin2 / admin123 (MD5)\n";
echo "  Dosen    : dosen01 / dosen123\n";
echo "  Mahasiswa: mhs001 / mhs123\n";
echo "\n⚠️  WARNING: Passwords stored in PLAINTEXT or MD5 - INTENTIONALLY VULNERABLE\n";

$conn->close();