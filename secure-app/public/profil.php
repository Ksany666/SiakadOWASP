<?php
/**
 * Secure App - Profil Saya
 *
 * SECURE: CSRF token, input validation, FileUploadService (MIME/extension/size/random filename), output escaping
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/csrf.php';
require_once __DIR__ . '/../src/utils/helpers.php';

requireAuth();
$pageTitle = 'Profil Saya - SIAKAD Lite (Secure)';

$user = currentUser();
$role = $user['role'];
$userId = (int)$user['id'];

$profile = null;
if ($role === ROLE_MAHASISWA) {
    $profile = getMahasiswaByUserId($userId);
} elseif ($role === ROLE_DOSEN) {
    $profile = fetchOne("SELECT * FROM dosen WHERE user_id = ?", [$userId]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $profile) {
    csrfVerifyOrFail();

    $v = Validator::make($_POST)->rules([
        'nama' => 'required|string|min:2|max:100',
        'email' => 'email',
        'telepon' => 'phone',
        'alamat' => 'string|max:500',
    ]);

    if (!$v->validate()) {
        setFlash('danger', implode(', ', $v->errors()));
        redirect('/profil.php');
    }

    $clean = $v->sanitized();
    $fotoName = $profile['foto'] ?? 'default.png';

    if (!empty($_FILES['foto']['name'])) {
        $uploadRes = uploadFotoProfil($_FILES['foto'], 'foto');
        if (!$uploadRes['success']) {
            setFlash('danger', $uploadRes['error'] ?? 'Gagal upload foto');
            redirect('/profil.php');
        }
        $fotoName = $uploadRes['filename'];
    }

    $table = $role === ROLE_MAHASISWA ? 'mahasiswa' : 'dosen';
    execute("UPDATE $table SET nama = ?, email = ?, telepon = ?, alamat = ?, foto = ? WHERE user_id = ?", [
        $clean['nama'], $clean['email'] ?? null, $clean['telepon'] ?? null, $clean['alamat'] ?? null, $fotoName, $userId
    ]);

    (new AuditLogService())->logCrud('UPDATE', $table, (int)$profile['id']);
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
                    <p class="mb-0">Anda login sebagai <strong><?= e($user['username']) ?></strong> (Role: <strong><?= e(strtoupper($role)) ?></strong>).</p>
                <?php else: ?>
                    <form method="POST" enctype="multipart/form-data">
                        <?= csrfField() ?>
                        <div class="mb-3">
                            <label class="form-label"><?= $role === ROLE_MAHASISWA ? 'NIM' : 'NIDN' ?></label>
                            <input type="text" class="form-control" value="<?= eAttr($profile[$role === ROLE_MAHASISWA ? 'nim' : 'nidn']) ?>" disabled>
                        </div>
                        <div class="mb-3"><label class="form-label">Nama Lengkap</label><input type="text" name="nama" class="form-control" value="<?= eAttr($profile['nama']) ?>" required></div>
                        <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= eAttr($profile['email'] ?? '') ?>"></div>
                        <div class="mb-3"><label class="form-label">Telepon</label><input type="text" name="telepon" class="form-control" value="<?= eAttr($profile['telepon'] ?? '') ?>"></div>
                        <div class="mb-3"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="2"><?= e($profile['alamat'] ?? '') ?></textarea></div>
                        <div class="mb-3">
                            <label class="form-label">Foto Profil (JPG/PNG/GIF/WEBP, maks 2MB)</label>
                            <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/gif,image/webp">
                            <?php if (!empty($profile['foto']) && $profile['foto'] !== 'default.png'): ?>
                                <small class="text-muted">File tersimpan aman di luar webroot: <code><?= e($profile['foto']) ?></code></small>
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
