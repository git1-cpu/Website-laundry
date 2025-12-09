<?php
// php/admin/detail_laporan.php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Pastikan admin sudah login
if (!isset($_SESSION['id_admin'])) {
    header("Location: login_admin.php");
    exit;
}

// 1. Ambil ID Laporan dari URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // Redirect kembali ke dashboard jika ID tidak valid
    header("Location: dashboard.php");
    exit;
}

$id_laporan = $_GET['id'];
$status_update_msg = '';

// 2. Tandai Pesan Sebagai 'Sudah Dibaca' (Update Status)
// Gunakan Prepared Statement untuk keamanan
$stmt_update = $conn->prepare("UPDATE pesan_kontak SET status_baca = 'sudah' WHERE id = ? AND status_baca = 'belum'");
if ($stmt_update) {
    $stmt_update->bind_param("i", $id_laporan);
    $stmt_update->execute();
    
    // Cek apakah ada baris yang diubah (pesan sebelumnya 'belum')
    if ($stmt_update->affected_rows > 0) {
        $status_update_msg = '<div class="alert alert-success mt-3"><i class="bi bi-check-circle-fill"></i> Status pesan telah diperbarui menjadi "Sudah Dibaca".</div>';
    }
    $stmt_update->close();
}


// 3. Ambil Data Detail Laporan
$stmt_select = $conn->prepare("SELECT * FROM pesan_kontak WHERE id = ?");
if ($stmt_select) {
    $stmt_select->bind_param("i", $id_laporan);
    $stmt_select->execute();
    $result = $stmt_select->get_result();
    $laporan = $result->fetch_assoc();
    $stmt_select->close();
} else {
    // Handle error jika query gagal
    die("Gagal menyiapkan query: " . $conn->error);
}

// Cek apakah laporan ditemukan
if (!$laporan) {
    header("Location: dashboard.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Detail Laporan #<?= $laporan['id'] ?> - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

<style>
body { background: #5a2eecdb; }
.card-detail { border-radius: 15px; }
.btn-logout-custom { 
    background-color: #f8d7da; 
    color: #842029;
    border-color: #f5c2c7;
}
</style>
</head>

<body>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
           <h2 class="mb-0 text-white"><i class="bi bi-envelope-open-fill"></i> Detail Laporan Kontak</h2>
           <a href="dashboard.php" class="btn btn-secondary btn-sm"><i class="bi bi-arrow-left"></i> Ke Dashboard</a>
    </div>

    <?= $status_update_msg ?>

    <div class="card card-detail shadow">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Subjek: <?= htmlspecialchars($laporan['subjek']) ?></h4>
        </div>
        
        <div class="card-body">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <p class="mb-1"><strong><i class="bi bi-person-fill"></i> Nama Pengirim:</strong></p>
                    <p class="ms-3"><?= htmlspecialchars($laporan['nama']) ?></p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong><i class="bi bi-envelope-check-fill"></i> Email:</strong></p>
                    <p class="ms-3"><a href="mailto:<?= htmlspecialchars($laporan['email']) ?>"><?= htmlspecialchars($laporan['email']) ?></a></p>
                </div>
            </div>

            <p class="mb-1"><strong><i class="bi bi-clock-fill"></i> Waktu Kirim:</strong></p>
            <p class="ms-3"><?= date('d F Y, H:i:s', strtotime($laporan['tanggal_kirim'])) ?></p>

            <hr>

            <p class="mb-2"><strong><i class="bi bi-chat-right-text-fill"></i> Isi Pesan:</strong></p>
            <div class="alert alert-light border p-3">
                <?= nl2br(htmlspecialchars($laporan['pesan'])) ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4">
                <div>
                    <strong>Status Saat Ini:</strong>
                    <?php if ($laporan['status_baca'] == 'sudah'): ?>
                        <span class="badge bg-success ms-2"><i class="bi bi-check-all"></i> Sudah Dibaca</span>
                    <?php else: ?>
                        <span class="badge bg-danger ms-2"><i class="bi bi-exclamation-octagon-fill"></i> Belum Dibaca</span>
                    <?php endif; ?>
                </div>

                <?php
                    $subjek_balasan = 'RE: ' . $laporan['subjek'];
                    $mailto_link = "mailto:" . htmlspecialchars($laporan['email']) . "?subject=" . urlencode($subjek_balasan);
                ?>
                <a href="<?= $mailto_link ?>" class="btn btn-primary">
                    <i class="bi bi-reply-fill"></i> Balas Email
                </a>
            </div>
            
        </div>
    </div>
    
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>