<?php
/**
 * Vulnerable App - Manajemen Kelas (CRUD)
 *
 * INSECURE: SQL Injection, no CSRF, unescaped output
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('admin');
$pageTitle = 'Manajemen Kelas - SIAKAD Lite (Vulnerable)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = getVulnConnection();

    if ($action === 'create') {
        $sql = "INSERT INTO kelas (kode_kelas, mata_kuliah_id, dosen_id, hari, jam_mulai, jam_selesai, ruangan, kapasitas)
                VALUES ('{$_POST['kode_kelas']}', {$_POST['mata_kuliah_id']}, {$_POST['dosen_id']}, '{$_POST['hari']}', '{$_POST['jam_mulai']}', '{$_POST['jam_selesai']}', '{$_POST['ruangan']}', {$_POST['kapasitas']})";
        $conn->query($sql);
        setFlash('success', 'Kelas berhasil ditambahkan');
        $conn->close();
        redirect('/admin/kelas.php');
    }

    if ($action === 'update') {
        $id = $_POST['id'];
        $locked = isset($_POST['is_locked']) ? 1 : 0;
        $sql = "UPDATE kelas SET kode_kelas='{$_POST['kode_kelas']}', mata_kuliah_id={$_POST['mata_kuliah_id']}, dosen_id={$_POST['dosen_id']}, hari='{$_POST['hari']}', jam_mulai='{$_POST['jam_mulai']}', jam_selesai='{$_POST['jam_selesai']}', ruangan='{$_POST['ruangan']}', kapasitas={$_POST['kapasitas']}, is_locked=$locked WHERE id=$id";
        $conn->query($sql);
        setFlash('success', 'Kelas berhasil diupdate');
        $conn->close();
        redirect('/admin/kelas.php');
    }

    if ($action === 'delete') {
        $id = $_POST['id'];
        $conn->query("DELETE FROM kelas WHERE id = $id");
        setFlash('success', 'Kelas berhasil dihapus');
        $conn->close();
        redirect('/admin/kelas.php');
    }
    $conn->close();
}

$data = vulnGetKelas();
$matkuls = vulnGetAllMatkul();
$dosens = vulnGetAllDosen();
$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-collection-fill me-2"></i>Manajemen Kelas</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Kelas
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kode Kelas</th>
                        <th>Mata Kuliah</th>
                        <th>Dosen</th>
                        <th>Jadwal</th>
                        <th>Ruangan</th>
                        <th>Kapasitas</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">Belum ada data kelas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data as $row): ?>
                            <tr>
                                <td><span class="badge bg-primary"><?= $row['kode_kelas'] ?></span></td>
                                <td>
                                    <div class="fw-semibold"><?= $row['nama_mk'] ?></div>
                                    <small class="text-muted"><?= $row['kode_mk'] ?> (<?= $row['sks'] ?> SKS)</small>
                                </td>
                                <td><?= $row['dosen_nama'] ?></td>
                                <td><?= $row['hari'] ?>, <?= substr($row['jam_mulai'], 0, 5) ?> - <?= substr($row['jam_selesai'], 0, 5) ?></td>
                                <td><?= $row['ruangan'] ?></td>
                                <td><?= $row['kapasitas'] ?></td>
                                <td>
                                    <?= $row['is_locked'] ? '<span class="badge bg-danger">Terkunci</span>' : '<span class="badge bg-success">Aktif</span>' ?>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus kelas ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEdit<?= $row['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form method="POST" class="modal-content">
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <div class="modal-header bg-primary text-white">
                                            <h5 class="modal-title">Edit Kelas</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3"><label class="form-label">Kode Kelas</label><input type="text" name="kode_kelas" class="form-control" value="<?= $row['kode_kelas'] ?>" required></div>
                                            <div class="mb-3">
                                                <label class="form-label">Mata Kuliah</label>
                                                <select name="mata_kuliah_id" class="form-select" required>
                                                    <?php foreach ($matkuls as $mk): ?>
                                                        <option value="<?= $mk['id'] ?>" <?= $mk['id'] == $row['mata_kuliah_id'] ? 'selected' : '' ?>><?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Dosen</label>
                                                <select name="dosen_id" class="form-select" required>
                                                    <?php foreach ($dosens as $d): ?>
                                                        <option value="<?= $d['id'] ?>" <?= $d['id'] == $row['dosen_id'] ? 'selected' : '' ?>><?= $d['nama'] ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="row">
                                                <div class="col-4 mb-3">
                                                    <label class="form-label">Hari</label>
                                                    <select name="hari" class="form-select">
                                                        <?php foreach ($hariList as $h): ?>
                                                            <option value="<?= $h ?>" <?= $h === $row['hari'] ? 'selected' : '' ?>><?= $h ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-4 mb-3"><label class="form-label">Mulai</label><input type="time" name="jam_mulai" class="form-control" value="<?= substr($row['jam_mulai'], 0, 5) ?>" required></div>
                                                <div class="col-4 mb-3"><label class="form-label">Selesai</label><input type="time" name="jam_selesai" class="form-control" value="<?= substr($row['jam_selesai'], 0, 5) ?>" required></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-6 mb-3"><label class="form-label">Ruangan</label><input type="text" name="ruangan" class="form-control" value="<?= $row['ruangan'] ?>"></div>
                                                <div class="col-6 mb-3"><label class="form-label">Kapasitas</label><input type="number" name="kapasitas" class="form-control" value="<?= $row['kapasitas'] ?>" required></div>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_locked" id="lock<?= $row['id'] ?>" <?= $row['is_locked'] ? 'checked' : '' ?>>
                                                <label class="form-check-label" for="lock<?= $row['id'] ?>">Kunci Input Nilai</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="create">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Kelas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Kode Kelas</label><input type="text" name="kode_kelas" class="form-control" placeholder="mis: IF101-B" required></div>
                <div class="mb-3">
                    <label class="form-label">Mata Kuliah</label>
                    <select name="mata_kuliah_id" class="form-select" required>
                        <?php foreach ($matkuls as $mk): ?>
                            <option value="<?= $mk['id'] ?>"><?= $mk['kode_mk'] ?> - <?= $mk['nama_mk'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Dosen</label>
                    <select name="dosen_id" class="form-select" required>
                        <?php foreach ($dosens as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= $d['nama'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-4 mb-3">
                        <label class="form-label">Hari</label>
                        <select name="hari" class="form-select">
                            <?php foreach ($hariList as $h): ?><option value="<?= $h ?>"><?= $h ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4 mb-3"><label class="form-label">Mulai</label><input type="time" name="jam_mulai" class="form-control" value="08:00" required></div>
                    <div class="col-4 mb-3"><label class="form-label">Selesai</label><input type="time" name="jam_selesai" class="form-control" value="10:30" required></div>
                </div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Ruangan</label><input type="text" name="ruangan" class="form-control" value="Lab. Kom 1"></div>
                    <div class="col-6 mb-3"><label class="form-label">Kapasitas</label><input type="number" name="kapasitas" class="form-control" value="40" required></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
