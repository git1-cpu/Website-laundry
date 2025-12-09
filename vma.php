<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Cek login admin
if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

// Pastikan method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Akses tidak valid.");
}

$id_mitra    = $_POST['id_mitra'];
$status_enum = $_POST['status_enum'];

// Update status_enum
$stmt = $conn->prepare("UPDATE mitra_laundry SET status_enum=? WHERE id_mitra=?");
$stmt->bind_param("si", $status_enum, $id_mitra);

if ($stmt->execute()) {
    echo "<script>alert('Status berhasil diperbarui!'); window.location='verifikasi_mitra.php';</script>";
} else {
    echo "<script>alert('Gagal memperbarui status!'); history.back();</script>";
}
