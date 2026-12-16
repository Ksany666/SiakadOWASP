<?php
/**
 * Vulnerable App - Jadwal Kuliah Mahasiswa
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('mahasiswa');
$pageTitle = 'Jadwal Kuliah - SIAKAD Lite (Vulnerable)';

$userId = $_SESSION['user_id'];
$mhs = vulnFetchOne("SELECT * FROM mahasiswa WHERE user_id = $userId");
$mhsId = $mhs['id'] ?? 0;

$jadwal = vulnFetchAll("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, d.nama AS dosen_nama
    FROM kelas_mahasiswa km
    JOIN kelas k ON km.kelas_id = k.id
    JOIN mata_kuliah mk ON k.mata_kuliah_id = mk.id
    JOIN dosen d ON k.dosen_id = d.id
    WHERE km.mahasiswa_id = $mhsId
    ORDER BY FIELD(k.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), k.jam_mulai
");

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
                            <td><span class="badge bg-primary"><?= $j['hari'] ?></span></td>
                            <td><?= substr($j['jam_mulai'], 0, 5) ?> - <?= substr($j['jam_selesai'], 0, 5) ?></td>
                            <td><?= $j['kode_kelas'] ?></td>
                            <td class="fw-semibold"><?= $j['nama_mk'] ?> (<?= $j['sks'] ?> SKS)</td>
                            <td><?= $j['dosen_nama'] ?></td>
                            <td><?= $j['ruangan'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
