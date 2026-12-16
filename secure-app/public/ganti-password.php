<?php
/**
 * Secure App - Ganti Password
 *
 * SECURE: Verifies old password, enforces strong password policy, bcrypt, CSRF, session regeneration, audit log
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/csrf.php';
require_once __DIR__ . '/../src/utils/helpers.php';

requireAuth();
$pageTitle = 'Ganti Password - SIAKAD Lite (Secure)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $oldPass = $_POST['old_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $userId = (int)currentUser()['id'];
    $userRow = fetchOne("SELECT password_hash FROM users WHERE id = ?", [$userId]);

    if (!$userRow || !password_verify($oldPass, $userRow['password_hash'])) {
        setFlash('danger', 'Password lama tidak sesuai.');
    } elseif ($newPass !== $confirm) {
        setFlash('danger', 'Konfirmasi password baru tidak cocok.');
    } elseif (strlen($newPass) < 8 || !preg_match('/[A-Za-z]/', $newPass) || !preg_match('/[0-9]/', $newPass)) {
        setFlash('danger', 'Password baru minimal 8 karakter dan mengandung huruf serta angka.');
    } else {
        $newHash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        execute("UPDATE users SET password_hash = ? WHERE id = ?", [$newHash, $userId]);
        session_regenerate_id(true);
        csrfRotate();
        (new AuditLogService())->log('PASSWORD_CHANGED', "User ID $userId changed password");
        setFlash('success', 'Password berhasil diubah.');
    }
    redirect('/ganti-password.php');
}

include __DIR__ . '/components/sidebar.php';
include __DIR__ . '/components/navbar.php';
include __DIR__ . '/components/flash.php';
?>

<h2 class="mb-4"><i class="bi bi-key-fill me-2"></i>Ganti Password</h2>

<div class="row">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label class="form-label">Password Lama</label>
                        <input type="password" name="old_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru (min. 8 karakter, huruf + angka)</label>
                        <input type="password" name="new_password" class="form-control" minlength="8" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Ubah Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/components/sidebar_end.php'; ?>
