<?php
/**
 * Vulnerable App - Manajemen Dosen (CRUD)
 *
 * INSECURE: SQL Injection in search/CRUD, no CSRF, unescaped output (XSS)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('admin');
$pageTitle = 'Manajemen Dosen - SIAKAD Lite (Vulnerable)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = getVulnConnection();

    if ($action === 'create') {
        $sql = "INSERT INTO dosen (user_id, nidn, nama, email, telepon, alamat)
                VALUES ({$_POST['user_id']}, '{$_POST['nidn']}', '{$_POST['nama']}', '{$_POST['email']}', '{$_POST['telepon']}', '{$_POST['alamat']}')";
        $conn->query($sql);
        setFlash('success', 'Dosen berhasil ditambahkan');
        $conn->close();
        redirect('/admin/dosen.php');
    }

    if ($action === 'update') {
        $id = $_POST['id'];
        $sql = "UPDATE dosen SET nidn='{$_POST['nidn']}', nama='{$_POST['nama']}', email='{$_POST['email']}', telepon='{$_POST['telepon']}', alamat='{$_POST['alamat']}' WHERE id=$id";
        $conn->query($sql);
        setFlash('success', 'Dosen berhasil diupdate');
        $conn->close();
        redirect('/admin/dosen.php');
    }

    if ($action === 'delete') {
        $id = $_POST['id'];
        $conn->query("DELETE FROM dosen WHERE id = $id");
        setFlash('success', 'Dosen berhasil dihapus');
        $conn->close();
        redirect('/admin/dosen.php');
    }
    $conn->close();
}

$keyword = $_GET['search'] ?? '';
if ($keyword !== '') {
    $data = vulnFetchAll("SELECT d.*, u.username FROM dosen d JOIN users u ON d.user_id = u.id WHERE d.nama LIKE '%$keyword%' OR d.nidn LIKE '%$keyword%' ORDER BY d.nama");
} else {
    $data = vulnGetAllDosen();
}

$users = vulnFetchAll("SELECT id, username FROM users WHERE role = 'dosen' AND id NOT IN (SELECT user_id FROM dosen)");

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-badge-fill me-2"></i>Manajemen Dosen</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Dosen
    </button>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-8">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau NIDN..." value="<?= $keyword ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($keyword): ?>
                        <a href="dosen.php" class="btn btn-outline-secondary">Reset</a>
                    <?php endif; ?>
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
                        <th>NIDN</th>
                        <th>Nama Dosen</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data dosen.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><span class="badge bg-secondary"><?= $row['nidn'] ?></span></td>
                                <td class="fw-semibold"><?= $row['nama'] ?></td>
                                <td><code><?= $row['username'] ?></code></td>
                                <td><?= $row['email'] ?></td>
                                <td><?= $row['telepon'] ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus dosen ini?')">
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
                                            <h5 class="modal-title">Edit Dosen</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3"><label class="form-label">NIDN</label><input type="text" name="nidn" class="form-control" value="<?= $row['nidn'] ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" class="form-control" value="<?= $row['nama'] ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= $row['email'] ?>"></div>
                                            <div class="mb-3"><label class="form-label">Telepon</label><input type="text" name="telepon" class="form-control" value="<?= $row['telepon'] ?>"></div>
                                            <div class="mb-3"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"><?= $row['alamat'] ?></textarea></div>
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
                <h5 class="modal-title">Tambah Dosen</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Akun User (Role Dosen)</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">-- Pilih User --</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>"><?= $u['username'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">NIDN</label><input type="text" name="nidn" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Nama Lengkap</label><input type="text" name="nama" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Telepon</label><input type="text" name="telepon" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
