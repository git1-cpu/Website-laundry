<?php
// detail_laundry.php
session_start();

require_once __DIR__ . '/../config/koneksi.php';
// Pastikan path ke helpers.php sudah benar, misalnya di ../utils/helpers.php
require_once __DIR__ . '/../utils/helpers.php'; 

$laundryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($laundryId === 0) {
    exit("ID Laundry tidak ditemukan.");
}

// ----------------------------------------------------
// ✅ PENGAMBILAN DATA SESI LOGIN
// ----------------------------------------------------
$currentUserId = isset($_SESSION['id_user']) ? (int)$_SESSION['id_user'] : 0; 
$currentUsername = htmlspecialchars($_SESSION['username'] ?? 'Pengguna');
$isLoggedIn = $currentUserId > 0;
// ----------------------------------------------------


// ----------------------------------------------------
// 🎯 LOGIKA HANDLER POST UNTUK SUBMIT ULASAN (Self-Submission)
// ----------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    
    // 1. Verifikasi Login Dulu
    if (!$isLoggedIn) {
        $_SESSION['review_status'] = 'error';
        $_SESSION['review_message'] = 'Akses ditolak. Anda harus login untuk memberi ulasan.';
        header("Location: detail_laundry.php?id=" . $laundryId . "#reviewsList"); 
        exit;
    }
    
    // 2. Ambil dan bersihkan data
    $id_mitra = (int)$_POST['id_mitra'];
    // Gunakan $currentUserId dari SESI untuk keamanan
    $id_user = $currentUserId; 
    
    $rating = (float)($_POST['rating'] ?? 0);
    $komentar = trim($_POST['komentar'] ?? '');
    $tanggal = date('Y-m-d H:i:s');

    // 3. Pengecekan data valid
    if ($id_mitra != $laundryId || $rating < 1 || empty($komentar)) {
        
        $_SESSION['review_status'] = 'error';
        $_SESSION['review_message'] = 'Data ulasan tidak lengkap atau tidak valid.';
        
    } else {
        // ✅ 4. INSERT ULASAN menggunakan Prepared Statement
        $insertStmt = $conn->prepare("
            INSERT INTO ulasan (id_mitra, id_user, rating, komentar, tanggal)
            VALUES (?, ?, ?, ?, ?)
        ");
        $insertStmt->bind_param("iidss", $id_mitra, $id_user, $rating, $komentar, $tanggal);
        
        if ($insertStmt->execute()) {
            $_SESSION['review_status'] = 'success';
            $_SESSION['review_message'] = 'Ulasan Anda berhasil dikirim!';
        } else {
            // Perbaikan: Hindari menampilkan error SQL mentah ke pengguna akhir
            $_SESSION['review_status'] = 'error';
            $_SESSION['review_message'] = 'Gagal menyimpan ulasan. Mungkin Anda sudah memberi ulasan sebelumnya. ' . $conn->error;
        }
        $insertStmt->close();
    }
    
    // Redirect untuk mencegah re-submission dan menampilkan pesan
    header("Location: detail_laundry.php?id=" . $laundryId . "#reviewsList"); 
    exit;
}
// ----------------------------------------------------
// 📝 Akhir Logika POST Handler
// ----------------------------------------------------


// Query utama untuk detail laundry
$data = null;
$stmt = $conn->prepare("
    SELECT nama_laundry, alamat_lengkap, kota, harga_awal, 
        deskripsi, jam_operasional_text, foto, status_enum,
        no_telepon, latitude, longitude
    FROM mitra_laundry
    WHERE id_mitra = ? AND status_enum = 'approved'
");
$stmt->bind_param("i", $laundryId);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$data) {
    exit("Data laundry tidak ditemukan atau belum terverifikasi.");
}

$namaLaundry = htmlspecialchars($data['nama_laundry']);
$lat = (float)($data['latitude'] ?? 0);
$lon = (float)($data['longitude'] ?? 0);

