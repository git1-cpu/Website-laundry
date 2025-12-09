<?php
// php/mitra/hapus_promo.php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Pastikan mitra sudah login
if (!isset($_SESSION['id_mitra'])) { // 🚩 PERBAIKAN 1: Menggunakan $_SESSION['id_mitra']
    header('Location: ../auth/login.php');
    exit;
}

$mitra_id = $_SESSION['id_mitra']; // ID Mitra yang sedang login
$id_promosi = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// ==========================================================
// 1. PASTIKAN PROMO MILIK MITRA DAN AMBIL FOTO SEKALIGUS
// ==========================================================
$stmt = $conn->prepare("SELECT foto FROM promosi WHERE id_promosi = ? AND id_mitra = ?");
$stmt->bind_param("ii", $id_promosi, $mitra_id);
$stmt->execute();
$result = $stmt->get_result();
$promo_data = $result->fetch_assoc();
$stmt->close();

if (!$promo_data) {
    // 🚩 PERBAIKAN 2: Jika tidak ditemukan/bukan milik mitra, beri pesan & redirect
    $_SESSION['pesan'] = "danger|Promo tidak ditemukan atau Anda tidak berhak menghapusnya.";
    header('Location: dashboard.php');
    exit;
}

$foto_file = $promo_data['foto'];

// ==========================================================
// 2. HAPUS DATA DARI DATABASE (Harga dipastikan milik mitra)
// ==========================================================
$deletePromo = $conn->prepare("DELETE FROM promosi WHERE id_promosi = ? AND id_mitra = ?");
$deletePromo->bind_param("ii", $id_promosi, $mitra_id); // Hapus hanya jika milik mitra
$deletePromo->execute();
$deletePromo->close();

// ==========================================================
// 3. HAPUS FILE FOTO TERKAIT (hanya jika berhasil dihapus dari DB)
// ==========================================================
// 🚩 PERBAIKAN 3: Gunakan path yang konsisten dan hindari hapus default file
if (!empty($foto_file) && $foto_file !== 'default-promo.png') {
    // Asumsi path relatif ke folder assets/img/promo/
    $filePath = __DIR__ . "/../../assets/img/promo/" . $foto_file; 
    
    if (file_exists($filePath)) {
        unlink($filePath); 
    }
}

// ==========================================================
// 4. REDIRECT DAN BERI PESAN SUKSES
// ==========================================================
$_SESSION['pesan'] = "success|Promosi berhasil dihapus.";
header("Location: dashboard.php");
exit;
?>