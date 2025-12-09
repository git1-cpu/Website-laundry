<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../utils/upload_image.php';

// Pastikan mitra sudah login
if (!isset($_SESSION['id_mitra'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id_mitra = $_SESSION['id_mitra'];

/*
 * Ambil pesan flash (jika ada) lalu hapus dari session.
 * Ini tetap mempertahankan tampilan error/success Anda tanpa mengubah struktur HTML.
 */
$error   = $_SESSION['error']   ?? "";
$success = $_SESSION['success'] ?? "";
unset($_SESSION['error'], $_SESSION['success']);

/* === PROSES FORM (POST) DENGAN PRG MINIMAL === */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Gunakan null coalescing untuk menghindari warning
    $judulPromo     = trim($_POST['judul_promo'] ?? '');
    $tipeDiskon     = $_POST['tipe_diskon'] ?? '';
    // Ambil input nilai_diskon sebagai string terlebih dahulu
    $nilaiDiskonInput = $_POST['nilai_diskon'] ?? '0'; 
    $tanggalMulai   = $_POST['tanggal_mulai'] ?? '';
    $tanggalSelesai = $_POST['tanggal_selesai'] ?? '';
    $aktif          = isset($_POST['aktif']) ? 1 : 0;

    // 🌟 PERUBAHAN UTAMA DI SINI: Membersihkan input nominal
    if ($tipeDiskon === 'nominal') {
        // Hapus "Rp", spasi, dan titik/koma pemisah ribuan
        $clean_value = str_replace(['Rp', ' ', '.', ','], '', $nilaiDiskonInput);
        $nilaiDiskon = (int)$clean_value;
    } else {
        // Jika persen, langsung konversi ke integer
        $nilaiDiskon = (int)$nilaiDiskonInput;
    }
    // 🌟 AKHIR PERUBAHAN UTAMA

    // Validasi sederhana
    if (empty($judulPromo) || empty($tipeDiskon) || $nilaiDiskon <= 0 || empty($tanggalMulai) || empty($tanggalSelesai)) {
        $_SESSION['error'] = "Semua field harus diisi dengan benar!";
        header("Location: tambah_promo.php");
        exit;
    } elseif (!in_array($tipeDiskon, ['persen','nominal'])) {
        $_SESSION['error'] = "Tipe diskon tidak valid!";
        header("Location: tambah_promo.php");
        exit;
    }

    // Upload foto (upload_image mengembalikan [true, filename] atau [false, pesan])
    list($uploadOk, $uploadResult) = upload_image('foto', __DIR__ . '/../../assets/img/promo');
    $foto = $uploadOk ? $uploadResult : null;

    if (!$uploadOk && isset($_FILES['foto']) && $_FILES['foto']['name'] !== '') {
        // Jika ada file yang dikirim tapi upload gagal -> flash error
        $_SESSION['error'] = $uploadResult;
        header("Location: tambah_promo.php");
        exit;
    }

    // Simpan ke database
    // Catatan: Tipe Diskon di database harusnya 'RUPIAH' jika di UI 'nominal', dan 'PERSEN' jika di UI 'persen'
    // Asumsi: kolom `tipe_diskon` di DB menerima 'persen' atau 'nominal'
    $tipeDiskonDB = $tipeDiskon;
    // Jika Anda ingin menyimpan 'RUPIAH' atau 'PERSEN' di DB, gunakan kode ini:
    // $tipeDiskonDB = ($tipeDiskon === 'nominal') ? 'RUPIAH' : 'PERSEN';


    $stmt = $conn->prepare("
        INSERT INTO promosi (id_mitra, judul_promo, foto, tipe_diskon, nilai_diskon, tanggal_mulai, tanggal_selesai, aktif)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("isssissi", $id_mitra, $judulPromo, $foto, $tipeDiskonDB, $nilaiDiskon, $tanggalMulai, $tanggalSelesai, $aktif);

    if ($stmt->execute()) {
        $_SESSION['success'] = "Promo berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan promo: " . $stmt->error;
    }

    // Penting: redirect agar tidak terjadi re-post ketika refresh (PRG)
    header("Location: tambah_promo.php");
    exit;
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Promo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="mx-auto p-4 bg-white rounded shadow" style="max-width: 600px;">
        <h3 class="text-center mb-3">Tambah Promo Baru</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="mb-3">
                <label class="form-label">Judul Promo</label>
                <input type="text" name="judul_promo" class="form-control" value="<?= htmlspecialchars($judulPromo ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Tipe Diskon</label>
                <select name="tipe_diskon" class="form-select" required>
                    <option value="">-- Pilih Tipe --</option>
                    <option value="persen" <?= ($tipeDiskon ?? '') === 'persen' ? 'selected' : '' ?>>Persen (%)</option>
                    <option value="nominal" <?= ($tipeDiskon ?? '') === 'nominal' ? 'selected' : '' ?>>Nominal (Rp)</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Nilai Diskon</label>
                <input type="text" name="nilai_diskon" class="form-control" value="<?= htmlspecialchars($nilaiDiskonInput ?? '0') ?>" required placeholder="Contoh: 20000 atau Rp20.000">
            </div>

            <div class="mb-3">
                <label class="form-label">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" class="form-control" value="<?= htmlspecialchars($tanggalMulai ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai" class="form-control" value="<?= htmlspecialchars($tanggalSelesai ?? '') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Foto Promo</label>
                <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png">
            </div>

            <div class="form-check mb-3">
                <input type="checkbox" name="aktif" class="form-check-input" id="aktif" <?= ($aktif ?? 1) ? 'checked' : '' ?>>
                <label class="form-check-label" for="aktif">Aktif</label>
            </div>

            <button type="submit" class="btn btn-primary w-100">Simpan Promo</button>
        </form>

        <a href="dashboard.php" class="btn btn-secondary w-100 mt-3">Kembali ke Dashboard</a>
    </div>
</div>

</body>
</html>