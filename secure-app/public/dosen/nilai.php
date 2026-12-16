<?php
/**
 * Secure App - Input Nilai (Dosen)
 *
 * SECURE: CSRF protection, ownership check, lock check (is_locked), range validation (0-100), audit log
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/csrf.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_DOSEN);
$pageTitle = 'Input Nilai - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$dosen = fetchOne("SELECT * FROM dosen WHERE user_id = ?", [$userId]);
$dosenId = (int)($dosen['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $kmId = (int)($_POST['kelas_mahasiswa_id'] ?? 0);
    $kelasId = (int)($_POST['kelas_id'] ?? 0);

    // Verify ownership & lock status
    $km = fetchOne("
        SELECT km.id, k.dosen_id, k.is_locked, k.id AS kelas_id
        FROM kelas_mahasiswa km
        JOIN kelas k ON km.kelas_id = k.id
        WHERE km.id = ?
    ", [$kmId]);

    if (!$km || (int)$km['dosen_id'] !== $dosenId) {
        (new AuditLogService())->logAccessDenied('nilai', "Dosen ID $dosenId attempted to modify km_id $kmId");
        setFlash('danger', 'Anda tidak berhak mengubah nilai mahasiswa ini.');
        redirect('/dosen/nilai.php');
    }

    if ((int)$km['is_locked'] === 1) {
        setFlash('warning', 'Nilai untuk kelas ini sudah dikunci oleh Admin.');
        redirect('/dosen/nilai.php?kelas_id=' . (int)$km['kelas_id']);
    }

    $res = inputNilai($kmId, [
        'tugas_1' => (float)$_POST['tugas_1'],
        'tugas_2' => (float)$_POST['tugas_2'],
        'uts' => (float)$_POST['uts'],
        'uas' => (float)$_POST['uas'],
    ]);

    if ($res['success']) {
        setFlash('success', 'Nilai berhasil disimpan');
    } else {
        setFlash('danger', implode(', ', $res['errors']));
    }
    redirect('/dosen/nilai.php?kelas_id=' . (int)$km['kelas_id']);
}

$kelasList = getKelas(['dosen_id' => $dosenId]);
$selectedKelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : (int)($kelasList[0]['id'] ?? 0);

$rows = [];
$isLocked = false;
if ($selectedKelas > 0) {
    $owned = fetchOne("SELECT id, is_locked FROM kelas WHERE id = ? AND dosen_id = ?", [$selectedKelas, $dosenId]);
    if (!$owned) {
        setFlash('danger', 'Anda tidak memiliki akses ke kelas tersebut.');
        redirect('/dosen/nilai.php');
    }
    $isLocked = (bool)$owned['is_locked'];

    $rows = fetchAll("
        SELECT km.id AS km_id, m.nim, m.nama, n.tugas_1, n.tugas_2, n.uts, n.uas, n.nilai_akhir, n.grade
        FROM kelas_mahasiswa km
        JOIN mahasiswa m ON km.mahasiswa_id = m.id
        LEFT JOIN nilai n ON n.kelas_mahasiswa_id = km.id
        WHERE km.kelas_id = ?
        ORDER BY m.nim
    ", [$selectedKelas]);
}

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-pencil-square me-2"></i>Input Nilai Mahasiswa</h2>
    <?php if ($isLocked): ?>
        <span class="badge bg-danger fs-6"><i class="bi bi-lock-fill me-1"></i>Nilai Terkunci</span>
    <?php endif; ?>
</div>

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
                    <tr><th>NIM</th><th>Nama</th><th>Tugas 1</th><th>Tugas 2</th><th>UTS</th><th>UAS</th><th>Akhir</th><th>Grade</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <form method="POST">
                                <?= csrfField() ?>
                                <input type="hidden" name="kelas_mahasiswa_id" value="<?= (int)$r['km_id'] ?>">
                                <input type="hidden" name="kelas_id" value="<?= (int)$selectedKelas ?>">
                                <td><?= e($r['nim']) ?></td>
                                <td class="fw-semibold"><?= e($r['nama']) ?></td>
                                <td style="width:95px"><input type="number" step="0.01" min="0" max="100" name="tugas_1" class="form-control form-control-sm" value="<?= eAttr($r['tugas_1'] ?? 0) ?>" <?= $isLocked ? 'disabled' : '' ?>></td>
                                <td style="width:95px"><input type="number" step="0.01" min="0" max="100" name="tugas_2" class="form-control form-control-sm" value="<?= eAttr($r['tugas_2'] ?? 0) ?>" <?= $isLocked ? 'disabled' : '' ?>></td>
                                <td style="width:95px"><input type="number" step="0.01" min="0" max="100" name="uts" class="form-control form-control-sm" value="<?= eAttr($r['uts'] ?? 0) ?>" <?= $isLocked ? 'disabled' : '' ?>></td>
                                <td style="width:95px"><input type="number" step="0.01" min="0" max="100" name="uas" class="form-control form-control-sm" value="<?= eAttr($r['uas'] ?? 0) ?>" <?= $isLocked ? 'disabled' : '' ?>></td>
                                <td class="fw-bold"><?= e($r['nilai_akhir'] ?? '-') ?></td>
                                <td><span class="badge <?= getGradeBadgeClass($r['grade'] ?? '') ?>"><?= e($r['grade'] ?? '-') ?></span></td>
                                <td>
                                    <button type="submit" class="btn btn-sm btn-primary" <?= $isLocked ? 'disabled' : '' ?>>
                                        <i class="bi bi-save"></i>
                                    </button>
                                </td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
