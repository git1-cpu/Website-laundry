<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Cek login admin
if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

// Cek ID mitra
if (!isset($_GET['id'])) {
    die("ID mitra tidak ditemukan");
}

$id_mitra = $_GET['id'];

// Ambil data mitra
$stmt = $conn->prepare("SELECT nama_laundry, status_enum FROM mitra_laundry WHERE id_mitra=?");
$stmt->bind_param("i", $id_mitra);
$stmt->execute();
$mitra = $stmt->get_result()->fetch_assoc();

if (!$mitra) {
    die("Data tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pilih Status Verifikasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5" style="max-width: 500px;">
    <div class="card shadow">
        <div class="card-body">
            <h4 class="mb-3">Verifikasi Mitra</h4>

            <p><strong>Nama Laundry:</strong> <?= $mitra['nama_laundry']; ?></p>

            <form action="vma.php" method="POST">
                <input type="hidden" name="id_mitra" value="<?= $id_mitra; ?>">

                <label class="form-label">Pilih Status</label>
                <select name="status_enum" class="form-select" required>
                    <option value="approved" <?= $mitra['status_enum']=='approved'?'selected':''; ?>>Setuju</option>
                    <option value="pending"  <?= $mitra['status_enum']=='pending'?'selected':''; ?>>Tunda</option>
                    <option value="rejected" <?= $mitra['status_enum']=='rejected'?'selected':''; ?>>Tolak</option>
                </select>

                <button type="submit" class="btn btn-primary w-100 mt-3">Simpan</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
