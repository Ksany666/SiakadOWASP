<?php
/**
 * Vulnerable App - Profil Saya
 *
 * INSECURE:
 * - Unrestricted File Upload (no MIME/extension check, saved in public/uploads/ -> RCE risk!)
 * - Stored XSS in nama/alamat
 * - No CSRF protection
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/utils/helpers.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

$pageTitle = 'Profil Saya - SIAKAD Lite (Vulnerable)';
$user = currentUser();
$role = $user['role'];
$userId = $user['id'];

$profile = null;
if ($role === 'mahasiswa') {
    $profile = vulnFetchOne("SELECT * FROM mahasiswa WHERE user_id = $userId");
} elseif ($role === 'dosen') {
    $profile = vulnFetchOne("SELECT * FROM dosen WHERE user_id = $userId");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $profile) {
    $conn = getVulnConnection();
    $table = $role === 'mahasiswa' ? 'mahasiswa' : 'dosen';
    $fotoName = $profile['foto'] ?? 'default.png';

    // VULNERABLE: Unrestricted file upload directly to public/uploads/
    if (!empty($_FILES['foto']['name'])) {
        $uploadDir = __DIR__ . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        $fotoName = $_FILES['foto']['name'];
        move_uploaded_file($_FILES['foto']['tmp_name'], $uploadDir . '/' . $fotoName);
    }

    $sql = "UPDATE $table SET nama='{$_POST['nama']}', email='{$_POST['email']}', telepon='{$_POST['telepon']}', alamat='{$_POST['alamat']}', foto='$fotoName' WHERE user_id=$userId";
    $conn->query($sql);
    $conn->close();
    setFlash('success', 'Profil berhasil diperbarui');
    redirect('/profil.php');
}

include __DIR__ . '/components/sidebar.php';
include __DIR__ . '/components/navbar.php';
include __DIR__ . '/components/flash.php';
?>

<h2 class="mb-4"><i class="bi bi-person-circle me-2"></i>Profil Saya</h2>

<div class="row">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if (!$profile): ?>
                    <p class="mb-0">Anda login sebagai <strong><?= $user['username'] ?></strong> (Role: <strong><?= strtoupper($role) ?></strong>).</p>
                <?php else: ?>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label"><?= $role === 'mahasiswa' ? 'NIM' : 'NIDN' ?></label>
                            <input type="text" class="form-control" value="<?= $profile[$role === 'mahasiswa' ? 'nim' : 'nidn'] ?>" disabled>
                        </div>
                        <div class="mb-3"><label class="form-label">Nama Lengkap</label><input type="text" name="nama" class="form-control" value="<?= $profile['nama'] ?>" required></div>
                        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= $profile['email'] ?>"></div>
                        <div class="mb-3"><label class="form-label">Telepon</label><input type="text" name="telepon" class="form-control" value="<?= $profile['telepon'] ?>"></div>
                        <div class="mb-3"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"><?= $profile['alamat'] ?></textarea></div>
                        <div class="mb-3">
                            <label class="form-label">Foto Profil</label>
                            <input type="file" name="foto" class="form-control">
                            <?php if (!empty($profile['foto']) && $profile['foto'] !== 'default.png'): ?>
                                <small class="text-muted">File saat ini: <a href="<?= BASE_URL ?>/uploads/<?= $profile['foto'] ?>" target="_blank"><?= $profile['foto'] ?></a></small>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/components/sidebar_end.php'; ?>
