<?php
// file: daftar_laundry.php

// 1. PENGATURAN ZONA WAKTU (WITA - Asia/Makassar)
date_default_timezone_set('Asia/Makassar'); 

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../utils/helpers.php'; 

// Mendapatkan kata kunci pencarian dari URL
$searchQuery = $_GET['search'] ?? '';
$searchParam = '%' . $searchQuery . '%';

// --- BAGIAN FUNGSI HELPER YANG DIBUTUHKAN ---

if (!function_exists('rupiah')) {
    function rupiah($amount) { return 'Rp ' . number_format($amount, 0, ',', '.'); }
}

/**
 * Fungsi untuk menampilkan badge status berdasarkan kolom status_laundry (buka/tutup)
 * dan status_enum (approved/pending).
 */
function statusBadgeDatabase($statusApproval, $statusLaundry) {
    if ($statusApproval === 'approved' || $statusApproval === 'verified') {
        if ($statusLaundry === 'buka') {
            return '<span class="badge bg-success">BUKA</span>';
        } else {
            return '<span class="badge bg-danger">TUTUP</span>';
        }
    }
    if ($statusApproval === 'pending') {
        return '<span class="badge bg-warning text-dark">Pending</span>';
    }
    return '<span class="badge bg-secondary">Offline</span>';
}

function getStarRatingHtml($avg) {
    $html = '';
    $fullStars = floor($avg);
    $hasHalf = fmod($avg, 1) > 0;
    $emptyStars = 5 - ceil($avg);

    $html .= str_repeat('<i class="bi bi-star-fill text-warning small"></i>', $fullStars);
    if ($hasHalf) {
        $html .= '<i class="bi bi-star-half text-warning small"></i>';
    }
    $html .= str_repeat('<i class="bi bi-star text-muted small"></i>', $emptyStars);
    return $html;
}

// --- BAGIAN PENGAMBILAN SEMUA DATA ---

// 1. Ambil Semua Data Laundry yang Approved 
$allLaundry = [];
$laundryQuery = "
    SELECT id_mitra, nama_laundry, alamat_lengkap, harga_awal, deskripsi, kota, no_telepon, status_enum, foto, jam_operasional_text, status_laundry 
    FROM mitra_laundry 
    WHERE status_enum='approved'
";

if ($searchQuery) {
    $laundryQuery .= " AND (nama_laundry LIKE ? OR kota LIKE ?) ";
}

$laundryQuery .= " ORDER BY nama_laundry ASC";

$laundryStmt = $conn->prepare($laundryQuery);

if ($searchQuery) {
    $laundryStmt->bind_param("ss", $searchParam, $searchParam);
}

$laundryStmt->execute();
$laundryRes = $laundryStmt->get_result();
while ($row = $laundryRes->fetch_assoc()) $allLaundry[] = $row;
$laundryStmt->close(); 

