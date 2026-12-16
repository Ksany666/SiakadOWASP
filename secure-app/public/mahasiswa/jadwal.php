<?php
/**
 * Secure App - Jadwal Kuliah Mahasiswa
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_MAHASISWA);
$pageTitle = 'Jadwal Kuliah - SIAKAD Lite (Secure)';

$userId = (int)currentUser()['id'];
$mhs = getMahasiswaByUserId($userId);
$mhsId = (int)($mhs['id'] ?? 0);

$jadwal = fetchAll("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama AS dosen_nama
    FROM kelas_mahasiswa km
    JOIN kelas k ON km.kelas_id = k.id
    JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
    JOIN dosen d ON k.dosen_id = d.id
    WHERE km.mahasiswa_id = ?
    ORDER BY FIELD(k.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.jam_mulai
", [$mhsId]);

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<h2 class="mb-4"><i class="bi bi-calendar-week me-2"></i>Jadwal Kuliah Mingguan</h2>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Hari</th><th>Waktu</th><th>Kelas</th><th>Mata Kuliah</th><th>Dosen</th><th>Ruangan</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($jadwal as $j): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= e($j['hari']) ?></span></td>
                            <td><?= e(formatTime($j['jam_mulai'])) ?> - <?= e(formatTime($j['jam_selesai'])) ?></td>
                            <td><?= e($j['kode_kelas']) ?></td>
                            <td class="fw-semibold"><?= e($j['nama_mk']) ?> (<?= (int)$j['sks'] ?> SKS)</td>
                            <td><?= e($j['dosen_nama']) ?></td>
                            <td><?= e($j['ruangan'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
