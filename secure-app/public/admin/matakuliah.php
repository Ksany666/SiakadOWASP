<?php
/**
 * Secure App - Manajemen Mata Kuliah (CRUD)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/csrf.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Manajemen Mata Kuliah - SIAKAD Lite (Secure)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $action = $_POST['action'] ?? '';
    $audit = new AuditLogService();

    if ($action === 'create') {
        $id = execute("INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, semester, prodi, deskripsi) VALUES (?, ?, ?, ?, ?, ?)", [
            trim($_POST['kode_mk']), trim($_POST['nama_mk']), (int)$_POST['sks'], (int)$_POST['semester'], trim($_POST['prodi']), trim($_POST['deskripsi'] ?? '')
        ]);
        $audit->logCrud('CREATE', 'mata_kuliah', $id);
        setFlash('success', 'Mata kuliah berhasil ditambahkan');
        redirect('/admin/matakuliah.php');
    }

    if ($action === 'update') {
        $id = (int)$_POST['id'];
        execute("UPDATE mata_kuliah SET kode_mk=?, nama_mk=?, sks=?, semester=?, prodi=?, deskripsi=? WHERE id=?", [
            trim($_POST['kode_mk']), trim($_POST['nama_mk']), (int)$_POST['sks'], (int)$_POST['semester'], trim($_POST['prodi']), trim($_POST['deskripsi'] ?? ''), $id
        ]);
        $audit->logCrud('UPDATE', 'mata_kuliah', $id);
        setFlash('success', 'Mata kuliah berhasil diupdate');
        redirect('/admin/matakuliah.php');
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        execute("DELETE FROM mata_kuliah WHERE id = ?", [$id]);
        $audit->logCrud('DELETE', 'mata_kuliah', $id);
        setFlash('success', 'Mata kuliah berhasil dihapus');
        redirect('/admin/matakuliah.php');
    }
}

$keyword = trim($_GET['search'] ?? '');
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $data = fetchAll("SELECT * FROM mata_kuliah WHERE kode_mk LIKE ? OR nama_mk LIKE ? ORDER BY semester, kode_mk", [$like, $like]);
} else {
    $data = fetchAll("SELECT * FROM mata_kuliah ORDER BY semester, kode_mk");
}

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-book-fill me-2"></i>Manajemen Mata Kuliah</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Mata Kuliah
    </button>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-8">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Cari kode atau nama mata kuliah..." value="<?= eAttr($keyword) ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($keyword !== ''): ?><a href="matakuliah.php" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>Kode MK</th><th>Nama Mata Kuliah</th><th>SKS</th><th>Semester</th><th>Prodi</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $i => $row): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><span class="badge bg-primary"><?= e($row['kode_mk']) ?></span></td>
                            <td class="fw-semibold"><?= e($row['nama_mk']) ?></td>
                            <td><?= (int)$row['sks'] ?></td>
                            <td>Semester <?= (int)$row['semester'] ?></td>
                            <td><?= e($row['prodi'] ?? '-') ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= (int)$row['id'] ?>"><i class="bi bi-pencil"></i></button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus mata kuliah ini?')">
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
                                        <h5 class="modal-title">Edit Mata Kuliah</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3"><label class="form-label">Kode MK</label><input type="text" name="kode_mk" class="form-control" value="<?= eAttr($row['kode_mk']) ?>" required></div>
                                        <div class="mb-3"><label class="form-label">Nama MK</label><input type="text" name="nama_mk" class="form-control" value="<?= eAttr($row['nama_mk']) ?>" required></div>
                                        <div class="row">
                                            <div class="col-6 mb-3"><label class="form-label">SKS</label><input type="number" name="sks" class="form-control" value="<?= (int)$row['sks'] ?>" min="1" max="6" required></div>
                                            <div class="col-6 mb-3"><label class="form-label">Semester</label><input type="number" name="semester" class="form-control" value="<?= (int)$row['semester'] ?>" min="1" max="8" required></div>
                                        </div>
                                        <div class="mb-3"><label class="form-label">Prodi</label><input type="text" name="prodi" class="form-control" value="<?= eAttr($row['prodi'] ?? '') ?>"></div>
                                        <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="2"><?= e($row['deskripsi'] ?? '') ?></textarea></div>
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
                <h5 class="modal-title">Tambah Mata Kuliah</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Kode MK</label><input type="text" name="kode_mk" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Nama MK</label><input type="text" name="nama_mk" class="form-control" required></div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">SKS</label><input type="number" name="sks" class="form-control" value="3" min="1" max="6" required></div>
                    <div class="col-6 mb-3"><label class="form-label">Semester</label><input type="number" name="semester" class="form-control" value="1" min="1" max="8" required></div>
                </div>
                <div class="mb-3"><label class="form-label">Prodi</label><input type="text" name="prodi" class="form-control" value="Informatika"></div>
                <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
