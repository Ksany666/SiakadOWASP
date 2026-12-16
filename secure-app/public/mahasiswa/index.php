<?php
/**
 * Secure App - Dashboard Mahasiswa
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_MAHASISWA);
$pageTitle = 'Dashboard Mahasiswa - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$mhs = getMahasiswaByUserId($userId);
$mhsId = (int)($mhs['id'] ?? 0);

$stats = getMahasiswaDashboardStats($mhsId);
$kelasDiambil = fetchAll("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama AS dosen_nama
    FROM kelas_mahasiswa km
    JOIN kelas k ON km.kelas_id = k.id
    JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
    JOIN dosen d ON k.dosen_id = d.id
    WHERE km.mahasiswa_id = ?
    ORDER BY FIELD(k.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.jam_mulai
", [$mhsId]);

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard Mahasiswa</h2>
    <span class="badge bg-success fs-6">SECURE VERSION</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">Mahasiswa</p>
                <h5 class="mb-0 fw-bold"><?= e($mhs['nama'] ?? currentUser()['username']) ?></h5>
                <small class="text-muted">NIM: <?= e($mhs['nim'] ?? '-') ?> | <?= e($mhs['prodi'] ?? '-') ?></small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <p class="text-muted mb-1 small">IPK Kumulatif</p>
                <h3 class="mb-0 fw-bold text-primary"><?= number_format((float)($stats['ipk'] ?? 0), 2) ?></h3>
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
                            <td><span class="badge bg-primary"><?= e($k['hari']) ?></span></td>
                            <td><?= e(formatTime($k['jam_mulai'])) ?> - <?= e(formatTime($k['jam_selesai'])) ?></td>
                            <td><?= e($k['kode_kelas']) ?></td>
                            <td class="fw-semibold"><?= e($k['nama_mk']) ?> (<?= (int)$k['sks'] ?> SKS)</td>
                            <td><?= e($k['dosen_nama']) ?></td>
                            <td><?= e($k['ruangan'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
