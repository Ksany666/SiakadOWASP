<?php
/**
 * Vulnerable App - Input Nilai (Dosen)
 *
 * INSECURE: IDOR (can edit any kelas_mahasiswa_id), Insecure Design (ignores kelas.is_locked), no CSRF
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('dosen');
$pageTitle = 'Input Nilai - SIAKAD Lite (Vulnerable)';

$userId = $_SESSION['user_id'];
$dosen = vulnFetchOne("SELECT * FROM dosen WHERE user_id = $userId");
$dosenId = $dosen['id'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // VULNERABLE: No check if kelas belongs to dosen or if kelas is locked!
    vulnInputNilai($_POST['kelas_mahasiswa_id'], [
        'tugas_1' => $_POST['tugas_1'],
        'tugas_2' => $_POST['tugas_2'],
        'uts' => $_POST['uts'],
        'uas' => $_POST['uas'],
    ]);
    setFlash('success', 'Nilai berhasil disimpan');
    redirect('/dosen/nilai.php?kelas_id=' . ($_POST['kelas_id'] ?? ''));
}

$kelasList = vulnGetKelas(['dosen_id' => $dosenId]);
$selectedKelas = $_GET['kelas_id'] ?? ($kelasList[0]['id'] ?? 0);

$rows = [];
if ($selectedKelas) {
    $rows = vulnFetchAll("
        SELECT km.id AS km_id, m.nim, m.nama, n.tugas_1, n.tugas_2, n.uts, n.uas, n.nilai_akhir, n.grade
        FROM kelas_mahasiswa km
        JOIN mahasiswa m ON km.mahasiswa_id = m.id
        LEFT JOIN nilai n ON n.kelas_mahasiswa_id = km.id
        WHERE km.kelas_id = $selectedKelas
        ORDER BY m.nim
    ");
}

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<h2 class="mb-4"><i class="bi bi-pencil-square me-2"></i>Input Nilai Mahasiswa</h2>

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
                    <tr><th>NIM</th><th>Nama</th><th>Tugas 1</th><th>Tugas 2</th><th>UTS</th><th>UAS</th><th>Akhir</th><th>Grade</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <form method="POST">
                                <input type="hidden" name="kelas_mahasiswa_id" value="<?= $r['km_id'] ?>">
                                <input type="hidden" name="kelas_id" value="<?= $selectedKelas ?>">
                                <td><?= $r['nim'] ?></td>
                                <td class="fw-semibold"><?= $r['nama'] ?></td>
                                <td style="width:95px"><input type="number" step="0.01" name="tugas_1" class="form-control form-control-sm" value="<?= $r['tugas_1'] ?? 0 ?>"></td>
                                <td style="width:95px"><input type="number" step="0.01" name="tugas_2" class="form-control form-control-sm" value="<?= $r['tugas_2'] ?? 0 ?>"></td>
                                <td style="width:95px"><input type="number" step="0.01" name="uts" class="form-control form-control-sm" value="<?= $r['uts'] ?? 0 ?>"></td>
                                <td style="width:95px"><input type="number" step="0.01" name="uas" class="form-control form-control-sm" value="<?= $r['uas'] ?? 0 ?>"></td>
                                <td class="fw-bold"><?= $r['nilai_akhir'] ?? '-' ?></td>
                                <td><span class="badge bg-primary"><?= $r['grade'] ?? '-' ?></span></td>
                                <td><button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-save"></i></button></td>
                            </form>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
