<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// ==========================================
// CEK LOGIN MITRA
// ==========================================
if (!isset($_SESSION['id_mitra'])) {
    header("Location: ../auth/login.php");
    exit;
}

$mitra_id = $_SESSION['id_mitra'];
$message = "";
$target_dir = __DIR__ . "/../../assets/img/laundry/"; // Direktori penyimpanan file


// ==========================================
// 1. AMBIL DATA YANG SUDAH ADA
// ==========================================

// Profil Laundry
$cek = $conn->prepare("SELECT * FROM mitra_laundry WHERE id_mitra = ?");
$cek->bind_param("i", $mitra_id);
$cek->execute();
$existing = $cek->get_result()->fetch_assoc();
$data_exist = $existing ? true : false;

// Media galeri
$media_stmt = $conn->prepare("SELECT * FROM mitra_media WHERE id_mitra = ? ORDER BY created_at DESC");
$media_stmt->bind_param("i", $mitra_id);
$media_stmt->execute();
$existing_media = $media_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Pesan setelah redirect
if (isset($_GET['status'])) {
    $message = match ($_GET['status']) {
        'updated', 'inserted' => "Profil berhasil disimpan.",
        'media_saved'         => "Media galeri berhasil diunggah.",
        'error'               => "Terjadi kesalahan saat menyimpan data.",
        default               => ""
    };
}


