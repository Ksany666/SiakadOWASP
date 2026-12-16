<?php
/**
 * SIAKAD Lite - Secure App Database Seeder
 * 
 * SECURE PRACTICES:
 * - Passwords hashed with password_hash() (bcrypt, cost 12)
 * - Prepared statements (PDO)
 * - Proper error handling
 * 
 * Run: php database/seeder_secure.php
 */

require_once __DIR__ . '/../secure-app/src/config/database.php';

echo "=== Seeding SECURE Database (siakad_secure) ===\n";

$pdo = getSecurePDO();

if (!$pdo) {
    die("Failed to connect to database. Check Laragon MySQL is running.\n");
}

echo "Connected to MySQL via PDO.\n";

// Disable foreign key checks for clean truncate
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

// Truncate tables in correct order
$tables = ['nilai', 'kelas_mahasiswa', 'kelas', 'mata_kuliah', 'dosen', 'mahasiswa', 'users', 'audit_log'];
foreach ($tables as $table) {
    $pdo->exec("TRUNCATE TABLE `$table`");
    echo "Truncated: $table\n";
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

// ============================================================
// USERS - Passwords hashed with password_hash() (SECURE)
// ============================================================
$defaultPassword = 'password123'; // Default password for all test accounts
$hash = password_hash($defaultPassword, PASSWORD_BCRYPT, ['cost' => 12]);

$users = [
    ['admin', $hash, 'admin', 1],
    ['dosen01', $hash, 'dosen', 1],
    ['dosen02', $hash, 'dosen', 1],
    ['mhs001', $hash, 'mahasiswa', 1],
    ['mhs002', $hash, 'mahasiswa', 1],
    ['mhs003', $hash, 'mahasiswa', 1],
];

echo "\nInserting users (bcrypt hashed passwords)...\n";
$stmt = $pdo->prepare("INSERT INTO `users` (`username`, `password_hash`, `role`, `is_active`) VALUES (?, ?, ?, ?)");
foreach ($users as $u) {
    $stmt->execute([$u[0], $u[1], $u[2], $u[3]]);
    echo "  + {$u[0]} / $defaultPassword ({$u[2]}) -> hash: " . substr($u[1], 0, 30) . "...\n";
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
$stmt = $pdo->prepare("INSERT INTO `mahasiswa` (`user_id`, `nim`, `nama`, `email`, `telepon`, `alamat`, `angkatan`, `prodi`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($mahasiswa as $mhs) {
    $stmt->execute($mhs);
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
$stmt = $pdo->prepare("INSERT INTO `dosen` (`user_id`, `nidn`, `nama`, `email`, `telepon`, `alamat`) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($dosen as $dsn) {
    $stmt->execute($dsn);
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
$stmt = $pdo->prepare("INSERT INTO `mata_kuliah` (`kode_mk`, `nama_mk`, `sks`, `semester`, `prodi`, `deskripsi`) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($matkul as $mk) {
    $stmt->execute($mk);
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
$stmt = $pdo->prepare("INSERT INTO `kelas` (`kode_kelas`, `mata_kuliah_id`, `dosen_id`, `hari`, `jam_mulai`, `jam_selesai`, `ruangan`, `kapasitas`, `is_locked`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($kelas as $kls) {
    $stmt->execute($kls);
    echo "  + {$kls[0]}\n";
}

// ============================================================
// KELAS_MAHASISWA (Enrollment)
// ============================================================
$enrollments = [
    [1, 1], [1, 2], [1, 3],
    [2, 1], [2, 2],
    [3, 3],
    [4, 1], [4, 2], [4, 3],
];

echo "\nInserting enrollments...\n";
$stmt = $pdo->prepare("INSERT INTO `kelas_mahasiswa` (`kelas_id`, `mahasiswa_id`) VALUES (?, ?)");
foreach ($enrollments as $enr) {
    $stmt->execute($enr);
    echo "  + Kelas {$enr[0]} <- Mahasiswa {$enr[1]}\n";
}

// ============================================================
// NILAI (Grades)
// ============================================================
$nilai = [
    [1, 85, 90, 80, 88, 86.00, 'A', 1],
    [2, 70, 75, 65, 72, 70.50, 'B', 1],
    [3, 55, 60, 50, 58, 55.75, 'C', 1],
];

echo "\nInserting nilai...\n";
$stmt = $pdo->prepare("INSERT INTO `nilai` (`kelas_mahasiswa_id`, `tugas_1`, `tugas_2`, `uts`, `uas`, `nilai_akhir`, `grade`, `is_finalized`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($nilai as $nil) {
    $stmt->execute($nil);
    echo "  + KM {$nil[0]}: {$nil[5]} ({$nil[6]})\n";
}

echo "\n=== SECURE Database Seeding Complete ===\n";
echo "Database: siakad_secure\n";
echo "Test Accounts (all use password: $defaultPassword):\n";
echo "  Admin    : admin\n";
echo "  Dosen    : dosen01, dosen02\n";
echo "  Mahasiswa: mhs001, mhs002, mhs003\n";
echo "\n✅ Passwords hashed with bcrypt (cost 12)\n";
echo "✅ Prepared statements used throughout\n";

function getSecurePDO() {
    $host = 'localhost';
    $db = 'siakad_secure';
    $user = 'root';
    $pass = '';
    $charset = 'utf8mb4';
    
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES $charset",
    ];
    
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        return $pdo;
    } catch (PDOException $e) {
        echo "Connection failed: " . $e->getMessage() . "\n";
        return false;
    }
}