<?php
/**
 * Secure App - Mata Kuliah Diampu (Dosen)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_DOSEN);
$pageTitle = 'Mata Kuliah Diampu - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$dosen = fetchOne("SELECT * FROM dosen WHERE user_id = ?", [$userId]);
$dosenId = (int)($dosen['id'] ?? 0);

$matkuls = fetchAll("
    SELECT DISTINCT mk.*, k.kode_kelas, k.id AS kelas_id
    FROM kelas k
    JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
    WHERE k.dosen_id = ?
    ORDER BY mk.semester, mk.kode_mk
", [$dosenId]);

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<h2 class="mb-4"><i class="bi bi-book-fill me-2"></i>Mata Kuliah Diampu</h2>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Kode MK</th><th>Nama Mata Kuliah</th><th>Kelas</th><th>SKS</th><th>Semester</th><th>Prodi</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($matkuls)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada mata kuliah diampu.</td></tr>
                    <?php else: ?>
                        <?php foreach ($matkuls as $mk): ?>
                            <tr>
                                <td><span class="badge bg-primary"><?= e($mk['kode_mk']) ?></span></td>
                                <td class="fw-semibold"><?= e($mk['nama_mk']) ?></td>
                                <td><?= e($mk['kode_kelas']) ?></td>
                                <td><?= (int)$mk['sks'] ?></td>
                                <td><?= (int)$mk['semester'] ?></td>
                                <td><?= e($mk['prodi'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
