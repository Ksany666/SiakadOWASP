<?php
/**
 * Secure App - Kelas & Mahasiswa (Dosen)
 *
 * SECURE: Ownership verified (only classes owned by logged-in dosen)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_DOSEN);
$pageTitle = 'Kelas & Mahasiswa - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$dosen = fetchOne("SELECT * FROM dosen WHERE user_id = ?", [$userId]);
$dosenId = (int)($dosen['id'] ?? 0);

$kelasList = getKelas(['dosen_id' => $dosenId]);
$selectedKelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : (int)($kelasList[0]['id'] ?? 0);

$mahasiswaList = [];
if ($selectedKelas > 0) {
    // Verify ownership of selected kelas
    $owned = fetchOne("SELECT id FROM kelas WHERE id = ? AND dosen_id = ?", [$selectedKelas, $dosenId]);
    if (!$owned) {
        (new AuditLogService())->logAccessDenied('kelas', "Dosen ID $dosenId attempted to view kelas ID $selectedKelas");
        setFlash('danger', 'Anda tidak memiliki akses ke kelas tersebut.');
        redirect('/dosen/kelas.php');
    }

    $mahasiswaList = fetchAll("
        SELECT m.*, km.status, km.id AS km_id
        FROM kelas_mahasiswa km
        JOIN mahasiswa m ON km.mahasiswa_id = m.id
        WHERE km.kelas_id = ?
        ORDER BY m.nim
    ", [$selectedKelas]);
}

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<h2 class="mb-4"><i class="bi bi-collection-fill me-2"></i>Kelas & Daftar Mahasiswa</h2>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Pilih Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= (int)$k['id'] ?>" <?= $selectedKelas === (int)$k['id'] ? 'selected' : '' ?>>
                            <?= e($k['kode_kelas'] . ' - ' . $k['nama_mk']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>NIM</th><th>Nama Mahasiswa</th><th>Email</th><th>Prodi</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($mahasiswaList)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada mahasiswa di kelas ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($mahasiswaList as $i => $m): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><span class="badge bg-secondary"><?= e($m['nim']) ?></span></td>
                                <td class="fw-semibold"><?= e($m['nama']) ?></td>
                                <td><?= e($m['email'] ?? '-') ?></td>
                                <td><?= e($m['prodi'] ?? '-') ?></td>
                                <td><span class="badge <?= getStatusBadgeClass($m['status']) ?>"><?= e(strtoupper($m['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
