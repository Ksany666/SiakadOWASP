<?php
/**
 * Vulnerable App - Manajemen Pengguna (CRUD)
 *
 * INSECURE: MD5/weak password storage, SQL Injection, no CSRF, privilege escalation possible
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('admin');
$pageTitle = 'Manajemen Pengguna - SIAKAD Lite (Vulnerable)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $conn = getVulnConnection();

    if ($action === 'create') {
        // VULNERABLE: MD5 without salt
        $pass = md5($_POST['password']);
        $sql = "INSERT INTO users (username, password_hash, role, is_active) VALUES ('{$_POST['username']}', '$pass', '{$_POST['role']}', 1)";
        $conn->query($sql);
        setFlash('success', 'Pengguna berhasil ditambahkan');
        $conn->close();
        redirect('/admin/pengguna.php');
    }

    if ($action === 'reset_password') {
        $id = $_POST['id'];
        $pass = md5($_POST['new_password'] ?: 'password123');
        $conn->query("UPDATE users SET password_hash = '$pass' WHERE id = $id");
        setFlash('success', 'Password berhasil direset');
        $conn->close();
        redirect('/admin/pengguna.php');
    }

    if ($action === 'toggle') {
        $id = $_POST['id'];
        $active = (int)$_POST['is_active'];
        $conn->query("UPDATE users SET is_active = $active WHERE id = $id");
        setFlash('success', 'Status pengguna diperbarui');
        $conn->close();
        redirect('/admin/pengguna.php');
    }

    if ($action === 'delete') {
        $id = $_POST['id'];
        $conn->query("DELETE FROM users WHERE id = $id");
        setFlash('success', 'Pengguna berhasil dihapus');
        $conn->close();
        redirect('/admin/pengguna.php');
    }
    $conn->close();
}

$users = vulnFetchAll("SELECT id, username, role, is_active, last_login, created_at FROM users ORDER BY id");

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-gear me-2"></i>Manajemen Pengguna</h2>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
        <i class="bi bi-plus-lg me-1"></i>Tambah Pengguna
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td class="fw-semibold"><code><?= $u['username'] ?></code></td>
                            <td><span class="badge bg-info text-dark"><?= strtoupper($u['role']) ?></span></td>
                            <td><?= $u['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                            <td><?= $u['last_login'] ?: '-' ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalReset<?= $u['id'] ?>" title="Reset Password">
                                    <i class="bi bi-key"></i>
                                </button>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= $u['is_active'] ? 0 : 1 ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Aktif"><i class="bi bi-power"></i></button>
                                </form>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="modalReset<?= $u['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-sm">
                                <form method="POST" class="modal-content">
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <div class="modal-header bg-primary text-white">
                                        <h6 class="modal-title">Reset Password: <?= $u['username'] ?></h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <label class="form-label">Password Baru</label>
                                        <input type="text" name="new_password" class="form-control" value="password123" required>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="submit" class="btn btn-primary btn-sm">Reset</button>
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
            <input type="hidden" name="action" value="create">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Pengguna</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
                <div class="mb-3">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select" required>
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="dosen">Dosen</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
