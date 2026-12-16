<?php
/**
 * Secure App - Dashboard Dosen
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_DOSEN);
$pageTitle = 'Dashboard Dosen - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$dosen = fetchOne("SELECT * FROM dosen WHERE user_id = ?", [$userId]);
$dosenId = (int)($dosen['id'] ?? 0);

$stats = getDosenDashboardStats($dosenId);
$kelasList = getKelas(['dosen_id' => $dosenId]);

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard Dosen</h2>
    <span class="badge bg-success fs-6">SECURE VERSION</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">NIDN</p>
                <h4 class="mb-0 fw-bold"><?= e($dosen['nidn'] ?? '-') ?></h4>
                <small class="text-muted"><?= e($dosen['nama'] ?? currentUser()['username']) ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">Kelas Diampu</p>
                <h3 class="mb-0 fw-bold text-primary"><?= (int)($stats['total_kelas'] ?? count($kelasList)) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">Total Mahasiswa</p>
                <h3 class="mb-0 fw-bold text-success"><?= (int)($stats['total_mahasiswa'] ?? 0) ?></h3>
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
                            <td><span class="badge bg-primary"><?= e($k['kode_kelas']) ?></span></td>
                            <td><?= e($k['nama_mk']) ?> (<?= (int)$k['sks'] ?> SKS)</td>
                            <td><?= e($k['hari']) ?></td>
                            <td><?= e(formatTime($k['jam_mulai'])) ?> - <?= e(formatTime($k['jam_selesai'])) ?></td>
                            <td><?= e($k['ruangan'] ?? '-') ?></td>
                            <td><a href="nilai.php?kelas_id=<?= (int)$k['id'] ?>" class="btn btn-sm btn-outline-primary">Input Nilai</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
