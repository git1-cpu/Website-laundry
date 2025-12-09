<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan user login sebagai pelanggan
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../utils/helpers.php';

$id_mitra = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_mitra <= 0) die("Laundry tidak ditemukan.");

// Proses submit ulasan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)$_POST['rating'];
    $komentar = trim($_POST['komentar']);
    $id_user = $_SESSION['id_user'];

    if ($rating >=1 && $rating <=5 && !empty($komentar)) {
        $stmt = $conn->prepare("INSERT INTO ulasan (id_user, id_mitra, rating, komentar, tanggal) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiis", $id_user, $id_mitra, $rating, $komentar);
        $stmt->execute();
        $success = "Ulasan berhasil ditambahkan!";
    } else {
        $error = "Rating dan komentar harus diisi dengan benar.";
    }
}

// Ambil laundry info
$stmt = $conn->prepare("SELECT nama_laundry FROM mitra_laundry WHERE id_mitra = ?");
$stmt->bind_param("i", $id_mitra);
$stmt->execute();
$result = $stmt->get_result();
$laundry = $result->fetch_assoc();
if (!$laundry) die("Laundry tidak ditemukan.");

// Ambil semua ulasan laundry
$stmt2 = $conn->prepare("
    SELECT u.rating, u.komentar, u.tanggal, us.username
    FROM ulasan u
    JOIN users us ON u.id_user = us.id
    WHERE u.id_mitra = ?
    ORDER BY u.tanggal DESC
");
$stmt2->bind_param("i", $id_mitra);
$stmt2->execute();
$result2 = $stmt2->get_result();
$ulasan_list = $result2->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ulasan - <?= htmlspecialchars($laundry['nama_laundry']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #e0f2f7; font-family: 'Segoe UI', sans-serif; }
.card { background-color: #f7fbfc; border-radius: 12px; padding: 15px; margin-bottom: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
h2 { color:#05668d; margin-bottom: 20px; text-align:center; }
.rating { color:#fbc02d; font-weight:bold; }
</style>
</head>
<body>

<div class="container py-4">
    <h2>Ulasan - <?= htmlspecialchars($laundry['nama_laundry']) ?></h2>

    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card">
        <h5>Tambah Ulasan</h5>
        <form method="POST">
            <div class="mb-2">
                <label>Rating:</label>
                <select name="rating" class="form-select" required>
                    <option value="">-- Pilih Rating --</option>
                    <option value="5">5 - Sangat Baik</option>
                    <option value="4">4 - Baik</option>
                    <option value="3">3 - Cukup</option>
                    <option value="2">2 - Buruk</option>
                    <option value="1">1 - Sangat Buruk</option>
                </select>
            </div>
            <div class="mb-2">
                <label>Komentar:</label>
                <textarea name="komentar" class="form-control" rows="3" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Kirim Ulasan</button>
        </form>
    </div>

    <h4 class="mt-4">Ulasan Pelanggan</h4>
    <?php if(empty($ulasan_list)): ?>
        <div class="alert alert-warning">Belum ada ulasan.</div>
    <?php else: ?>
        <?php foreach($ulasan_list as $ulasan): ?>
            <div class="card">
                <p class="rating">Rating: <?= $ulasan['rating'] ?> / 5</p>
                <p><?= nl2br(htmlspecialchars($ulasan['komentar'])) ?></p>
                <small class="text-muted">Oleh <?= htmlspecialchars($ulasan['username']) ?>, <?= $ulasan['tanggal'] ?></small>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <a href="/laundry_kupang/php/pengunjung/detail_laundry.php" class="btn btn-secondary mt-3">Kembali ke Daftar Laundry</a>
</div>

</body>
</html>
