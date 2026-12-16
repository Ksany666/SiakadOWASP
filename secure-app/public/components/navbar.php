<?php
/**
 * Secure App - Navbar Component
 * 
 * SECURE: All outputs escaped with e()
 */

$currentUser = currentUser();
$role = $currentUser['role'] ?? '';
$username = $currentUser['username'] ?? '';
$name = $currentUser['name'] ?? '';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= e(BASE_URL) ?>/dashboard.php">
            <i class="bi bi-mortarboard-fill me-2"></i>SIAKAD Lite
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($role === ROLE_ADMIN): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-people-fill me-1"></i>Manajemen Data
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/mahasiswa.php">Mahasiswa</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/dosen.php">Dosen</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/matakuliah.php">Mata Kuliah</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/kelas.php">Kelas</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/pengguna.php">Pengguna</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/nilai.php">Nilai</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/admin/audit.php">Audit Log</a></li>
                        </ul>
                    </li>
                <?php elseif ($role === ROLE_DOSEN): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-book-fill me-1"></i>Mengajar
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/dosen/matakuliah.php">Mata Kuliah Diampu</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/dosen/kelas.php">Kelas & Mahasiswa</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/dosen/nilai.php">Input Nilai</a></li>
                        </ul>
                    </li>
                <?php elseif ($role === ROLE_MAHASISWA): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-journal-text me-1"></i>Akademik
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/mahasiswa/matakuliah.php">Mata Kuliah</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/mahasiswa/jadwal.php">Jadwal Kuliah</a></li>
                            <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/mahasiswa/nilai.php">Nilai & KHS</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                        <div class="avatar-circle bg-light text-primary d-flex align-items-center justify-content-center me-2" style="width: 32px; height: 32px;">
                            <i class="bi bi-person-fill"></i>
                        </div>
                        <span class="d-none d-md-inline"><?= e($username) ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header"><?= e($name ?: $username) ?></h6></li>
                        <li><span class="dropdown-item-text text-muted small">Role: <?= e(ucfirst($role)) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/profil.php"><i class="bi bi-person-circle me-2"></i>Profil</a></li>
                        <li><a class="dropdown-item" href="<?= e(BASE_URL) ?>/ganti-password.php"><i class="bi bi-key-fill me-2"></i>Ganti Password</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="<?= e(BASE_URL) ?>/logout.php" method="POST" class="d-inline">
                                <?= csrfField() ?>
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>