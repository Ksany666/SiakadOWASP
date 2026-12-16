<?php
/**
 * Vulnerable App - Dashboard Mahasiswa
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('mahasiswa');
$pageTitle = 'Dashboard Mahasiswa - SIAKAD Lite (Vulnerable)';

$userId = $_SESSION['user_id'];
$mhs = vulnFetchOne("SELECT * FROM mahasiswa WHERE user_id = $userId");
$mhsId = $mhs['id'] ?? 0;

$nilaiList = vulnGetNilaiMahasiswa($mhsId);
$totalSks = 0;
$totalBobot = 0;
$bobotMap = ['A' => 4.0, 'B' => 3.0, 'C' => 2.0, 'D' => 1.0, 'E' => 0.0];
foreach ($nilaiList as $n) {
    if (!empty($n['grade']) && isset($bobotMap[$n['grade']])) {
        $totalSks += (int)$n['sks'];
        $totalBobot += $bobotMap[$n['grade']] * (int)$n['sks'];
    }
}
$ipk = $totalSks > 0 ? round($totalBobot / $totalSks, 2) : 0.00;

$kelasDiambil = vulnFetchAll("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama AS dosen_nama
    FROM kelas_mahasiswa km
    JOIN kelas k ON km.kelas_id = k.id
    JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
    JOIN dosen d ON k.dosen_id = d.id
    WHERE km.mahasiswa_id = $mhsId
    ORDER BY FIELD(k.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.jam_mulai
");

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard Mahasiswa</h2>
    <span class="badge bg-danger fs-6">VULNERABLE VERSION</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">Mahasiswa</p>
                <h5 class="mb-0 fw-bold"><?= $mhs['nama'] ?? $_SESSION['username'] ?></h5>
                <small class="text-muted">NIM: <?= $mhs['nim'] ?? '-' ?> | <?= $mhs['prodi'] ?? '-' ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">IPK Kumulatif</p>
                <h3 class="mb-0 fw-bold text-primary"><?= number_format($ipk, 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">Mata Kuliah Diambil</p>
                <h3 class="mb-0 fw-bold text-success"><?= count($kelasDiambil) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-calendar-week me-2"></i>Jadwal Kuliah Saya</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Hari</th><th>Jam</th><th>Kode</th><th>Mata Kuliah</th><th>Dosen</th><th>Ruangan</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($kelasDiambil as $k): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $k['hari'] ?></span></td>
                            <td><?= substr($k['jam_mulai'], 0, 5) ?> - <?= substr($k['jam_selesai'], 0, 5) ?></td>
                            <td><?= $k['kode_kelas'] ?></td>
                            <td class="fw-semibold"><?= $k['nama_mk'] ?> (<?= $k['sks'] ?> SKS)</td>
                            <td><?= $k['dosen_nama'] ?></td>
                            <td><?= $k['ruangan'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
