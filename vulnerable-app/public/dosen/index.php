<?php
/**
 * Vulnerable App - Dashboard Dosen
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('dosen');
$pageTitle = 'Dashboard Dosen - SIAKAD Lite (Vulnerable)';

$userId = $_SESSION['user_id'];
$dosen = vulnFetchOne("SELECT * FROM dosen WHERE user_id = $userId");
$dosenId = $dosen['id'] ?? 0;

$kelasList = vulnGetKelas(['dosen_id' => $dosenId]);
$totalMhs = vulnFetchOne("SELECT COUNT(DISTINCT km.mahasiswa_id) AS cnt FROM kelas_mahasiswa km JOIN kelas k ON km.kelas_id = k.id WHERE k.dosen_id = $dosenId");

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard Dosen</h2>
    <span class="badge bg-danger fs-6">VULNERABLE VERSION</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">NIDN</p>
                <h4 class="mb-0 fw-bold"><?= $dosen['nidn'] ?? '-' ?></h4>
                <small class="text-muted"><?= $dosen['nama'] ?? $_SESSION['username'] ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">Kelas Diampu</p>
                <h3 class="mb-0 fw-bold text-primary"><?= count($kelasList) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">Total Mahasiswa</p>
                <h3 class="mb-0 fw-bold text-success"><?= $totalMhs['cnt'] ?? 0 ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold"><i class="bi bi-calendar-week me-2"></i>Jadwal Mengajar</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Kode Kelas</th><th>Mata Kuliah</th><th>Hari</th><th>Jam</th><th>Ruangan</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($kelasList as $k): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $k['kode_kelas'] ?></span></td>
                            <td><?= $k['nama_mk'] ?> (<?= $k['sks'] ?> SKS)</td>
                            <td><?= $k['hari'] ?></td>
                            <td><?= substr($k['jam_mulai'], 0, 5) ?> - <?= substr($k['jam_selesai'], 0, 5) ?></td>
                            <td><?= $k['ruangan'] ?></td>
                            <td><a href="nilai.php?kelas_id=<?= $k['id'] ?>" class="btn btn-sm btn-outline-primary">Input Nilai</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