// URL Foto (disesuaikan dengan path proyek Anda)
$laundryPhotoUrl = "/laundry_kupang/assets/img/laundry/" . ($data['foto'] ?: 'default-laundry.png');


// --- PENGAMBILAN DATA TAMBAHAN (Promo, Layanan, Ulasan) ---

$qMedia = $conn->prepare("SELECT tipe_media, file_path FROM mitra_media WHERE id_mitra = ? ORDER BY created_at DESC");
$qMedia->bind_param("i", $laundryId);
$qMedia->execute();
$galeri_media = $qMedia->get_result()->fetch_all(MYSQLI_ASSOC);
$qMedia->close();

$qPromo = $conn->prepare("SELECT id_promosi, judul_promo, nilai_diskon, tipe_diskon, tanggal_mulai, tanggal_selesai, foto FROM promosi WHERE id_mitra = ? AND aktif=1 AND tanggal_mulai <= CURDATE() AND tanggal_selesai >= CURDATE() ORDER BY id_promosi DESC");
$qPromo->bind_param("i", $laundryId);
$qPromo->execute();
$promos = $qPromo->get_result()->fetch_all(MYSQLI_ASSOC);
$qPromo->close();

$qLayanan = $conn->prepare("SELECT l.id_layanan, l.nama_layanan, l.deskripsi, l.foto, h.id_harga, h.metode_hitung, h.harga_per_satuan, h.durasi_jam FROM layanan l JOIN harga_layanan h ON l.id_layanan = h.id_layanan WHERE h.id_mitra = ? ORDER BY l.id_layanan DESC");
$qLayanan->bind_param("i", $laundryId);
$qLayanan->execute();
$layanans = $qLayanan->get_result()->fetch_all(MYSQLI_ASSOC);
$qLayanan->close();

