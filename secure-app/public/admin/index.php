<?php
/**
 * Secure App - Admin Dashboard
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_ADMIN);

$stats = getAdminDashboardStats();

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</h2>
    <span class="badge bg-success fs-6">SECURE VERSION</span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Total Mahasiswa</p>
                        <h3 class="mb-0 fw-bold"><?= $stats['total_mahasiswa'] ?></h3>
                    </div>
                    <div class="avatar-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-people-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Total Dosen</p>
                        <h3 class="mb-0 fw-bold"><?= $stats['total_dosen'] ?></h3>
                    </div>
                    <div class="avatar-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-person-badge-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Mata Kuliah</p>
                        <h3 class="mb-0 fw-bold"><?= $stats['total_matkul'] ?></h3>
                    </div>
                    <div class="avatar-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-book-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1 small">Kelas Aktif</p>
                        <h3 class="mb-0 fw-bold"><?= $stats['total_kelas'] ?></h3>
                    </div>
                    <div class="avatar-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                        <i class="bi bi-collection-fill fs-3"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-lightning-charge me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= e(BASE_URL) ?>/admin/mahasiswa.php" class="btn btn-outline-primary">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Mahasiswa
                    </a>
                    <a href="<?= e(BASE_URL) ?>/admin/dosen.php" class="btn btn-outline-success">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Dosen
                    </a>
                    <a href="<?= e(BASE_URL) ?>/admin/matakuliah.php" class="btn btn-outline-info">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Mata Kuliah
                    </a>
                    <a href="<?= e(BASE_URL) ?>/admin/kelas.php" class="btn btn-outline-warning">
                        <i class="bi bi-plus-circle me-2"></i>Buat Kelas Baru
                    </a>
                    <a href="<?= e(BASE_URL) ?>/admin/audit.php" class="btn btn-outline-secondary">
                        <i class="bi bi-shield-lock me-2"></i>Lihat Audit Log
                    </a>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-activity me-2"></i>Aktivitas Terbaru</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($stats['recent_logs'])): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach (array_slice($stats['recent_logs'], 0, 5) as $log): ?>
                            <div class="list-group-item px-0 border-0">
                                <div class="d-flex justify-content-between">
                                    <span class="text-truncate" style="max-width: 300px;">
                                        <strong><?= e($log['username']) ?></strong> - 
                                        <?= e($log['action']) ?>
                                        <?php if ($log['description']): ?>
                                            : <?= e(substr($log['description'], 0, 80)) ?>
                                        <?php endif; ?>
                                    </span>
                                    <small class="text-muted"><?= formatDateIndo($log['created_at']) ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-2">
                        <a href="<?= e(BASE_URL) ?>/admin/audit.php" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">Belum ada aktivitas</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>