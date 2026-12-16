<?php
/**
 * Vulnerable App - Flash Message Component
 * 
 * INSECURE: Direct output of message without escaping
 */

$flash = getFlash();
if ($flash):
    $type = $flash['type'];
    $message = $flash['message']; // VULNERABLE: No escaping
    
    $alertClass = match($type) {
        'success' => 'alert-success',
        'danger' => 'alert-danger',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
        default => 'alert-secondary',
    };
?>
<div class="flash-container position-fixed top-0 end-0 p-3" style="z-index: 1050;">
    <div class="alert <?= $alertClass ?> alert-dismissible fade show shadow" role="alert">
        <div class="d-flex align-items-center">
            <div class="me-2">
                <?php 
                $icon = match($type) {
                    'success' => 'bi-check-circle-fill',
                    'danger' => 'bi-x-circle-fill',
                    'warning' => 'bi-exclamation-triangle-fill',
                    'info' => 'bi-info-circle-fill',
                    default => 'bi-bell-fill',
                };
                ?>
                <i class="bi <?= $icon ?> fs-5"></i>
            </div>
            <div class="flex-grow-1"><?= $message ?></div> <!-- VULNERABLE: Direct output -->
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    </div>
</div>

<script>
// Auto-dismiss after 5 seconds
setTimeout(() => {
    const alerts = document.querySelectorAll('.flash-container .alert');
    alerts.forEach(alert => {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>
<?php endif; ?>