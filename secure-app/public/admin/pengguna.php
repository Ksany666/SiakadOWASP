<?php
/**
 * Secure App - Manajemen Pengguna (CRUD)
 *
 * SECURE: password_hash(PASSWORD_BCRYPT), CSRF, role whitelist, audit log
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/config/csrf.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Manajemen Pengguna - SIAKAD Lite (Secure)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $action = $_POST['action'] ?? '';
    $audit = new AuditLogService();
    $allowedRoles = [ROLE_ADMIN, ROLE_DOSEN, ROLE_MAHASISWA];

    if ($action === 'create') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = in_array($_POST['role'] ?? '', $allowedRoles, true) ? $_POST['role'] : ROLE_MAHASISWA;

        if (strlen($password) < 8) {
            setFlash('danger', 'Password minimal 8 karakter');
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $id = execute("INSERT INTO users (username, password_hash, role, is_active) VALUES (?, ?, ?, 1)", [$username, $hash, $role]);
            $audit->logCrud('CREATE', 'users', $id, null, ['username' => $username, 'role' => $role]);
            setFlash('success', 'Pengguna berhasil ditambahkan');
        }
        redirect('/admin/pengguna.php');
    }

    if ($action === 'reset_password') {
        $id = (int)$_POST['id'];
        $newPass = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 8) {
            setFlash('danger', 'Password minimal 8 karakter');
        } else {
            $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
            execute("UPDATE users SET password_hash = ?, failed_login_attempts = 0, locked_until = NULL WHERE id = ?", [$hash, $id]);
            $audit->log('ADMIN_RESET_PASSWORD', "Admin reset password user ID $id");
            setFlash('success', 'Password berhasil direset');
        }
        redirect('/admin/pengguna.php');
    }

    if ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $active = (int)$_POST['is_active'] ? 1 : 0;
        execute("UPDATE users SET is_active = ? WHERE id = ?", [$active, $id]);
        $audit->logCrud('UPDATE', 'users', $id, null, ['is_active' => $active]);
        setFlash('success', 'Status pengguna diperbarui');
        redirect('/admin/pengguna.php');
    }

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id === (int)currentUser()['id']) {
            setFlash('danger', 'Tidak dapat menghapus akun sendiri');
        } else {
            execute("DELETE FROM users WHERE id = ?", [$id]);
            $audit->logCrud('DELETE', 'users', $id);
            setFlash('success', 'Pengguna berhasil dihapus');
        }
        redirect('/admin/pengguna.php');
    }
}

$users = fetchAll("SELECT id, username, role, is_active, last_login, created_at FROM users ORDER BY id");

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
                    <tr><th>ID</th><th>Username</th><th>Role</th><th>Status</th><th>Last Login</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= (int)$u['id'] ?></td>
                            <td class="fw-semibold"><code><?= e($u['username']) ?></code></td>
                            <td><span class="badge bg-info text-dark"><?= e(strtoupper($u['role'])) ?></span></td>
                            <td><?= $u['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
                            <td><?= e($u['last_login'] ?: '-') ?></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalReset<?= (int)$u['id'] ?>" title="Reset Password"><i class="bi bi-key"></i></button>
                                <form method="POST" class="d-inline">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= $u['is_active'] ? 0 : 1 ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle Aktif"><i class="bi bi-power"></i></button>
                                </form>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus pengguna ini?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="modalReset<?= (int)$u['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-sm">
                                <form method="POST" class="modal-content">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <div class="modal-header bg-primary text-white">
                                        <h6 class="modal-title">Reset Password: <?= e($u['username']) ?></h6>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <label class="form-label">Password Baru (min. 8 karakter)</label>
                                        <input type="password" name="new_password" class="form-control" minlength="8" required>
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
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Pengguna</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Password (min. 8 karakter)</label><input type="password" name="password" class="form-control" minlength="8" required></div>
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
