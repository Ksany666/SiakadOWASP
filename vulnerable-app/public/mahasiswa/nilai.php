<?php
/**
 * Vulnerable App - Nilai & KHS Mahasiswa
 *
 * INSECURE: IDOR via ?mhs_id= parameter! Any mahasiswa can view other mahasiswa's grades!
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('mahasiswa');
$pageTitle = 'Nilai & KHS - SIAKAD Lite (Vulnerable)';

$userId = $_SESSION['user_id'];
$mhs = vulnFetchOne("SELECT * FROM mahasiswa WHERE user_id = $userId");

// VULNERABLE: IDOR - accepts ?mhs_id= from GET without ownership check!
$targetMhsId = $_GET['mhs_id'] ?? ($mhs['id'] ?? 0);
$targetMhs = vulnGetMahasiswa($targetMhsId);
$nilaiList = vulnGetNilaiMahasiswa($targetMhsId);

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-graph-up me-2"></i>Kartu Hasil Studi (KHS)</h2>
    <?php if ($targetMhs): ?>
        <span class="text-muted">Mahasiswa: <strong><?= $targetMhs['nama'] ?></strong> (<?= $targetMhs['nim'] ?>)</span>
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
                                <td><span class="badge bg-primary"><?= $n['kode_mk'] ?></span></td>
                                <td class="fw-semibold"><?= $n['nama_mk'] ?></td>
                                <td><?= $n['sks'] ?></td>
                                <td><?= $n['tugas_1'] ?></td>
                                <td><?= $n['tugas_2'] ?></td>
                                <td><?= $n['uts'] ?></td>
                                <td><?= $n['uas'] ?></td>
                                <td class="fw-bold"><?= $n['nilai_akhir'] ?></td>
                                <td><span class="badge bg-success"><?= $n['grade'] ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
