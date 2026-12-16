<?php
/**
 * Secure App - Manajemen Dosen (CRUD)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/csrf.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Manajemen Dosen - SIAKAD Lite (Secure)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $action = $_POST['action'] ?? '';
    $audit = new AuditLogService();

    if ($action === 'create') {
        $v = Validator::make($_POST)->rules([
            'user_id' => 'required|integer',
            'nidn' => 'required|string|min:5|max:20',
            'nama' => 'required|string|min:2|max:100',
            'email' => 'email',
            'telepon' => 'phone',
            'alamat' => 'string|max:500',
        ]);
        if (!$v->validate()) {
            setFlash('danger', implode(', ', $v->errors()));
        } else {
            $d = $v->sanitized();
            $id = execute("INSERT INTO dosen (user_id, nidn, nama, email, telepon, alamat) VALUES (?, ?, ?, ?, ?, ?)", [
                $d['user_id'], $d['nidn'], $d['nama'], $d['email'] ?? null, $d['telepon'] ?? null, $d['alamat'] ?? null
            ]);
            $audit->logCrud('CREATE', 'dosen', $id, null, $d);
            setFlash('success', 'Dosen berhasil ditambahkan');
        }
        redirect('/admin/dosen.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $v = Validator::make($_POST)->rules([
            'nidn' => 'required|string|min:5|max:20',
            'nama' => 'required|string|min:2|max:100',
            'email' => 'email',
            'telepon' => 'phone',
            'alamat' => 'string|max:500',
        ]);
        if (!$v->validate()) {
            setFlash('danger', implode(', ', $v->errors()));
        } else {
            $d = $v->sanitized();
            execute("UPDATE dosen SET nidn=?, nama=?, email=?, telepon=?, alamat=? WHERE id=?", [
                $d['nidn'], $d['nama'], $d['email'] ?? null, $d['telepon'] ?? null, $d['alamat'] ?? null, $id
            ]);
            $audit->logCrud('UPDATE', 'dosen', $id, null, $d);
            setFlash('success', 'Dosen berhasil diupdate');
        }
        redirect('/admin/dosen.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        execute("DELETE FROM dosen WHERE id = ?", [$id]);
        $audit->logCrud('DELETE', 'dosen', $id);
        setFlash('success', 'Dosen berhasil dihapus');
        redirect('/admin/dosen.php');
    }
}

$keyword = trim($_GET['search'] ?? '');
if ($keyword !== '') {
    $like = '%' . $keyword . '%';
    $data = fetchAll("SELECT d.*, u.username FROM dosen d JOIN users u ON d.user_id = u.id WHERE d.nama LIKE ? OR d.nidn LIKE ? ORDER BY d.nama", [$like, $like]);
} else {
    $data = getAllDosen();
}
$users = fetchAll("SELECT id, username FROM users WHERE role = 'dosen' AND id NOT IN (SELECT user_id FROM dosen)");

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
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau NIDN..." value="<?= eAttr($keyword) ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    <?php if ($keyword !== ''): ?><a href="dosen.php" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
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
                    <tr><th>#</th><th>NIDN</th><th>Nama Dosen</th><th>Username</th><th>Email</th><th>Telepon</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($data)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data dosen.</td></tr>
                    <?php else: ?>
                        <?php foreach ($data as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><span class="badge bg-secondary"><?= e($row['nidn']) ?></span></td>
                                <td class="fw-semibold"><?= e($row['nama']) ?></td>
                                <td><code><?= e($row['username']) ?></code></td>
                                <td><?= e($row['email'] ?? '-') ?></td>
                                <td><?= e($row['telepon'] ?? '-') ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= (int)$row['id'] ?>"><i class="bi bi-pencil"></i></button>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Hapus dosen ini?')">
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
                                            <h5 class="modal-title">Edit Dosen</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3"><label class="form-label">NIDN</label><input type="text" name="nidn" class="form-control" value="<?= eAttr($row['nidn']) ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" class="form-control" value="<?= eAttr($row['nama']) ?>" required></div>
                                            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= eAttr($row['email'] ?? '') ?>"></div>
                                            <div class="mb-3"><label class="form-label">Telepon</label><input type="text" name="telepon" class="form-control" value="<?= eAttr($row['telepon'] ?? '') ?>"></div>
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
                <h5 class="modal-title">Tambah Dosen</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Akun User (Role Dosen)</label>
                    <select name="user_id" class="form-select" required>
                        <option value="">-- Pilih User --</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int)$u['id'] ?>"><?= e($u['username']) ?></option>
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
