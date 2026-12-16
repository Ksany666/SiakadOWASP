<?php
/**
 * Vulnerable App - Manajemen Nilai (Admin)
 *
 * INSECURE: SQL Injection in filter, no CSRF
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('admin');
$pageTitle = 'Manajemen Nilai - SIAKAD Lite (Vulnerable)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kmId = $_POST['kelas_mahasiswa_id'];
    vulnInputNilai($kmId, [
        'tugas_1' => $_POST['tugas_1'],
        'tugas_2' => $_POST['tugas_2'],
        'uts' => $_POST['uts'],
        'uas' => $_POST['uas'],
    ]);
    setFlash('success', 'Nilai berhasil disimpan');
    redirect('/admin/nilai.php');
}

$kelasFilter = $_GET['kelas_id'] ?? '';
$sql = "SELECT km.id AS km_id, m.nim, m.nama AS nama_mahasiswa, mk.kode_mk, mk.nama_mk, k.kode_kelas,
               n.tugas_1, n.tugas_2, n.uts, n.uas, n.nilai_akhir, n.grade
        FROM kelas_mahasiswa km
        JOIN mahasiswa m ON km.mahasiswa_id = m.id
        JOIN kelas k ON km.kelas_id = k.id
        JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
        LEFT JOIN nilai n ON n.kelas_mahasiswa_id = km.id";
if ($kelasFilter !== '') {
    $sql .= " WHERE k.id = $kelasFilter";
}
$sql .= " ORDER BY k.kode_kelas, m.nim";

$rows = vulnFetchAll($sql);
$kelasList = vulnGetKelas();

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-graph-up me-2"></i>Manajemen Nilai Akademik</h2>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Filter Kelas</label>
                <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                    <option value="">-- Semua Kelas --</option>
                    <?php foreach ($kelasList as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $kelasFilter == $k['id'] ? 'selected' : '' ?>>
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
                    <tr>
                        <th>Kelas</th>
                        <th>NIM</th>
                        <th>Mahasiswa</th>
                        <th>Tugas 1</th>
                        <th>Tugas 2</th>
                        <th>UTS</th>
                        <th>UAS</th>
                        <th>Akhir</th>
                        <th>Grade</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= $r['kode_kelas'] ?></span></td>
                            <td><?= $r['nim'] ?></td>
                            <td class="fw-semibold"><?= $r['nama_mahasiswa'] ?></td>
                            <td><?= $r['tugas_1'] ?? '-' ?></td>
                            <td><?= $r['tugas_2'] ?? '-' ?></td>
                            <td><?= $r['uts'] ?? '-' ?></td>
                            <td><?= $r['uas'] ?? '-' ?></td>
                            <td class="fw-bold"><?= $r['nilai_akhir'] ?? '-' ?></td>
                            <td><span class="badge bg-secondary"><?= $r['grade'] ?? '-' ?></span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalNilai<?= $r['km_id'] ?>">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </button>
                            </td>
                        </tr>

                        <div class="modal fade" id="modalNilai<?= $r['km_id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-sm">
                                <form method="POST" class="modal-content">
                                    <input type="hidden" name="kelas_mahasiswa_id" value="<?= $r['km_id'] ?>">
                                    <div class="modal-header bg-primary text-white">
                                        <h6 class="modal-title">Edit Nilai: <?= $r['nama_mahasiswa'] ?></h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-2"><label class="form-label">Tugas 1</label><input type="number" step="0.01" name="tugas_1" class="form-control" value="<?= $r['tugas_1'] ?? 0 ?>" required></div>
                                        <div class="mb-2"><label class="form-label">Tugas 2</label><input type="number" step="0.01" name="tugas_2" class="form-control" value="<?= $r['tugas_2'] ?? 0 ?>" required></div>
                                        <div class="mb-2"><label class="form-label">UTS</label><input type="number" step="0.01" name="uts" class="form-control" value="<?= $r['uts'] ?? 0 ?>" required></div>
                                        <div class="mb-2"><label class="form-label">UAS</label><input type="number" step="0.01" name="uas" class="form-control" value="<?= $r['uas'] ?? 0 ?>" required></div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
