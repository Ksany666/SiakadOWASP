<?php
/**
 * Vulnerable App - Manajemen Mata Kuliah (CRUD)
 *
 * INSECURE: SQL Injection, no CSRF, unescaped output (XSS)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('admin');
$pageTitle = 'Manajemen Mata Kuliah - SIAKAD Lite (Vulnerable)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = getVulnConnection();

    if ($action === 'create') {
        $sql = "INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, semester, prodi, deskripsi)
                VALUES ('{$_POST['kode_mk']}', '{$_POST['nama_mk']}', {$_POST['sks']}, {$_POST['semester']}, '{$_POST['prodi']}', '{$_POST['deskripsi']}')";
        $conn->query($sql);
        setFlash('success', 'Mata kuliah berhasil ditambahkan');
        $conn->close();
        redirect('/admin/matakuliah.php');
    }

    if ($action === 'update') {
        $id = $_POST['id'];
        $sql = "UPDATE mata_kuliah SET kode_mk='{$_POST['kode_mk']}', nama_mk='{$_POST['nama_mk']}', sks={$_POST['sks']}, semester={$_POST['semester']}, prodi='{$_POST['prodi']}', deskripsi='{$_POST['deskripsi']}' WHERE id=$id";
        $conn->query($sql);
        setFlash('success', 'Mata kuliah berhasil diupdate');
        $conn->close();
        redirect('/admin/matakuliah.php');
    }

    if ($action === 'delete') {
        $id = $_POST['id'];
        $conn->query("DELETE FROM mata_kuliah WHERE id = $id");
        setFlash('success', 'Mata kuliah berhasil dihapus');
        $conn->close();
        redirect('/admin/matakuliah.php');
    }
    $conn->close();
}

$keyword = $_GET['search'] ?? '';
if ($keyword !== '') {
    $data = vulnFetchAll("SELECT * FROM mata_kuliah WHERE kode_mk LIKE '%$keyword%' OR nama_mk LIKE '%$keyword%' ORDER BY semester, kode_mk");
} else {
    $data = vulnFetchAll("SELECT * FROM mata_kuliah ORDER BY semester, kode_mk");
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
                    <input type="text" name="search" class="form-control" placeholder="Cari kode atau nama mata kuliah..." value="<?= $keyword ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($keyword): ?><a href="matakuliah.php" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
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
                    <tr>
                        <th>#</th>
                        <th>Kode MK</th>
                        <th>Nama Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Semester</th>
                        <th>Prodi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data mata kuliah.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><span class="badge bg-primary"><?= $row['kode_mk'] ?></span></td>
                                <td class="fw-semibold"><?= $row['nama_mk'] ?></td>
                                <td><?= $row['sks'] ?></td>
                                <td>Semester <?= $row['semester'] ?></td>
                                <td><?= $row['prodi'] ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus mata kuliah ini?')">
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
                                            <h5 class="modal-title">Edit Mata Kuliah</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3"><label class="form-label">Kode MK</label><input type="text" name="kode_mk" class="form-control" value="<?= $row['kode_mk'] ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Nama MK</label><input type="text" name="nama_mk" class="form-control" value="<?= $row['nama_mk'] ?>" required></div>
                                            <div class="row">
                                                <div class="col-6 mb-3"><label class="form-label">SKS</label><input type="number" name="sks" class="form-control" value="<?= $row['sks'] ?>" min="1" max="6" required></div>
                                                <div class="col-6 mb-3"><label class="form-label">Semester</label><input type="number" name="semester" class="form-control" value="<?= $row['semester'] ?>" min="1" max="8" required></div>
                                            </div>
                                            <div class="mb-3"><label class="form-label">Prodi</label><input type="text" name="prodi" class="form-control" value="<?= $row['prodi'] ?>"></div>
                                            <div class="mb-3"><label class="form-label">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="2"><?= $row['deskripsi'] ?></textarea></div>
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
