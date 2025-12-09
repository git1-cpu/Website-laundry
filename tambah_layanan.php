<?php
// tambah_layanan.php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../utils/upload_image.php'; // Biarkan ini

// Cek login mitra
if (!isset($_SESSION['id_mitra'])) {
    header("Location: login.php");
    exit;
}
$mitra_id = $_SESSION['id_mitra'];

// Ambil pesan flash
$error  = $_SESSION['error']  ?? "";
$success = $_SESSION['success'] ?? "";
unset($_SESSION['error'], $_SESSION['success']);

// ================================================================
//                      PROSES SIMPAN DATA
// ================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama_layanan = trim($_POST['nama_layanan'] ?? '');
    $deskripsi    = trim($_POST['deskripsi'] ?? '');
    
    // 🎯 PERUBAHAN 1: Menerima Input Harga Tunggal (e.g., "25000/kg" atau "25.000/kg")
    $harga_satuan_input = trim($_POST['harga_satuan_input'] ?? '');
    $durasi_jam         = (int)($_POST['durasi_jam'] ?? 0);

    $harga = 0;
    $metode_hitung = '';

    // 🎯 PERBAIKAN: Memisahkan Harga dan Satuan menggunakan Regex yang MENDUKUNG TITIK/KOMA
    // Pola: (^([\d.,]+)) akan menangkap angka, titik, dan koma.
    if (preg_match('/^([\d.,]+)\s*\/?\s*([a-zA-Z]+)?/i', $harga_satuan_input, $matches)) {
        
        $harga_raw_number = $matches[1]; // Ambil angka mentah (misal: "20.000")
        
        // Hapus semua pemisah ribuan (titik/koma) agar "20.000" dibaca sebagai integer 20000.
        $harga = (int)preg_replace('/[.,]/', '', $harga_raw_number); 
        
        // Ambil satuan, default ke 'kg' jika kosong
        $metode_hitung = strtolower(trim($matches[2] ?? 'kg')); 
    }

    // Validasi wajib (cek apakah harga angka dan metode hitung berhasil diekstrak)
    if ($nama_layanan === '' || $harga <= 0 || $durasi_jam <= 0 || $metode_hitung === '') {
        $_SESSION['error'] = "Nama layanan, harga (format: 25000/kg atau 25.000/kg), durasi, dan metode hitung wajib diisi!";
        header("Location: tambah_layanan.php");
        exit;
    }

    // ================================================================
    //              LOGIKA UPLOAD FOTO PERTAMA SAJA
    // ================================================================

    $foto = NULL;

    if (!empty($_FILES['foto']['name'][0])) {

        // Ambil hanya file pertama sebagai foto utama
        $file = [
            'name'      => $_FILES['foto']['name'][0],
            'type'      => $_FILES['foto']['type'][0],
            'tmp_name'  => $_FILES['foto']['tmp_name'][0],
            'error'     => $_FILES['foto']['error'][0],
            'size'      => $_FILES['foto']['size'][0]
        ];

        if ($file['error'] === UPLOAD_ERR_OK) {

            $target_dir  = __DIR__ . '/../../assets/img/layanan';
            $newName     = time() . "_" . basename($file['name']);
            $target_file = $target_dir . '/' . $newName;

            if (move_uploaded_file($file['tmp_name'], $target_file)) {
                $foto = $newName; // sukses upload
            } else {
                $_SESSION['error'] = "Gagal menyimpan file gambar.";
                header("Location: tambah_layanan.php");
                exit;
            }

        } elseif ($file['error'] !== UPLOAD_ERR_NO_FILE) {
            $_SESSION['error'] = "Error upload foto. Kode error: " . $file['error'];
            header("Location: tambah_layanan.php");
            exit;
        }
    }

    // ================================================================
    //              INSERT DATA KE TABEL layanan
    // ================================================================

    $stmt = $conn->prepare("
        INSERT INTO layanan (nama_layanan, deskripsi, foto)
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param("sss", $nama_layanan, $deskripsi, $foto);

    if ($stmt->execute()) {

        $id_layanan = $conn->insert_id;
        
        // Insert ke harga_layanan
        $stmt2 = $conn->prepare("
            INSERT INTO harga_layanan 
                (id_layanan, id_mitra, metode_hitung, harga_per_satuan, durasi_jam)
            VALUES (?, ?, ?, ?, ?)
        ");
        // Menggunakan $harga (angka murni) dan $metode_hitung (string: kg/satuan/pcs)
        $stmt2->bind_param("iisii", $id_layanan, $mitra_id, $metode_hitung, $harga, $durasi_jam);
        
        if ($stmt2->execute()) {
            $_SESSION['success'] = "Layanan berhasil ditambahkan!";
        } else {
            // Jika insert ke harga_layanan gagal, hapus layanan yang sudah terlanjur masuk
            $conn->query("DELETE FROM layanan WHERE id_layanan = {$id_layanan}");
            $_SESSION['error'] = "Gagal menyimpan harga layanan: " . $stmt2->error;
        }
        
        header("Location: tambah_layanan.php");
        exit;

    } else {
        $_SESSION['error'] = "Gagal menambahkan layanan: " . $stmt->error;
        header("Location: tambah_layanan.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Layanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-5">
    <div class="mx-auto p-4 bg-white rounded shadow" style="max-width: 600px;">

        <h3 class="text-center mb-3">Tambah Layanan Baru</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="mb-3">
                <label class="form-label">Nama Layanan</label>
                <input type="text" name="nama_layanan" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Deskripsi (opsional)</label>
                <textarea name="deskripsi" class="form-control" rows="3"></textarea>
            </div>

            <div class="mb-3">
                <label class="fw-bold">Harga </label>
                <input type="text" name="harga_satuan_input" id="hargaInput" class="form-control" 
                    placeholder="Contoh: 25000/kg atau 10.000/satuan"
                    required>
                <div class="form-text">Masukkan harga (contoh: 20.000/kg).</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Durasi Pengerjaan (jam)</label>
                <input type="number" name="durasi_jam" class="form-control" min="1" value="24" required>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Foto Layanan (bisa upload lebih dari satu — foto pertama jadi foto utama)
                </label>
                <input type="file" name="foto[]" class="form-control" accept=".jpg,.jpeg,.png" multiple>
            </div>

            <button type="submit" class="btn btn-primary w-100">Simpan Layanan</button>
        </form>

        <a href="dashboard.php" class="btn btn-secondary w-100 mt-3">Kembali ke Dashboard</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>