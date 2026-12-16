<?php
/**
 * Vulnerable App - Dashboard (Role-based redirect)
 */

require_once __DIR__ . '/../src/config/app.php';
require_once __DIR__ . '/../src/utils/helpers.php';

if (!isLoggedIn()) {
    redirect('/login.php');
}

$role = $_SESSION['role'];

// Redirect to role-specific dashboard
switch ($role) {
    case 'admin':
        redirect('/admin/index.php');
        break;
    case 'dosen':
        redirect('/dosen/index.php');
        break;
    case 'mahasiswa':
        redirect('/mahasiswa/index.php');
        break;
    default:
        redirect('/login.php');
}