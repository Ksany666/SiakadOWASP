<?php
/**
 * Secure App - Dashboard (Role-based redirect)
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/utils/helpers.php';

requireAuth();

$role = $_SESSION['role'];

// Redirect to role-specific dashboard
switch ($role) {
    case ROLE_ADMIN:
        redirect('/admin/index.php');
        break;
    case ROLE_DOSEN:
        redirect('/dosen/index.php');
        break;
    case ROLE_MAHASISWA:
        redirect('/mahasiswa/index.php');
        break;
    default:
        redirect('/login.php');
}