<?php
/**
 * Secure App - Login Page
 * 
 * SECURE: CSRF token, rate limiting, generic errors, escaped outputs
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/config/csrf.php';
require_once __DIR__ . '/../src/auth/login.php';

// If already logged in, redirect
if (isLoggedIn()) {
    redirect('/dashboard.php');
}

$error = $error ?? '';
$oldUsername = e($oldUsername ?? '');
$csrfToken = csrfGetToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SIAKAD Lite (Secure)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #1e3a5f 0%, #0d1b2a 100%); min-height: 100vh; }
        .login-card { border: none; border-radius: 1rem; box-shadow: 0 0.5rem 2rem rgba(0,0,0,0.3); }
        .login-header { background: linear-gradient(135deg, #1e3a5f 0%, #2c5f8a 100%); border-radius: 1rem 1rem 0 0; }
        .form-control:focus { border-color: #3a7bc8; box-shadow: 0 0 0 0.25rem rgba(58,123,200,0.25); }
        .btn-primary { background: linear-gradient(135deg, #1e3a5f 0%, #2c5f8a 100%); border: none; }
        .btn-primary:hover { background: linear-gradient(135deg, #2c5f8a 0%, #1e3a5f 100%); }
        .security-badge { background: rgba(40, 167, 69, 0.2); border: 1px solid #28a745; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5 col-lg-4">
                <div class="card login-card">
                    <div class="card-header login-header text-white text-center py-4">
                        <i class="bi bi-mortarboard-fill fs-1 mb-2"></i>
                        <h3 class="mb-0 fw-bold">SIAKAD Lite</h3>
                        <small class="opacity-75">Sistem Informasi Akademik (Secure)</small>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-x-circle-fill me-2"></i><?= e($error) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Username</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" value="<?= $oldUsername ?>" required autofocus>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                                </div>
                            </div>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg py-2 fw-semibold">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Login
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <small class="text-muted">Demo Accounts (password: password123):</small>
                            <div class="mt-2 text-start small">
                                <div><strong>Admin:</strong> admin</div>
                                <div><strong>Dosen:</strong> dosen01, dosen02</div>
                                <div><strong>Mahasiswa:</strong> mhs001, mhs002, mhs003</div>
                            </div>
                        </div>
                        
                        <div class="mt-3 p-3 security-badge rounded text-center">
                            <small class="text-success">
                                <i class="bi bi-shield-check me-1"></i>
                                <strong>Secure Features:</strong> bcrypt, Prepared Stmt, CSRF, Rate Limit, Secure Session
                            </small>
                        </div>
                    </div>
                    <div class="card-footer text-center text-muted py-3">
                        <small>✅ Versi Aman - OWASP Top 10 Mitigated</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>