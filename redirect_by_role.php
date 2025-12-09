<?php
// redirect_by_role.php

if (!isset($_SESSION)) {
    session_start();
}

if (!isset($_SESSION['role'])) {
    header("Location: login.php?error=role_not_found");
    exit;
}

$role = $_SESSION['role'];

switch ($role) {

    case 'admin':
        header("Location: ../admin/dashboard.php");
        exit;

    case 'mitra':
        header("Location: ../mitra/dashboard.php");
        exit;

    case 'pelanggan':
    header("Location: ../pengunjung/detail_laundry.php");
    exit;

    default:
        header("Location: login.php?error=unknown_role");
        exit;
}
?>
