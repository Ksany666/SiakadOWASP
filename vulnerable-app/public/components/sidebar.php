<?php
/**
 * Vulnerable App - Sidebar Component
 * 
 * INSECURE: Direct output without escaping
 */

$role = $_SESSION['role'] ?? '';
$username = $_SESSION['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'SIAKAD Lite (Vulnerable)' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        .sidebar { background: linear-gradient(180deg, #0d1b2a 0%, #1e3a5f 100%) !important; box-shadow: 2px 0 10px rgba(0,0,0,0.15); }
        .sidebar .nav-link { border-radius: 0.5rem; margin-bottom: 2px; transition: all 0.2s; padding: 0.55rem 0.75rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(58, 123, 200, 0.28); color: #fff !important; }
        .navbar.bg-primary { background: linear-gradient(90deg, #1e3a5f 0%, #2c5f8a 100%) !important; }
        .nav-header { font-size: 0.7rem; letter-spacing: 0.08em; }
        .card { border-radius: 0.75rem; }
        .table thead th { background-color: #1e3a5f; color: #fff; font-weight: 600; border: none; }
        @media (max-width: 991.98px) {
            .sidebar { position: relative !important; width: 100% !important; height: auto !important; }
            .main-content { margin-left: 0 !important; }
        }
    </style>
</head>
<body>
<aside class="sidebar bg-dark text-white vh-100 position-fixed top-0 start-0 overflow-auto" style="width: 260px; z-index: 1000; padding-bottom: 80px;">
    <div class="sidebar-header p-3 border-bottom border-secondary">
        <div class="d-flex align-items-center">
            <div class="avatar-circle bg-primary d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                <i class="bi bi-mortarboard-fill fs-4"></i>
            </div>
            <div>
                <h5 class="mb-0 fw-bold">SIAKAD Lite</h5>
                <small class="text-muted">v1.0.0-vuln</small>
            </div>
        </div>
    </div>
    
    <div class="sidebar-user p-3 border-bottom border-secondary">
        <div class="d-flex align-items-center">
            <div class="avatar-circle bg-light text-primary d-flex align-items-center justify-content-center me-2" style="width: 40px; height: 40px;">
                <i class="bi bi-person-fill"></i>
            </div>
            <div class="flex-grow-1">
                <div class="fw-semibold"><?= $username ?></div>
                <small class="text-muted"><?= ucfirst($role) ?></small>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-nav p-3">
        <ul class="nav flex-column">
            <!-- Dashboard -->
            <li class="nav-item">
                <a class="nav-link text-white d-flex align-items-center" href="<?= BASE_URL ?>/dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <?php if ($role === 'admin'): ?>
                <li class="nav-item mt-3">
                    <h6 class="nav-header text-secondary text-uppercase px-2">Manajemen Data</h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/admin/mahasiswa.php">
                        <i class="bi bi-people-fill me-2"></i>Mahasiswa
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/admin/dosen.php">
                        <i class="bi bi-person-badge-fill me-2"></i>Dosen
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/admin/matakuliah.php">
                        <i class="bi bi-book-fill me-2"></i>Mata Kuliah
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/admin/kelas.php">
                        <i class="bi bi-collection-fill me-2"></i>Kelas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/admin/pengguna.php">
                        <i class="bi bi-person-gear me-2"></i>Pengguna
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/admin/nilai.php">
                        <i class="bi bi-graph-up me-2"></i>Nilai
                    </a>
                </li>
                
            <?php elseif ($role === 'dosen'): ?>
                <li class="nav-item mt-3">
                    <h6 class="nav-header text-secondary text-uppercase px-2">Mengajar</h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/dosen/matakuliah.php">
                        <i class="bi bi-book-fill me-2"></i>Mata Kuliah Diampu
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/dosen/kelas.php">
                        <i class="bi bi-collection-fill me-2"></i>Kelas & Mahasiswa
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/dosen/nilai.php">
                        <i class="bi bi-pencil-square me-2"></i>Input Nilai
                    </a>
                </li>
                
            <?php elseif ($role === 'mahasiswa'): ?>
                <li class="nav-item mt-3">
                    <h6 class="nav-header text-secondary text-uppercase px-2">Akademik</h6>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/mahasiswa/matakuliah.php">
                        <i class="bi bi-book-fill me-2"></i>Mata Kuliah Saya
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/mahasiswa/jadwal.php">
                        <i class="bi bi-calendar-week me-2"></i>Jadwal Kuliah
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-white" href="<?= BASE_URL ?>/mahasiswa/nilai.php">
                        <i class="bi bi-graph-up me-2"></i>Nilai & KHS
                    </a>
                </li>
            <?php endif; ?>
            
            <li class="nav-item mt-3">
                <h6 class="nav-header text-secondary text-uppercase px-2">Akun</h6>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?= BASE_URL ?>/profil.php">
                    <i class="bi bi-person-circle me-2"></i>Profil Saya
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-white" href="<?= BASE_URL ?>/ganti-password.php">
                    <i class="bi bi-key-fill me-2"></i>Ganti Password
                </a>
            </li>
        </ul>
    </nav>
    
    <div class="sidebar-footer position-absolute bottom-0 start-0 end-0 p-3 border-top border-secondary">
        <form action="<?= BASE_URL ?>/logout.php" method="POST" class="d-grid">
            <button type="submit" class="btn btn-outline-light">
                <i class="bi bi-box-arrow-right me-2"></i>Logout
            </button>
        </form>
    </div>
</aside>

<!-- Main content wrapper -->
<div class="main-content" style="margin-left: 260px; min-height: 100vh;">
    <!-- Navbar will be included separately -->
    <main class="main-wrapper p-4">