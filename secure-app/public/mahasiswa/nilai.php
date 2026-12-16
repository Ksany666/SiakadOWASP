<?php
/**
 * Secure App - Nilai & KHS Mahasiswa
 *
 * SECURE: No IDOR! Always uses logged-in user's mahasiswa_id, ignores any ?mhs_id= parameter
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_MAHASISWA);
$pageTitle = 'Nilai & KHS - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$mhs = getMahasiswaByUserId($userId);
$mhsId = (int)($mhs['id'] ?? 0);

// Log if someone tries IDOR parameter tampering
if (isset($_GET['mhs_id']) && (int)$_GET['mhs_id'] !== $mhsId) {
    (new AuditLogService())->logAccessDenied('khs', "Mahasiswa ID $mhsId attempted IDOR to mhs_id=" . (int)$_GET['mhs_id']);
}

$nilaiList = getNilaiMahasiswa($mhsId);

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-graph-up me-2"></i>Kartu Hasil Studi (KHS)</h2>
    <?php if ($mhs): ?>
        <span class="text-muted">Mahasiswa: <strong><?= e($mhs['nama']) ?></strong> (<?= e($mhs['nim']) ?>)</span>
    <?php endif; ?>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Kode MK</th><th>Mata Kuliah</th><th>SKS</th><th>Tugas 1</th><th>Tugas 2</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th><th>Grade</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($nilaiList)): ?>
                        <tr><td colspan="9" class="text-center py-4 text-muted">Belum ada data nilai.</td></tr>
                    <?php else: ?>
                        <?php foreach ($nilaiList as $n): ?>
                            <tr>
                                <td><span class="badge bg-primary"><?= e($n['kode_mk']) ?></span></td>
                                <td class="fw-semibold"><?= e($n['nama_mk']) ?></td>
                                <td><?= (int)$n['sks'] ?></td>
                                <td><?= e($n['tugas_1']) ?></td>
                                <td><?= e($n['tugas_2']) ?></td>
                                <td><?= e($n['uts']) ?></td>
                                <td><?= e($n['uas']) ?></td>
                                <td class="fw-bold"><?= e($n['nilai_akhir']) ?></td>
                                <td><span class="badge <?= getGradeBadgeClass($n['grade'] ?? '') ?>"><?= e($n['grade'] ?? '-') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
