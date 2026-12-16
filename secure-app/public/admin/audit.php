<?php
/**
 * Secure App - Audit Log Viewer (Admin Only)
 */

require_once __DIR__ . '/../../src/config/app.php';
require_once __DIR__ . '/../../src/utils/helpers.php';

requireRole(ROLE_ADMIN);
$pageTitle = 'Audit Log - SIAKAD Lite (Secure)';

$logs = fetchAll("SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 100");

include __DIR__ . '/../components/sidebar.php';
include __DIR__ . '/../components/navbar.php';
include __DIR__ . '/../components/flash.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-shield-lock me-2"></i>Audit Log Keamanan</h2>
    <span class="badge bg-success">100 Aktivitas Terbaru</span>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>Waktu</th><th>User</th><th>Role</th><th>Aksi</th><th>Deskripsi</th><th>IP Address</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada catatan audit log.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr>
                                <td class="text-nowrap small"><?= e($l['created_at']) ?></td>
                                <td><code><?= e($l['username'] ?? 'guest') ?></code></td>
                                <td><?= e($l['role'] ?? '-') ?></td>
                                <td><span class="badge bg-primary"><?= e($l['action']) ?></span></td>
                                <td class="small"><?= e($l['description'] ?? '-') ?></td>
                                <td><code><?= e($l['ip_address'] ?? '-') ?></code></td>
                                <td>
                                    <?= $l['status'] === 'success'
                                        ? '<span class="badge bg-success">SUCCESS</span>'
                                        : '<span class="badge bg-danger">FAILED</span>' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../components/sidebar_end.php'; ?>
