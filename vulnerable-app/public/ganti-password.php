<?php
/**
 * Vulnerable App - Ganti Password
 *
 * INSECURE: No old password verification, weak password policy, MD5 storage, no CSRF
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/utils/helpers.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

$pageTitle = 'Ganti Password - SIAKAD Lite (Vulnerable)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($newPass !== $confirm) {
        setFlash('danger', 'Konfirmasi password tidak cocok');
    } else {
        $conn = getVulnConnection();
        $hash = md5($newPass);
        $userId = $_SESSION['user_id'];
        $conn->query("UPDATE users SET password_hash = '$hash' WHERE id = $userId");
        $conn->close();
        setFlash('success', 'Password berhasil diubah');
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
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Ubah Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/components/sidebar_end.php'; ?>