// 2. Ambil Semua Promo Aktif
$allPromos = [];
$promoStmt = $conn->prepare("
    SELECT p.*, m.nama_laundry 
    FROM promosi p 
    JOIN mitra_laundry m ON p.id_mitra = m.id_mitra 
    WHERE p.aktif=1 AND p.tanggal_selesai >= CURDATE() AND m.status_enum='approved'
    ORDER BY p.tanggal_mulai DESC
");
$promoStmt->execute();
$promoRes = $promoStmt->get_result();
while ($row = $promoRes->fetch_assoc()) $allPromos[] = $row;
$promoStmt->close(); 

$allServices = [];
$serviceStmt = $conn->prepare("
    SELECT l.nama_layanan, l.foto AS foto, h.metode_hitung, h.harga_per_satuan, h.durasi_jam, m.nama_laundry, m.id_mitra
    FROM harga_layanan h
    JOIN layanan l ON h.id_layanan = l.id_layanan
    JOIN mitra_laundry m ON h.id_mitra = m.id_mitra
    WHERE m.status_enum='approved'
    ORDER BY m.id_mitra DESC, l.nama_layanan ASC
");
$serviceStmt->execute();
$serviceRes = $serviceStmt->get_result();
while ($row = $serviceRes->fetch_assoc()) $allServices[] = $row;
$serviceStmt->close(); 

// 4. Hitung Rata-rata Rating untuk setiap Mitra
$avgRatings = [];
$avgRatingStmt = $conn->prepare("
    SELECT id_mitra, AVG(rating) AS avg_rating, COUNT(id_ulasan) AS review_count
    FROM ulasan
    GROUP BY id_mitra
");
$avgRatingStmt->execute();
$avgRatingRes = $avgRatingStmt->get_result();
while ($row = $avgRatingRes->fetch_assoc()) {
    $avgRatings[$row['id_mitra']] = [
        'avg' => round($row['avg_rating'], 1),
        'count' => (int)$row['review_count']
    ];
}
$avgRatingStmt->close();
$conn->close(); 

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Laundry Terverifikasi & Penawaran</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body { background-color: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
    .hero-section { 
        background: linear-gradient(135deg, #0288d1 0%, #05668d 100%); 
        color: white; 
        padding: 50px 0; 
        border-radius: 0 0 20px 20px; 
    }
    .card { 
        border: none; 
        border-radius: 15px; 
        box-shadow: 0 4px 15px rgba(0,0,0,0.1); 
        transition: transform 0.3s ease, box-shadow 0.3s ease; 
        cursor: pointer; 
        height: 100%;
    }
    .card:hover { 
        transform: translateY(-5px); 
        box-shadow: 0 8px 25px rgba(0,0,0,0.2); 
    }
    .card-img-top {
        height: 150px; 
        object-fit: cover; 
        border-radius: 15px 15px 0 0; 
    }
    /* Tambahan untuk gambar layanan */
    .card-img-layanan {
        height: 100px; /* Ukuran yang lebih kecil untuk layanan */
        object-fit: cover;
        border-radius: 15px 15px 0 0;
        margin-bottom: 0.5rem;
    }
    .scroll-horizontal { 
        display: flex; 
        overflow-x: auto; 
        gap: 20px; 
        padding-bottom: 15px; 
        padding-top: 5px;
    }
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
    /* KELAS KONSISTEN UNTUK SEMUA KARTU DI SCROLL */
    .laundry-card-fixed { min-width: 320px; } 
    .harga { font-weight: bold; color: #000000ff; font-size: 0.8rem; }
    .search-bar { max-width: 600px; }
</style>
</head>
<body>

<div class="hero-section mb-5">
    <div class="container text-center">
        <h1>Temukan Laundry Terbaik di Kupang 🧺</h1>
        <p class="lead">Lihat semua laundry terverifikasi, layanan, dan promo aktif yang mereka tawarkan.</p>
        
        <form method="GET" class="d-flex mx-auto search-bar mt-4">
            <input 
                type="search" 
                name="search" 
                class="form-control form-control-lg me-2" 
                placeholder="Cari laundry berdasarkan nama atau kota..."
                value="<?= htmlspecialchars($searchQuery) ?>"
            >
            <button class="btn btn-warning btn-lg" type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>
</div>

<div class="container pb-5">

    <section class="mb-5">
        <h2 class="mb-3 text-primary">
            <i class="bi bi-shop me-2"></i>
            <?php if($searchQuery): ?>
                Hasil Pencarian untuk "<?= htmlspecialchars($searchQuery) ?>" (<?= count($allLaundry) ?>)
            <?php else: ?>
                Semua Laundry Terverifikasi (<?= count($allLaundry) ?>)
            <?php endif; ?>
        </h2>
        <p class="text-muted">Klik kartu untuk melihat detail dan ulasan.</p>
        
        <div class="scroll-horizontal">
            <?php if(empty($allLaundry)): ?>
                <div class="alert alert-warning w-100 text-center">
                    <?php if($searchQuery): ?>
                        Tidak ditemukan laundry yang cocok dengan kata kunci "<?= htmlspecialchars($searchQuery) ?>".
                    <?php else: ?>
                        Tidak ada laundry yang terverifikasi saat ini.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php foreach($allLaundry as $l): ?>
                <?php
                    $idMitra = $l['id_mitra'];
                    $avg = $avgRatings[$idMitra]['avg'] ?? 0;
                    $count = $avgRatings[$idMitra]['count'] ?? 0;
                    $stars = getStarRatingHtml($avg);
                ?>
                <a href="detail_laundry.php?id=<?= $idMitra ?>" class="text-decoration-none text-dark flex-shrink-0">
                    <div class="card laundry-card-fixed"> 
                        <img src="/laundry_kupang/assets/img/laundry/<?= htmlspecialchars($l['foto'] ?: 'default-laundry.png') ?>" class="card-img-top" alt="Foto Laundry">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="card-title text-primary mb-1">
                                    <?= htmlspecialchars($l['nama_laundry']) ?> 
                                    <?= statusBadgeDatabase($l['status_enum'], $l['status_laundry']) ?>
                                </h5>
                                <p class="card-text small text-truncate mb-1">
                                    <i class="bi bi-geo-alt-fill text-danger"></i> <?= htmlspecialchars($l['kota']) ?>
                                </p>
                                <p class="card-text small text-muted mb-1">
                                    <i class="bi bi-clock-fill"></i> <?= htmlspecialchars($l['jam_operasional_text'] ?: 'Jam tidak tersedia') ?>
                                </p>
                            </div>
                            <div class="mt-2">
                                <div class="mb-1">
                                    <?= $stars ?>
                                    <span class="small text-muted ms-1">(<?= $count ?>)</span>
                                </div>
                                <p class="harga mb-0"><?= rupiah($l['harga_awal']) ?></p>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    
    <hr>
    
    <section class="mb-5">
        <h2 class="mb-3 text-success"><i class="bi bi-tags-fill me-2"></i>Promo Aktif Terbaru (<?= count($allPromos) ?>)</h2>
        <p class="text-muted">Promo menarik dari berbagai laundry yang sudah terverifikasi.</p>

        <div class="scroll-horizontal">
            <?php if(empty($allPromos)): ?>
                <div class="alert alert-info w-100 text-center">Tidak ada promo aktif dari laundry terverifikasi saat ini.</div>
            <?php endif; ?>
            <?php foreach($allPromos as $p): ?>
                <?php
                    $diskon = $p['tipe_diskon']==='persen' ? $p['nilai_diskon'].'%' : rupiah($p['nilai_diskon']);
                ?>
                <a href="detail_laundry.php?id=<?= $p['id_mitra'] ?>" class="text-decoration-none text-dark flex-shrink-0">
                    <div class="card laundry-card-fixed">
                        <img src="/laundry_kupang/assets/img/promo/<?= htmlspecialchars($p['foto'] ?: 'default-promo.png') ?>" class="card-img-top" alt="Foto Promo">
                        <div class="card-body">
                            <h5 class="card-title text-success"><?= htmlspecialchars($p['judul_promo']) ?></h5>
                            <p class="card-text mb-1">Diskon: <strong><?= $diskon ?></strong></p>
                            <p class="card-text small text-muted">Laundry: <?= htmlspecialchars($p['nama_laundry']) ?></p>
                            <small class="text-danger">Berakhir: <?= htmlspecialchars($p['tanggal_selesai']) ?></small>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <hr>

    <section class="mb-5">
        <h2 class="mb-3 text-warning"><i class="bi bi-gear-fill me-2"></i>Layanan Populer</h2>
        <p class="text-muted">Semua layanan yang ditawarkan oleh laundry terverifikasi.</p>
        
        <div class="scroll-horizontal">
            <?php if(empty($allServices)): ?>
                <div class="alert alert-info w-100 text-center">Belum ada layanan yang terdaftar dari laundry terverifikasi.</div>
            <?php endif; ?>
            <?php foreach($allServices as $s): ?>
                <a href="detail_laundry.php?id=<?= $s['id_mitra'] ?>" class="text-decoration-none text-dark flex-shrink-0">
                    <div class="card laundry-card-fixed">
                        <img src="/laundry_kupang/assets/img/layanan/<?= htmlspecialchars($s['foto'] ?: 'default-service.png') ?>" class="card-img-layanan" alt="Foto Layanan">
                        
                        <div class="card-body d-flex flex-column justify-content-between p-3 pt-0">
                            <div>
                                <h5 class="card-title text-primary mb-1"><?= htmlspecialchars($s['nama_layanan']) ?></h5>
                                <p class="card-text small text-muted mb-2">laundry <?= htmlspecialchars($s['nama_laundry']) ?>**</p>
                            </div>
                            <div class="mt-auto">
                                <p class="harga mb-1"><?= rupiah($s['harga_per_satuan']) ?> / <?= strtoupper($s['metode_hitung']) ?></p>
                                <p class="card-text small">Durasi pengerjaan: <?= (int)$s['durasi_jam'] ?> jam</p>
                            </div>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

</div>
 
<script>
    
    const refreshInterval = 60000; 
    
    function autoRefresh() {
        window.location.reload(true); 
    }
    const refreshTimer = setInterval(autoRefresh, refreshInterval);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>