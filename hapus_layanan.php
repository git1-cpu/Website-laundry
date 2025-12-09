<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_mitra'])) {
    header('Location: ../auth/login.php');
    exit;
}

$mitra_id = $_SESSION['id_mitra'];
$id_layanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Cek apakah layanan punya harga milik mitra ini
$stmt = $conn->prepare("SELECT id_harga FROM harga_layanan WHERE id_layanan = ? AND id_mitra = ?");
$stmt->bind_param("ii", $id_layanan, $mitra_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    exit("Layanan tidak ditemukan atau belum punya harga milik Anda.");
}

// Hapus harga_layanan terkait
$delHarga = $conn->prepare("DELETE FROM harga_layanan WHERE id_layanan = ? AND id_mitra = ?");
$delHarga->bind_param("ii", $id_layanan, $mitra_id);
$delHarga->execute();

// Hapus layanan
$delLayanan = $conn->prepare("DELETE FROM layanan WHERE id_layanan = ?");
$delLayanan->bind_param("i", $id_layanan);
$delLayanan->execute();

header("Location: dashboard.php?msg=hapus_success");
exit;
