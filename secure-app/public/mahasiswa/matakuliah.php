<?php
/**
 * Secure App - Mata Kuliah Mahasiswa
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_MAHASISWA);
$pageTitle = 'Mata Kuliah Saya - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$mhs = getMahasiswaByUserId($userId);
$mhsId = (int)($mhs['id'] ?? 0);

$rows = fetchAll("
    SELECT mk.*, k.kode_kelas, d.nama AS dosen_nama, km.status
    FROM kelas_mahasiswa km
    JOIN kelas k ON km.kelas_id = k.id
    JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
    JOIN dosen d ON k.dosen_id = d.id
    WHERE km.mahasiswa_id = ?
    ORDER BY mk.semester, mk.kode_mk
", [$mhsId]);

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<h2 class="mb-4"><i class="bi bi-book-fill me-2"></i>Mata Kuliah Saya</h2>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Kode MK</th><th>Nama Mata Kuliah</th><th>Kelas</th><th>SKS</th><th>Dosen Pengampu</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= e($r['kode_mk']) ?></span></td>
                            <td class="fw-semibold"><?= e($r['nama_mk']) ?></td>
                            <td><?= e($r['kode_kelas']) ?></td>
                            <td><?= (int)$r['sks'] ?></td>
                            <td><?= e($r['dosen_nama']) ?></td>
                            <td><span class="badge <?= getStatusBadgeClass($r['status']) ?>"><?= e(strtoupper($r['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
