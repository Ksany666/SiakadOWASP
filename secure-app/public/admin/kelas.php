<?php
/**
 * Secure App - Manajemen Kelas (CRUD)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/csrf.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Manajemen Kelas - SIAKAD Lite (Secure)';

$hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $action = $_POST['action'] ?? '';
    $audit = new AuditLogService();

    if ($action === 'create') {
        $hari = in_array($_POST['hari'] ?? '', $hariList, true) ? $_POST['hari'] : 'Senin';
        $id = execute("INSERT INTO kelas (kode_kelas, mata_kuliah_id, dosen_id, hari, jam_mulai, jam_selesai, ruangan, kapasitas) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", [
            trim($_POST['kode_kelas']), (int)$_POST['mata_kuliah_id'], (int)$_POST['dosen_id'], $hari, $_POST['jam_mulai'], $_POST['jam_selesai'], trim($_POST['ruangan']), (int)$_POST['kapasitas']
        ]);
        $audit->logCrud('CREATE', 'kelas', $id);
        setFlash('success', 'Kelas berhasil ditambahkan');
        redirect('/admin/kelas.php');
    }

    if ($action === 'update') {
        $id = (int)$_POST['id'];
        $hari = in_array($_POST['hari'] ?? '', $hariList, true) ? $_POST['hari'] : 'Senin';
        $locked = isset($_POST['is_locked']) ? 1 : 0;
        execute("UPDATE kelas SET kode_kelas=?, mata_kuliah_id=?, dosen_id=?, hari=?, jam_mulai=?, jam_selesai=?, ruangan=?, kapasitas=?, is_locked=? WHERE id=?", [
            trim($_POST['kode_kelas']), (int)$_POST['mata_kuliah_id'], (int)$_POST['dosen_id'], $hari, $_POST['jam_mulai'], $_POST['jam_selesai'], trim($_POST['ruangan']), (int)$_POST['kapasitas'], $locked, $id
        ]);
        $audit->logCrud('UPDATE', 'kelas', $id);
        setFlash('success', 'Kelas berhasil diupdate');
        redirect('/admin/kelas.php');
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        execute("DELETE FROM kelas WHERE id = ?", [$id]);
        $audit->logCrud('DELETE', 'kelas', $id);
        setFlash('success', 'Kelas berhasil dihapus');
        redirect('/admin/kelas.php');
    }
}

$data = getKelas();
$matkuls = getAllMatkul();
$dosens = getAllDosen();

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
                    <tr><th>Kode Kelas</th><th>Mata Kuliah</th><th>Dosen</th><th>Jadwal</th><th>Ruangan</th><th>Kapasitas</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $row): ?>
                        <tr>
                            <td><span class="badge bg-primary"><?= e($row['kode_kelas']) ?></span></td>
                            <td>
                                <div class="fw-semibold"><?= e($row['nama_mk']) ?></div>
                                <small class="text-muted"><?= e($row['kode_mk']) ?> (<?= (int)$row['sks'] ?> SKS)</small>
                            </td>
                            <td><?= e($row['dosen_nama']) ?></td>
                            <td><?= e($row['hari']) ?>, <?= e(formatTime($row['jam_mulai'])) ?> - <?= e(formatTime($row['jam_selesai'])) ?></td>
                            <td><?= e($row['ruangan'] ?? '-') ?></td>
                            <td><?= (int)$row['kapasitas'] ?></td>
                            <td><?= $row['is_locked'] ? '<span class="badge bg-danger">Terkunci</span>' : '<span class="badge bg-success">Aktif</span>' ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= (int)$row['id'] ?>"><i class="bi bi-pencil"></i></button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus kelas ini?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="modalEdit<?= (int)$row['id'] ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <form method="POST" class="modal-content">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <div class="modal-header bg-primary text-white">
                                        <h5 class="modal-title">Edit Kelas</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3"><label class="form-label">Kode Kelas</label><input type="text" name="kode_kelas" class="form-control" value="<?= eAttr($row['kode_kelas']) ?>" required></div>
                                        <div class="mb-3">
                                            <label class="form-label">Mata Kuliah</label>
                                            <select name="mata_kuliah_id" class="form-select" required>
                                                <?php foreach ($matkuls as $mk): ?>
                                                    <option value="<?= (int)$mk['id'] ?>" <?= $mk['id'] == $row['mata_kuliah_id'] ? 'selected' : '' ?>><?= e($mk['kode_mk'] . ' - ' . $mk['nama_mk']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Dosen</label>
                                            <select name="dosen_id" class="form-select" required>
                                                <?php foreach ($dosens as $d): ?>
                                                    <option value="<?= (int)$d['id'] ?>" <?= $d['id'] == $row['dosen_id'] ? 'selected' : '' ?>><?= e($d['nama']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="row">
                                            <div class="col-4 mb-3">
                                                <label class="form-label">Hari</label>
                                                <select name="hari" class="form-select">
                                                    <?php foreach ($hariList as $h): ?><option value="<?= eAttr($h) ?>" <?= $h === $row['hari'] ? 'selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-4 mb-3"><label class="form-label">Mulai</label><input type="time" name="jam_mulai" class="form-control" value="<?= eAttr(substr($row['jam_mulai'], 0, 5)) ?>" required></div>
                                            <div class="col-4 mb-3"><label class="form-label">Selesai</label><input type="time" name="jam_selesai" class="form-control" value="<?= eAttr(substr($row['jam_selesai'], 0, 5)) ?>" required></div>
                                        </div>
                                        <div class="row">
                                            <div class="col-6 mb-3"><label class="form-label">Ruangan</label><input type="text" name="ruangan" class="form-control" value="<?= eAttr($row['ruangan'] ?? '') ?>"></div>
                                            <div class="col-6 mb-3"><label class="form-label">Kapasitas</label><input type="number" name="kapasitas" class="form-control" value="<?= (int)$row['kapasitas'] ?>" required></div>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_locked" id="lock<?= (int)$row['id'] ?>" <?= $row['is_locked'] ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="lock<?= (int)$row['id'] ?>">Kunci Input Nilai</label>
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
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Kelas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Kode Kelas</label><input type="text" name="kode_kelas" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label">Mata Kuliah</label>
                    <select name="mata_kuliah_id" class="form-select" required>
                        <?php foreach ($matkuls as $mk): ?><option value="<?= (int)$mk['id'] ?>"><?= e($mk['kode_mk'] . ' - ' . $mk['nama_mk']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Dosen</label>
                    <select name="dosen_id" class="form-select" required>
                        <?php foreach ($dosens as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['nama']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-4 mb-3">
                        <label class="form-label">Hari</label>
                        <select name="hari" class="form-select">
                            <?php foreach ($hariList as $h): ?><option value="<?= eAttr($h) ?>"><?= e($h) ?></option><?php endforeach; ?>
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
