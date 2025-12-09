<?php
// php/admin/hapus_mitra.php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: verifikasi_mitra.php?msg=invalid_id");
    exit;
}

$id = intval($_GET['id']);

// Ambil foto dulu agar bisa dihapus dari folder
$getFoto = $conn->prepare("SELECT foto FROM mitra_laundry WHERE id_mitra = ?");
$getFoto->bind_param("i", $id);
$getFoto->execute();
$fotoResult = $getFoto->get_result();
$foto = $fotoResult->fetch_assoc()['foto'] ?? null;

// Hapus dari database
$stmt = $conn->prepare("DELETE FROM mitra_laundry WHERE id_mitra = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    // Hapus file foto jika ada
    if ($foto && file_exists(__DIR__ . "/../../assets/img/" . $foto)) {
        unlink(__DIR__ . "/../../assets/img/" . $foto);
    }

    header("Location: verifikasi_mitra.php?msg=deleted");
    exit;
} else {
    header("Location: verifikasi_mitra.php?msg=fail");
    exit;
}
