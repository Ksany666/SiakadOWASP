<?php
/**
 * Secure App - Manajemen Mahasiswa (CRUD)
 *
 * SECURE: Prepared statements, CSRF validation, input validation, output escaping, audit log
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/csrf.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Manajemen Mahasiswa - SIAKAD Lite (Secure)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $res = createMahasiswa($_POST);
        if ($res['success']) {
            setFlash('success', 'Mahasiswa berhasil ditambahkan');
        } else {
            setFlash('danger', implode(', ', $res['errors']));
        }
        redirect('/admin/mahasiswa.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $res = updateMahasiswa($id, $_POST, currentUser()['id']);
        if ($res['success']) {
            setFlash('success', 'Mahasiswa berhasil diupdate');
        } else {
            setFlash('danger', implode(', ', $res['errors']));
        }
        redirect('/admin/mahasiswa.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $res = deleteMahasiswa($id);
        if ($res['success']) {
            setFlash('success', 'Mahasiswa berhasil dihapus');
        } else {
            setFlash('danger', implode(', ', $res['errors']));
        }
        redirect('/admin/mahasiswa.php');
    }
}

$keyword = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$result = getMahasiswa(['search' => $keyword, 'page' => $page, 'limit' => 15]);
$data = $result['data'];

$users = fetchAll("SELECT id, username FROM users WHERE role = 'mahasiswa' AND id NOT IN (SELECT user_id FROM mahasiswa)");

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-people-fill me-2"></i>Manajemen Mahasiswa</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Mahasiswa
    </button>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-8">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama, NIM, atau email..." value="<?= eAttr($keyword) ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($keyword !== ''): ?>
                        <a href="mahasiswa.php" class="btn btn-outline-secondary">Reset</a>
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
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Prodi</th>
                        <th>Angkatan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data mahasiswa.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data as $i => $row): ?>
                            <tr>
                                <td><?= ($page - 1) * 15 + $i + 1 ?></td>
                                <td><span class="badge bg-secondary"><?= e($row['nim']) ?></span></td>
                                <td class="fw-semibold"><?= e($row['nama']) ?></td>
                                <td><?= e($row['email'] ?? '-') ?></td>
                                <td><?= e($row['prodi'] ?? '-') ?></td>
                                <td><?= e($row['angkatan'] ?? '-') ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= (int)$row['id'] ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus mahasiswa ini?')">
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
                                            <h5 class="modal-title">Edit Mahasiswa</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3"><label class="form-label">NIM</label><input type="text" name="nim" class="form-control" value="<?= eAttr($row['nim']) ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" class="form-control" value="<?= eAttr($row['nama']) ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= eAttr($row['email'] ?? '') ?>"></div>
                                            <div class="mb-3"><label class="form-label">Telepon</label><input type="text" name="telepon" class="form-control" value="<?= eAttr($row['telepon'] ?? '') ?>"></div>
                                            <div class="row">
                                                <div class="col-6 mb-3"><label class="form-label">Prodi</label><input type="text" name="prodi" class="form-control" value="<?= eAttr($row['prodi'] ?? '') ?>"></div>
                                                <div class="col-6 mb-3"><label class="form-label">Angkatan</label><input type="number" name="angkatan" class="form-control" value="<?= eAttr($row['angkatan'] ?? '') ?>"></div>
                                            </div>
                                            <div class="mb-3"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"><?= e($row['alamat'] ?? '') ?></textarea></div>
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
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Mahasiswa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Akun User (Role Mahasiswa)</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">-- Pilih User --</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"><?= e($u['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">NIM</label><input type="text" name="nim" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Nama Lengkap</label><input type="text" name="nama" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Telepon</label><input type="text" name="telepon" class="form-control"></div>
                <div class="row">
                    <div class="col-6 mb-3"><label class="form-label">Prodi</label><input type="text" name="prodi" class="form-control" value="Informatika"></div>
                    <div class="col-6 mb-3"><label class="form-label">Angkatan</label><input type="number" name="angkatan" class="form-control" value="2024"></div>
                </div>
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
