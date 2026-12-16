<?php
/**
 * Vulnerable App - Kelas & Mahasiswa (Dosen)
 *
 * INSECURE: IDOR via ?kelas_id= (no ownership check whether kelas belongs to logged-in dosen)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('dosen');
$pageTitle = 'Kelas & Mahasiswa - SIAKAD Lite (Vulnerable)';

$userId = $_SESSION['user_id'];
$dosen = vulnFetchOne("SELECT * FROM dosen WHERE user_id = $userId");
$dosenId = $dosen['id'] ?? 0;

$kelasList = vulnGetKelas(['dosen_id' => $dosenId]);
$selectedKelas = $_GET['kelas_id'] ?? ($kelasList[0]['id'] ?? 0);

// VULNERABLE: IDOR + SQLi on $selectedKelas without checking k.dosen_id = $dosenId
$mahasiswaList = [];
if ($selectedKelas) {
    $mahasiswaList = vulnFetchAll("
        SELECT m.*, km.status, km.id AS km_id
        FROM kelas_mahasiswa km
        JOIN mahasiswa m ON km.mahasiswa_id = m.id
        WHERE km.kelas_id = $selectedKelas
        ORDER BY m.nim
    ");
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
                        <option value="<?= $k['id'] ?>" <?= $selectedKelas == $k['id'] ? 'selected' : '' ?>>
                            <?= $k['kode_kelas'] ?> - <?= $k['nama_mk'] ?>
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
                                <td><span class="badge bg-secondary"><?= $m['nim'] ?></span></td>
                                <td class="fw-semibold"><?= $m['nama'] ?></td>
                                <td><?= $m['email'] ?></td>
                                <td><?= $m['prodi'] ?></td>
                                <td><span class="badge bg-success"><?= strtoupper($m['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
