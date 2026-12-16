<?php
/**
 * Vulnerable App - Mahasiswa Management (CRUD)
 * 
 * INSECURE: SQL Injection in search, IDOR in edit/delete, no CSRF
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole('admin');

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create') {
        $data = [
            'user_id' => $_POST['user_id'],
            'nim' => $_POST['nim'],
            'nama' => $_POST['nama'],
            'email' => $_POST['email'],
            'telepon' => $_POST['telepon'],
            'alamat' => $_POST['alamat'],
            'angkatan' => $_POST['angkatan'],
            'prodi' => $_POST['prodi'],
        ];
        $id = vulnCreateMahasiswa($data);
        setFlash('success', "Mahasiswa berhasil ditambahkan (ID: $id)");
        redirect('/admin/mahasiswa.php');
    }
    
    if ($action === 'update') {
        $id = $_POST['id'];
        $data = [
            'nim' => $_POST['nim'],
            'nama' => $_POST['nama'],
            'email' => $_POST['email'],
            'telepon' => $_POST['telepon'],
            'alamat' => $_POST['alamat'],
            'angkatan' => $_POST['angkatan'],
            'prodi' => $_POST['prodi'],
        ];
        vulnUpdateMahasiswa($id, $data);
        setFlash('success', 'Mahasiswa berhasil diupdate');
        redirect('/admin/mahasiswa.php');
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'];
        vulnDeleteMahasiswa($id);
        setFlash('success', 'Mahasiswa berhasil dihapus');
        redirect('/admin/mahasiswa.php');
    }
}

// Search (VULNERABLE: SQL Injection in keyword)
$keyword = $_GET['search'] ?? '';
if ($keyword) {
    $data = vulnSearchMahasiswa($keyword);
    $pagination = ['page' => 1, 'last_page' => 1, 'base_url' => 'mahasiswa.php?search=' . urlencode($keyword) . '&page='];
} else {
    $data = vulnFetchAll("SELECT m.*, u.username FROM mahasiswa m JOIN users u ON m.user_id = u.id ORDER BY m.nama");
    $pagination = ['page' => 1, 'last_page' => 1, 'base_url' => 'mahasiswa.php?page='];
}

// Get users for dropdown (role mahasiswa)
$users = vulnFetchAll("SELECT id, username FROM users WHERE role = 'mahasiswa' AND id NOT IN (SELECT user_id FROM mahasiswa)");

// Get existing mahasiswa for edit modal
$editData = null;
if (isset($_GET['edit'])) {
    $editData = vulnGetMahasiswa($_GET['edit']);
}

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

<!-- Search Form (VULNERABLE: Reflected XSS in search output) -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-8">
                <label class="form-label visually-hidden">Cari Mahasiswa</label>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama, NIM, atau email..." value="<?= $keyword ?>">
                    <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<?php
$columns = [
    'nim' => 'NIM',
    'nama' => 'Nama',
    'email' => 'Email',
    'telepon' => 'Telepon',
    'angkatan' => 'Angkatan',
    'prodi' => 'Prodi',
    'username' => 'Username',
];
$actions = [
    'edit' => ['url' => 'mahasiswa.php?edit=', 'icon' => 'bi-pencil', 'class' => 'btn-outline-primary', 'id_field' => 'id'],
    'delete' => ['url' => 'mahasiswa.php?delete=', 'icon' => 'bi-trash', 'class' => 'btn-outline-danger', 'id_field' => 'id', 'confirm' => 'Yakin hapus mahasiswa ini?'],
];
include __DIR__ . '/../../../components/table.php';
?>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Mahasiswa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">User Account <span class="text-danger">*</span></label>
                            <select name="user_id" class="form-select" required>
                                <option value="">-- Pilih User (Role: Mahasiswa) --</option>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= $u['id'] ?>"><?= $u['username'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">NIM <span class="text-danger">*</span></label>
                            <input type="text" name="nim" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Angkatan</label>
                            <input type="number" name="angkatan" class="form-control" min="2000" max="<?= date('Y')+1 ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prodi</label>
                            <input type="text" name="prodi" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<?php if ($editData): ?>
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Mahasiswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= $editData['id'] ?>">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">NIM <span class="text-danger">*</span></label>
                            <input type="text" name="nim" class="form-control" value="<?= $editData['nim'] ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" value="<?= $editData['nama'] ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= $editData['email'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon" class="form-control" value="<?= $editData['telepon'] ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Angkatan</label>
                            <input type="number" name="angkatan" class="form-control" value="<?= $editData['angkatan'] ?>" min="2000" max="<?= date('Y')+1 ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prodi</label>
                            <input type="text" name="prodi" class="form-control" value="<?= $editData['prodi'] ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2"><?= $editData['alamat'] ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
// Auto-show edit modal if edit parameter exists
<?php if ($editData): ?>
    document.addEventListener('DOMContentLoaded', () => {
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    });
<?php endif; ?>
</script>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>