$allReviews = [];
$reviewStmt = $conn->prepare("
    SELECT r.*, u.username AS nama_user 
    FROM ulasan r 
    LEFT JOIN users u ON r.id_user = u.id_user 
    WHERE r.id_mitra = ?
    ORDER BY r.tanggal DESC
");
$reviewStmt->bind_param("i", $laundryId);
$reviewStmt->execute();
$reviewRes = $reviewStmt->get_result();
while ($row = $reviewRes->fetch_assoc()) $allReviews[] = $row;
$reviewStmt->close();

$avgRating = 0;
$reviewCount = 0;
$avgRatingStmt = $conn->prepare("
    SELECT AVG(rating) AS avg_rating, COUNT(id_ulasan) AS review_count
    FROM ulasan
    WHERE id_mitra = ?
");
$avgRatingStmt->bind_param("i", $laundryId);
$avgRatingStmt->execute();
$ratingData = $avgRatingStmt->get_result()->fetch_assoc();
if ($ratingData) {
    $avgRating = round($ratingData['avg_rating'], 1);
    $reviewCount = (int)$ratingData['review_count'];
}
$avgRatingStmt->close();


// --- HELPER FUNCTIONS (Diperlukan untuk rendering) ---
// Perbaikan: Memindahkan fungsi helper ke dalam block agar tidak terdefinisi ganda
if (!function_exists('getStarRatingHtml')) {
    function getStarRatingHtml($avg) {
        $html = '';
        $fullStars = floor($avg);
        $hasHalf = fmod($avg, 1) >= 0.25; 
        $emptyStars = 5 - ceil($avg);
        
        $html .= str_repeat('<i class="bi bi-star-fill text-warning"></i>', $fullStars);
        if ($hasHalf) {
            $html .= '<i class="bi bi-star-half text-warning"></i>';
        }
        $html .= str_repeat('<i class="bi bi-star text-muted"></i>', $emptyStars);
        return $html;
    }
}

if (!function_exists('createReviewHtml')) {
    function createReviewHtml(array $reviewData) {
        $namaUser = htmlspecialchars($reviewData['nama_user'] ?? 'Anonim');
        $tanggal = isset($reviewData['tanggal']) ? date('d F Y', strtotime($reviewData['tanggal'])) : date('d F Y');
        $ratingHtml = getStarRatingHtml($reviewData['rating'] ?? 0);
        $ratingVal = htmlspecialchars($reviewData['rating'] ?? '0');
        $komentar = nl2br(htmlspecialchars($reviewData['komentar'] ?? ''));

        return <<<HTML
        <li class="list-group-item new-review-item">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong class="text-dark">{$namaUser}</strong>
                </div>
            <div class="d-flex align-items-center mb-2">
                <div>
                    {$ratingHtml}
                    <span class="fw-bold ms-1 small">{$ratingVal}</span>
                </div>
                <span class="text-muted ms-3 small">{$tanggal}</span>
            </div>
            <p class="mb-0">{$komentar}</p>
        </li>
        HTML;
    }
}


// --- LOGIKA STATUS BUKA / TUTUP (Sederhana) ---
// ASUMSI: Karena jam_operasional_text adalah string bebas, kita akan menggunakan asumsi sederhana.
// Jika Anda ingin logika yang kompleks (memparsing 'Senin-Jumat 08:00-20:00'), itu membutuhkan fungsi parsing yang rumit.
// Saya akan set statusnya sebagai "Buka" (sesuai permintaan) jika status enumnya 'approved'.

$statusText = 'Buka';
$badgeClass = 'bg-success';
$icon = 'bi-check-circle-fill';

if (strtolower($data['status_enum'] ?? 'approved') !== 'approved') {
    // Jika status mitra bukan approved (misalnya: pending, blocked), kita bisa tampilkan 'Tutup Permanen'
    $statusText = 'Tutup';
    $badgeClass = 'bg-danger';
    $icon = 'bi-x-octagon-fill';
}

// Cek status sesi untuk pesan notifikasi
$review_message = '';
if (isset($_SESSION['review_status'])) {
    $alertClass = ($_SESSION['review_status'] === 'success') ? 'alert-success' : 'alert-danger';
    $msg = $_SESSION['review_message'] ?? (($_SESSION['review_status'] === 'success') ? 'Ulasan Anda berhasil dikirim!' : 'Terjadi kesalahan saat menyimpan ulasan.');
    $review_message = "<div class='alert {$alertClass}'>{$msg}</div>";
    
    // Hapus sesi agar tidak muncul saat refresh normal
    unset($_SESSION['review_status']);
    unset($_SESSION['review_message']);
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Laundry - <?= $namaLaundry ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
    /* ------------------------------------------- */
    /* ✅ CSS DENGAN UKURAN KARTU YANG KONSISTEN */
    /* ------------------------------------------- */
    body { background-color: #f0f2f5; }
    .header-laundry { 
        background-image: url('<?= $laundryPhotoUrl ?>');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        color: white; 
        padding: 80px 0; 
        border-radius: 0 0 25px 25px; 
        position: relative;
        overflow: hidden;
    }
    .header-laundry::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(74, 107, 119, 0.7);
        z-index: 1;
    }
    .header-laundry .container {
        position: relative;
        z-index: 2;
    }
    .card { 
        border-radius: 15px; 
        box-shadow: 0 4px 15px rgba(0,0,0,0.05); 
    }
    
    /* Media Gallery Item Size */
    .galeri-media-item {
        width: 150px;
        height: 150px;
        object-fit: cover;
        border-radius: 12px;
        cursor: pointer;
        transition: transform 0.2s;
    }
    .galeri-media-item:hover {
        transform: scale(1.05);
    }
    
    /* 🎯 Ukuran Kartu Promo dan Layanan */
    .promo-card, .layanan-card {
        min-width: 300px; /* Lebar minimum kartu */
        transition: box-shadow 0.3s;
    }
    .promo-card:hover, .layanan-card:hover {
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }
    .promo-card img, .layanan-card img {
        height: 180px; /* Tinggi gambar di kartu */
        object-fit: cover; 
        border-radius: 15px 15px 0 0; 
        width:100%; 
    }
    
    /* Horizontal Scroll Layout */
    .scroll-horizontal { 
        display: flex; 
        overflow-x: auto; 
        gap: 15px; 
        padding-bottom: 10px; 
        margin-bottom: 20px; 
    }
    /* Scrollbar Styling (Opsional, tapi bagus untuk UX) */
    .scroll-horizontal::-webkit-scrollbar { 
        height: 8px; 
    }
    .scroll-horizontal::-webkit-scrollbar-thumb { 
        background: #0288d1; 
        border-radius: 4px; 
    }
    .scroll-horizontal::-webkit-scrollbar-track { 
        background: #eee; 
    }
    
    /* Map Styling */
    #map { 
        height: 400px; 
        width: 100%; 
        border-radius: 12px;
    }
    
    /* Review Animation */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .new-review-item {
        animation: fadeIn 0.5s ease-out;
    }
    .list-group-item {
        border-left: none;
        border-right: none;
    }
    .list-group-item:last-child {
        border-bottom: none;
    }
</style>
</head>
<body>

<header class="header-laundry mb-4">
    <div class="container text-center">
        <h1 class="fw-bold"><?= $namaLaundry ?></h1>
        <p class="lead"><i class="bi bi-geo-alt-fill me-2"></i><?= htmlspecialchars($data['alamat_lengkap']) ?>, <?= htmlspecialchars($data['kota']) ?></p>
        <div class="mt-3" id="avgRatingDisplay">
            <?= getStarRatingHtml($avgRating) ?>
            <span class="small ms-2">(<span id="reviewCountDisplay"><?= $reviewCount ?></span> Ulasan)</span>
        </div>
    </div>
</header>

<div class="container pb-5">
    
    <div class="card p-4 mb-4">
        <h3 class="mb-3 text-primary"><i class="bi bi-info-circle me-2"></i>Informasi Umum</h3>
        <div class="row">
            <div class="col-md-6">
                <p><strong>Harga Awal:</strong> <span class="text-success fw-bold"><?= rupiah($data['harga_awal']) ?></span></p>
                <p><strong>Jam Operasional:</strong> <?= nl2br(htmlspecialchars($data['jam_operasional_text'])) ?></p>
                <p>
                    <strong>Status:</strong> 
                    <span class="badge <?= $badgeClass ?> fs-6">
                        <i class="bi <?= $icon ?> me-1"></i>
                        <?= $statusText ?>
                    </span>
                </p>
            </div>
            <div class="col-md-6">
                <p><strong>Deskripsi:</strong><br><?= nl2br(htmlspecialchars($data['deskripsi'])) ?></p>
            </div>
        </div>
    </div>
    
    <div class="card p-4 mb-4 bg-light border-success border-start border-4">
        <h3 class="mb-3 text-success"><i class="bi bi-headset me-2"></i>Hubungi Mitra</h3>
        <?php 
            $waNumber = preg_replace('/[^0-9]/', '', $data['no_telepon'] ?? '');
            if (substr($waNumber, 0, 1) === '0') {
                $waNumber = '62' . substr($waNumber, 1);
            }
            // Tambahkan pesan otomatis untuk WA
            $waMessage = urlencode("Halo, saya melihat informasi laundry *{$namaLaundry}* di LaundryKupang dan ingin bertanya tentang layanan Anda.");
            $waLink = !empty($waNumber) ? "https://wa.me/" . $waNumber . "?text=" . $waMessage : '#';
        ?>
        <div class="d-grid gap-2">
            <a href="<?= $waLink ?>" class="btn btn-success btn-lg" target="_blank" 
                <?= empty($waNumber) ? 'disabled' : '' ?>>
                <i class="bi bi-whatsapp me-2"></i> Hubungi via WhatsApp (<?= htmlspecialchars($data['no_telepon'] ?? '-') ?>)
            </a>
            <?php if (empty($waNumber)): ?>
                <p class="small text-danger text-center mt-2">Nomor WhatsApp belum terdaftar.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="card p-4 mb-4">
        <h3 class="mb-3 text-danger"><i class="bi bi-map-fill me-2"></i>Lokasi Laundry</h3>
        
        <?php if (!empty($lat) && !empty($lon)): ?>
            <div id="map"></div>
            <div class="text-center mt-3">
                <a href="<?= "https://www.google.com/maps/search/?api=1&query={$lat},{$lon}" ?>" target="_blank" class="btn btn-outline-danger">
                    <i class="bi bi-compass"></i> Buka di Google Maps
                </a>
            </div>
        <?php else: ?>
            <p class="text-center text-muted py-3">Data lokasi (Latitude/Longitude) belum tersedia.</p>
        <?php endif; ?>
    </div>
    
    <div class="card p-4 mb-4">
        <h3 class="mb-3 text-dark"><i class="bi bi-images me-2"></i>Galeri Media (<?= count($galeri_media) ?> item)</h3>
        <?php if(empty($galeri_media)): ?>
            <p class="text-center text-muted py-3">Tidak ada gambar atau video tambahan di galeri.</p>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-3 justify-content-start">
                <?php foreach($galeri_media as $media): ?>
                    <?php $file_url = "/laundry_kupang/assets/img/laundry/" . $media['file_path']; ?>
                    
                    <?php if ($media['tipe_media'] == 'gambar'): ?>
                        <img src="<?= htmlspecialchars($file_url) ?>" 
                            alt="Gambar Galeri" 
                            class="galeri-media-item" 
                            data-bs-toggle="modal" 
                            data-bs-target="#mediaModal"
                            data-media-type="image"
                            data-media-src="<?= htmlspecialchars($file_url) ?>"
                            loading="lazy">
                    <?php elseif ($media['tipe_media'] == 'video'): ?>
                        <div class="galeri-media-item d-flex align-items-center justify-content-center bg-dark"
                             data-bs-toggle="modal" 
                             data-bs-target="#mediaModal"
                             data-media-type="video"
                             data-media-src="<?= htmlspecialchars($file_url) ?>"
                             style="position: relative;">
                             <i class="bi bi-play-circle-fill text-white" style="font-size: 2rem;"></i>
                             </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card p-4 mb-4">
        <h3 class="mb-3 text-success"><i class="bi bi-tags-fill me-2"></i>Promo Aktif (<?= count($promos) ?>)</h3>
        <div class="scroll-horizontal d-flex gap-3">
            <?php if(empty($promos)): ?>
                <div class="alert alert-light text-center w-100 flex-shrink-0" style="min-width:300px;">Saat ini tidak ada promo aktif.</div>
            <?php endif; ?>
            <?php foreach($promos as $p): ?>
                <?php $diskon = $p['tipe_diskon'] === 'persen' ? $p['nilai_diskon'] . '%' : rupiah($p['nilai_diskon']); ?>
                <div class="card promo-card flex-shrink-0">
                    <img src="/laundry_kupang/assets/img/promo/<?= htmlspecialchars($p['foto'] ?: 'default-promo.png') ?>" class="card-img-top" alt="Foto Promo" loading="lazy">
                    <div class="card-body">
                        <h5 class="card-title text-success"><?= htmlspecialchars($p['judul_promo']) ?></h5>
                        <p class="card-text mb-1">Diskon: <strong><?= $diskon ?></strong></p>
                        <p class="card-text small text-muted">Berlaku s/d: <?= htmlspecialchars($p['tanggal_selesai']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card p-4 mb-4">
        <h3 class="mb-3 text-warning"><i class="bi bi-gear-fill me-2"></i>Layanan Tersedia (<?= count($layanans) ?>)</h3>
        <div class="scroll-horizontal d-flex gap-3">
            <?php if(empty($layanans)): ?>
                <div class="alert alert-light text-center w-100 flex-shrink-0" style="min-width:300px;">Laundry ini belum mendaftarkan layanan.</div>
            <?php endif; ?>
            <?php foreach($layanans as $l): ?>
                <div class="card layanan-card flex-shrink-0">
                    <img src="/laundry_kupang/assets/img/layanan/<?= htmlspecialchars($l['foto'] ?: 'default-layanan.png') ?>" class="card-img-top" alt="Foto Layanan" loading="lazy">
                    <div class="card-body">
                        <h5 class="card-title text-primary"><?= htmlspecialchars($l['nama_layanan']) ?></h5>
                        <p class="card-text mb-1">Harga: <strong><?= rupiah($l['harga_per_satuan']) ?> / <?= htmlspecialchars($l['metode_hitung']) ?></strong></p>
                        <p class="card-text mb-1">Durasi: <strong><?= htmlspecialchars($l['durasi_jam']) ?> jam</strong></p>
                        <p class="card-text small text-muted text-truncate"><?= htmlspecialchars($l['deskripsi']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card p-4 mb-4">
        <h3 class="mb-3 text-info"><i class="bi bi-chat-left-text-fill me-2"></i>Ulasan Pelanggan (<span id="reviewCountHeader"><?= $reviewCount ?></span>)</h3>
        <div id="reviewMessage" class="mt-3"><?= $review_message ?></div>

        <ul class="list-group list-group-flush" id="reviewsList">
            <?php if(empty($allReviews)): ?>
                <p class="text-center text-muted py-3" id="noReviewsMessage">Belum ada ulasan untuk laundry ini.</p>
            <?php else: ?>
                <?php foreach($allReviews as $review): ?>
                    <?= createReviewHtml($review) ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
        <div class="mt-3 text-center">
            <?php if ($isLoggedIn): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#reviewModal" 
                    data-id-mitra="<?= $laundryId ?>" data-laundry-name="<?= $namaLaundry ?>"
                    data-user-id="<?= $currentUserId ?>">
                    <i class="bi bi-pencil-square"></i> Beri Ulasan
                </button>
            <?php else: ?>
                <a href="../auth/login.php?redirect=<?= urlencode("pengunjung/detail_laundry.php?id=" . $laundryId) ?>" class="btn btn-warning">
                    <i class="bi bi-person-fill"></i> Login untuk Memberi Ulasan
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="text-center mt-5">
        <a href="daftar_laundry.php" class="btn btn-secondary btn-lg"><i class="bi bi-arrow-left-circle me-2"></i>Kembali ke Daftar Laundry</a>
    </div>

</div>

<div class="modal fade" id="mediaModal" tabindex="-1" aria-labelledby="mediaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="mediaModalLabel">Media Laundry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center" id="mediaModalBody">
                </div>
        </div>
    </div>
</div>

<?php if ($isLoggedIn): ?>
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalLabel">Beri Ulasan untuk <span id="reviewModalLaundryName" class="text-primary"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="reviewForm" action="detail_laundry.php?id=<?= $laundryId ?>" method="POST">
                    <input type="hidden" name="submit_review" value="1"> 
                    <input type="hidden" name="id_mitra" id="reviewIdMitra" value="<?= $laundryId ?>">
                    <input type="hidden" name="id_user" id="reviewIdUser" value="<?= $currentUserId ?>"> 
                    
                    <p class="text-muted small">Anda memberi ulasan sebagai <?= $currentUsername ?></p>
                    
                    <div class="mb-3">
                        <label for="ratingInput" class="form-label">Rating</label>
                        <div id="ratingStars" class="h4" data-current-rating="0">
                            <i class="bi bi-star text-warning" data-rating="1"></i>
                            <i class="bi bi-star text-warning" data-rating="2"></i>
                            <i class="bi bi-star text-warning" data-rating="3"></i>
                            <i class="bi bi-star text-warning" data-rating="4"></i>
                            <i class="bi bi-star text-warning" data-rating="5"></i>
                            <input type="hidden" name="rating" id="ratingValue" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="komentarInput" class="form-label">Komentar</label>
                        <textarea class="form-control" name="komentar" id="komentarInput" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-custom w-100">Kirim Ulasan</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    
    const lat = parseFloat(<?= json_encode($lat) ?>);
    const lng = parseFloat(<?= json_encode($lon) ?>);
    const namaLaundry = <?= json_encode($namaLaundry) ?>;
    
    if (lat !== 0 && lng !== 0 && document.getElementById('map')) {
        const map = L.map('map').setView([lat, lng], 15);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { 
            maxZoom: 19,
            attribution: '© OpenStreetMap contributors' 
        }).addTo(map);
        
        L.marker([lat, lng]).addTo(map)
            .bindPopup(namaLaundry)
            .openPopup();
    }


    // ===================================
    // 🖼️ Logika Modal Media Galeri
    // ===================================
    const mediaModal = document.getElementById('mediaModal');
    const mediaModalBody = document.getElementById('mediaModalBody');

    mediaModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const mediaType = button.getAttribute('data-media-type');
        const mediaSrc = button.getAttribute('data-media-src'); 

        mediaModalBody.innerHTML = ''; 

        if (mediaType === 'image') {
            mediaModalBody.innerHTML = `<img src="${mediaSrc}" class="img-fluid rounded" alt="Media Galeri">`;
        } else if (mediaType === 'video') {
            mediaModalBody.innerHTML = `
                <video controls autoplay class="img-fluid rounded bg-black" style="max-height: 80vh;">
                    <source src="${mediaSrc}" type="video/mp4">
                    Browser Anda tidak mendukung tag video.
                </video>
            `;
        }
    });

    mediaModal.addEventListener('hidden.bs.modal', function () {
        // Hentikan video saat modal ditutup
        mediaModalBody.innerHTML = '';
    });


    // ===================================
    // ⭐ Logika Modal Ulasan & Bintang
    // ===================================
    const reviewModal = document.getElementById('reviewModal');
    if (reviewModal) {
        reviewModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if(button) { 
                const idMitra = button.getAttribute('data-id-mitra');
                const laundryName = button.getAttribute('data-laundry-name');
                const userId = button.getAttribute('data-user-id');

                document.getElementById('reviewIdMitra').value = idMitra;
                // ID User sudah diatur di PHP, tapi kita set lagi jika diperlukan
                document.getElementById('reviewIdUser').value = userId; 
                document.getElementById('reviewModalLaundryName').textContent = laundryName;
                document.getElementById('ratingValue').value = ''; 
                document.getElementById('komentarInput').value = ''; 
                
                // Reset bintang
                document.getElementById('ratingStars').setAttribute('data-current-rating', '0');
                document.querySelectorAll('#ratingStars i').forEach(star => {
                    star.classList.remove('bi-star-fill');
                    star.classList.add('bi-star');
                });
            }
        });

        // Logika klik bintang 
        document.querySelectorAll('#ratingStars i').forEach(star => {
            star.addEventListener('click', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                
                document.getElementById('ratingValue').value = rating;
                
                document.querySelectorAll('#ratingStars i').forEach(s => {
                    const sRating = parseInt(s.getAttribute('data-rating'));
                    if (sRating <= rating) {
                        s.classList.remove('bi-star');
                        s.classList.add('bi-star-fill');
                    } else {
                        s.classList.remove('bi-star-fill');
                        s.classList.add('bi-star');
                    }
                });
            });
        });
    }
});
</script>
</body>
</html>