// ==========================================
// 2. PROSES POST REQUEST
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ----- Data Profil -----
    $nama_laundry    = $_POST['nama_laundry'];
    $alamat          = $_POST['alamat_lengkap'];
    $kota            = $_POST['kota'];
    $telepon         = $_POST['no_telepon'];
    $email           = $_POST['email'];
    $deskripsi       = $_POST['deskripsi'];
    $jam             = $_POST['jam_operasional_text'];
    $harga_awal      = $_POST['harga_awal'];
    $lat             = $_POST['latitude'];
    $lng             = $_POST['longitude'];
    $status_laundry  = $_POST['Status']; // Ambil dari input Status manual

    $action_success = false;

    // ==========================================
    // LOGIC OTOMATIS: Tentukan Status Buka/Tutup (Mengabaikan input Status manual jika logic ini diaktifkan)
    // ==========================================
    // Jika Anda ingin mengaktifkan logika otomatis, hapus baris $status_laundry = $_POST['Status']; di atas
    // date_default_timezone_set('Asia/Makassar'); // Pastikan zona waktu yang tepat

    // if (preg_match('/^(\d{2})\.(\d{2})\s*-\s*(\d{2})\.(\d{2})$/', trim($jam), $matches)) {
    //     $jam_buka = strtotime($matches[1] . ':' . $matches[2]);
    //     $jam_tutup = strtotime($matches[3] . ':' . $matches[4]);
    //     $waktu_sekarang = strtotime(date('H:i'));

    //     if ($jam_tutup < $jam_buka) {
    //         if ($waktu_sekarang >= $jam_buka || $waktu_sekarang < $jam_tutup) {
    //             $status_laundry = 'buka';
    //         }
    //     } else {
    //         if ($waktu_sekarang >= $jam_buka && $waktu_sekarang < $jam_tutup) {
    //             $status_laundry = 'buka';
    //         }
    //     }
    // } 
    // Status default tetap 'tutup' jika format jam tidak valid atau di luar jam operasional.


    // ==========================================
    // A. UPLOAD FOTO UTAMA (single file)
    // ==========================================
    $foto_name = $existing['foto'] ?? NULL;

    if (!empty($_FILES['foto']['name'])) {
        $foto_name = time() . "_" . basename($_FILES['foto']['name']);
        $target = $target_dir . $foto_name;
        move_uploaded_file($_FILES['foto']['tmp_name'], $target);
    }

    // ==========================================
    // A2. UPLOAD FOTO BANNER (single file BARU)
    // ==========================================
    $banner_name = $existing['banner_path'] ?? NULL; // Ambil nama banner yang sudah ada

    if (!empty($_FILES['banner']['name'])) { // Cek apakah ada file baru di-upload dari input "banner"
        // Hapus file lama jika ada
        if ($banner_name && file_exists($target_dir . $banner_name)) {
            unlink($target_dir . $banner_name);
        }

        $banner_name = time() . "_banner_" . basename($_FILES['banner']['name']);
        $target_banner = $target_dir . $banner_name;

        // Pindahkan file baru
        if (move_uploaded_file($_FILES['banner']['tmp_name'], $target_banner)) {
            // Berhasil di-upload
        } else {
            // Jika upload gagal, berikan pesan error dan pertahankan nama file lama
            // Note: Error ini mungkin tidak ditampilkan karena langsung redirect
            $message = "Gagal mengunggah file banner."; 
            $banner_name = $existing['banner_path'] ?? NULL;
        }
    } else {
        // Jika tidak ada upload file baru, pertahankan nama file lama
        $banner_name = $existing['banner_path'] ?? NULL;
    }


    // ==========================================
    // B. INSERT / UPDATE PROFIL MITRA
    // ==========================================
    if ($data_exist) {
        // UPDATE
        $stmt = $conn->prepare("
            UPDATE mitra_laundry SET
                nama_laundry = ?, email = ?, alamat_lengkap = ?, no_telepon = ?, 
                kota = ?, deskripsi = ?, jam_operasional_text = ?, harga_awal = ?,
                latitude = ?, longitude = ?, foto = ?, Status_laundry = ?
            WHERE id_mitra = ?
        ");

        $stmt->bind_param(
            "ssssssssssssi", // 14 parameter: 12 string (data profil) + banner_path (string) + Status (string) + id_mitra (integer)
            $nama_laundry, $email, $alamat, $telepon,
            $kota, $deskripsi, $jam, $harga_awal,
            $lat, $lng, $foto_name, $status_laundry, $mitra_id
        );

        $stmt->execute();
        $redirect_status = 'updated';
        $action_success = true;

    } else {
        // INSERT
        $stmt = $conn->prepare("
            INSERT INTO mitra_laundry
            (id_mitra, nama_laundry, email, alamat_lengkap, no_telepon, kota, deskripsi, 
            jam_operasional_text, harga_awal, latitude, longitude, foto, Status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "issssssssssss", // 14 parameter: 1 integer (id_mitra) + 13 string
            $mitra_id, $nama_laundry, $email, $alamat, $telepon, $kota,
            $deskripsi, $jam, $harga_awal, $lat, $lng, $foto_name, $status_laundry
        );

        $stmt->execute();
        $redirect_status = 'inserted';
        $action_success = true;
    }


    // ==========================================
    // C. MULTI UPLOAD GAMBAR / VIDEO
    // ==========================================
    $uploaded_media = [];
    $uploaded_media_count = 0;

    $process_multi_upload = function($file_array, $tipe) use (&$uploaded_media, $target_dir) {
        if (isset($file_array) && is_array($file_array['name'])) {
            foreach ($file_array['name'] as $key => $name) {

                if ($file_array['error'][$key] === UPLOAD_ERR_OK && !empty($name)) {

                    $tmp_name = $file_array['tmp_name'][$key];
                    $ext = pathinfo($name, PATHINFO_EXTENSION);
                    $new_name = uniqid($tipe . '_') . '.' . $ext;
                    $target_file = $target_dir . $new_name;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $uploaded_media[] = ['tipe' => $tipe, 'path' => $new_name];
                    }
                }
            }
        }
    };

    // Proses Gambar
    $process_multi_upload($_FILES['foto_upload'] ?? [], 'gambar');
    // Proses Video
    $process_multi_upload($_FILES['video_upload'] ?? [], 'video');


    // Simpan ke DB
    if (!empty($uploaded_media)) {
        $stmt_media = $conn->prepare("INSERT INTO mitra_media (id_mitra, tipe_media, file_path) VALUES (?, ?, ?)");

        foreach ($uploaded_media as $file) {
            $stmt_media->bind_param("iss", $mitra_id, $file['tipe'], $file['path']);
            $stmt_media->execute();
            $uploaded_media_count++;
        }

        if ($uploaded_media_count > 0) {
            $redirect_status = 'media_saved';
        }
    }

    // Redirect
    header("Location: profil.php?status=" . $redirect_status);
    exit;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Profil Laundry Mitra</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<style>
#map { height: 300px; border-radius: 10px; }
.media-preview-box { width: 100px; height: 100px; object-fit: cover; }
</style>
</head>
<body class="bg-light">

<div class="container py-4">
    <h3>Form Laundry Mitra</h3>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card p-3 shadow-sm">

        <label class="fw-bold">Nama Laundry</label>
        <input type="text" name="nama_laundry" class="form-control mb-2"
            value="<?= htmlspecialchars($existing['nama_laundry'] ?? '') ?>" required>

        <label class="fw-bold">Email</label>
        <input type="email" name="email" class="form-control mb-2"
            value="<?= htmlspecialchars($existing['email'] ?? '') ?>" required>

        <label class="fw-bold">Alamat Lengkap</label>
        <textarea name="alamat_lengkap" class="form-control mb-2" required><?= htmlspecialchars($existing['alamat_lengkap'] ?? '') ?></textarea>

        <label class="fw-bold">Kota</label>
        <input type="text" name="kota" class="form-control mb-2"
            value="<?= htmlspecialchars($existing['kota'] ?? '') ?>" required>

        <label class="fw-bold">No Telepon</label>
        <input type="text" name="no_telepon" class="form-control mb-2"
            value="<?= htmlspecialchars($existing['no_telepon'] ?? '') ?>">

        <label class="fw-bold">Harga Awal</label>
        <input type="text" name="harga_awal" class="form-control mb-2"
            placeholder="contoh: Rp20.000/(kg, satuan, potong)"
            value="<?= htmlspecialchars($existing['harga_awal'] ?? '') ?>">

        <label class="fw-bold">Jam Operasional</label>
        <input type="text" name="jam_operasional_text" class="form-control mb-2"
            placeholder="08.00 - 22.00"
            value="<?= htmlspecialchars($existing['jam_operasional_text'] ?? '') ?>">
        
        <label class="fw-bold">Status</label>
        <select name="Status" class="form-control mb-2" required>
            <option value="buka" 
                <?= (isset($existing['Status']) && $existing['Status'] === 'buka') ? 'selected' : '' ?>>
                Buka
            </option>
    
            <option value="tutup" 
                <?= (isset($existing['Status']) && $existing['Status'] === 'tutup') ? 'selected' : '' ?>>
                Tutup
            </option>
        </select>

        <label class="fw-bold">Deskripsi Laundry</label>
        <textarea name="deskripsi" class="form-control mb-2"><?= htmlspecialchars($existing['deskripsi'] ?? '') ?></textarea>

        <hr class="my-4">


        <h5>Media dan Galeri Laundry</h5>

        <label class="fw-bold">Foto Profil Utama</label>
        <input type="file" name="foto" class="form-control mb-2">
        <?php if (!empty($existing['foto'])): ?>
            <img src="/laundry_kupang/assets/img/laundry/<?= htmlspecialchars($existing['foto']) ?>" class="media-preview-box mb-3 rounded border">
        <?php endif; ?>

        <label class="fw-bold mt-3">Galeri Gambar Tambahan</label>
        <input type="file" name="foto_upload[]" class="form-control mb-2" accept=".jpg,.jpeg,.png" multiple>

        <label class="fw-bold mt-3">Video Pendukung</label>
        <input type="file" name="video_upload[]" class="form-control mb-2" accept="video/*" multiple>

        <h6 class="mt-3">Media Galeri Tersimpan:</h6>
        <div id="media-existing-container" class="d-flex flex-wrap gap-2 mb-3">

        <?php if (empty($existing_media)): ?>
            <p class="text-muted">Belum ada media galeri tambahan.</p>
        <?php else: ?>
            <?php foreach ($existing_media as $media): 
                // Catatan: Jika Anda telah mengganti jalur di daftar_laundry.php menggunakan "../",
                // Jalur ini mungkin juga perlu disesuaikan jika akses /laundry_kupang/ tidak berfungsi.
                $file_url = "/laundry_kupang/assets/img/laundry/" . $media['file_path']; 
            ?>
                <div class="position-relative">
                    <?php if ($media['tipe_media'] === 'gambar'): ?>
                        <img src="<?= htmlspecialchars($file_url) ?>" class="media-preview-box rounded border">
                    <?php else: ?>
                        <video class="media-preview-box rounded border" controls>
                            <source src="<?= htmlspecialchars($file_url) ?>" type="video/mp4">
                        </video>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        </div>

        <hr class="my-4">


        <h5 class="mt-3">Pilih Lokasi Laundry di Peta</h5>

        <div id="map"></div>

        <div class="row mt-3">
            <div class="col">
                <label class="fw-bold">Latitude</label>
                <input type="text" id="latitude" name="latitude" class="form-control"
                    value="<?= htmlspecialchars($existing['latitude'] ?? '') ?>" required>
            </div>
            <div class="col">
                <label class="fw-bold">Longitude</label>
                <input type="text" id="longitude" name="longitude" class="form-control"
                    value="<?= htmlspecialchars($existing['longitude'] ?? '') ?>" required>
            </div>
        </div>

        <button class="btn btn-primary w-100 mt-3">Simpan Profil</button>

        <a href="../mitra/dashboard.php" class="btn btn-success mt-2 w-100">Ke Dashboard</a>
    </form>
</div>

<script>
// Default koordinat Kupang
var defaultLat = -10.1772;
var defaultLng = 123.6070;

var lat = parseFloat(document.getElementById('latitude').value) || defaultLat;
var lng = parseFloat(document.getElementById('longitude').value) || defaultLng;

var map = L.map('map').setView([lat, lng], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 })
    .addTo(map);

var marker = L.marker([lat, lng], { draggable: true }).addTo(map);

marker.on('dragend', function () {
    var latlng = marker.getLatLng();
    document.getElementById("latitude").value = latlng.lat;
    document.getElementById("longitude").value = latlng.lng;
});

map.on('click', function (e) {
    marker.setLatLng(e.latlng);
    document.getElementById("latitude").value = e.latlng.lat;
    document.getElementById("longitude").value = e.latlng.lng;
});
</script>

</body>
</html>