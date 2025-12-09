<?php 
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../utils/helpers.php'; // PASTIKAN format_rupiah() ADA DI SINI

$is_admin = isset($_SESSION['id_admin']);

$id_mitra = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_mitra <= 0) {
    http_response_code(400);
    die("ID mitra tidak valid.");
}

/* ===================================
   Ambil data utama mitra
   =================================== */
$stmt = $conn->prepare("SELECT * FROM mitra_laundry WHERE id_mitra = ?");
$stmt->bind_param("i", $id_mitra);
$stmt->execute();
$mitra = $stmt->get_result()->fetch_assoc();
$stmt->close(); // Tutup statement

if (!$mitra) {
    http_response_code(404);
    die("Mitra tidak ditemukan.");
}

/* ===================================
   Ambil layanan & harga
   =================================== */
$services = [];
$stmtS = $conn->prepare("
    SELECT h.*, l.nama_layanan 
    FROM harga_layanan h
    JOIN layanan l ON l.id_layanan = h.id_layanan
    WHERE h.id_mitra = ?
    ORDER BY l.nama_layanan
");
$stmtS->bind_param("i", $id_mitra);
$stmtS->execute();
$resS = $stmtS->get_result();
while ($r = $resS->fetch_assoc()) $services[] = $r;
$stmtS->close(); // Tutup statement

/* ===================================
   Ambil promosi
   =================================== */
$promosi = [];
$stmtP = $conn->prepare("SELECT * FROM promosi WHERE id_mitra = ? ORDER BY tanggal_mulai DESC");
$stmtP->bind_param("i", $id_mitra);
$stmtP->execute();
$resP = $stmtP->get_result();
while ($p = $resP->fetch_assoc()) $promosi[] = $p;
$stmtP->close(); // Tutup statement

/* ===================================
   Ambil ulasan
   =================================== */
$ulasan = [];
$stmtU = $conn->prepare("
    SELECT u.*, us.username 
    FROM ulasan u
    LEFT JOIN users us ON us.id_user = u.id_user
    WHERE u.id_mitra = ?
    ORDER BY u.tanggal DESC
");
$stmtU->bind_param("i", $id_mitra);
$stmtU->execute();
$resU = $stmtU->get_result();
while ($r = $resU->fetch_assoc()) $ulasan[] = $r;
$stmtU->close(); // Tutup statement

/* ===================================
   Helper foto utama
   =================================== */
function main_photo($foto) {
    $default = '/laundry_kupang/assets/default-laundry.png';
    if (empty($foto)) return $default;

    $url = '/laundry_kupang/assets/img/laundry/' . $foto;
    $path = $_SERVER['DOCUMENT_ROOT'] . $url;

    return file_exists($path) ? $url : $default;
}

$fotoUtama = main_photo($mitra['foto'] ?? '');

// Tambahkan penutupan koneksi database (Praktik Terbaik)
$conn->close();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Detail Mitra - <?= htmlspecialchars($mitra['nama_laundry']) ?></title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<style>
body { background:#f6f8fb; }
.card-main { border-radius:14px; box-shadow:0 6px 20px rgba(107, 71, 216, 0.4); background:#fff; }
.img-cover { width:100%; height:220px; object-fit:cover; border-radius:10px; }
.small-muted { color:#6b7280; font-size:0.9rem; }
.promo-scroll { display:flex; gap:12px; overflow-x:auto; padding-bottom:8px; }
.promo-card { min-width:210px; background:white; border-radius:10px; padding:12px; box-shadow:0 5px 14px rgba(0,0,0,0.12); }
#map { width:100%; height:350px; border-radius:12px; background:#e9eef2; }
</style>
</head>

<body class="container py-4">

<div class="d-flex justify-content-end mb-3 gap-2">
    <a href="dashboard.php" class="btn btn-secondary">Kembali</a>

    <?php if ($is_admin): ?>
        <a href="verifikasi_mitra.php?id=<?= $id_mitra ?>&status=approved" 
           class="btn btn-success">Ubah Status</a>
    <?php endif; ?>
</div>

<div class="row g-4">

    <div class="col-lg-4">
        <div class="card card-main p-3 mb-3">

            <div class="mb-2">
                <?php if ($mitra['status_enum'] === 'approved'): ?>
                    <span class="badge bg-success px-3 py-2">Terverifikasi</span>
                <?php elseif ($mitra['status_enum'] === 'pending'): ?>
                    <span class="badge bg-warning text-dark px-3 py-2">Pending</span>
                <?php else: ?>
                    <span class="badge bg-danger px-3 py-2">Ditolak</span>
                <?php endif; ?>
            </div>

            <h4 class="mb-0"><?= htmlspecialchars($mitra['nama_laundry']) ?></h4>
            <div class="small-muted mb-3">
                <?= htmlspecialchars(($mitra['alamat_lengkap'] ?? '-') . ', ' . ($mitra['kota'] ?? '-')) ?>
            </div>

            <img src="<?= $fotoUtama ?>" class="img-cover mb-3" alt="Foto Laundry">

            <h6>Promosi</h6>
            <?php if ($promosi): ?>
                <div class="promo-scroll">
                    <?php foreach ($promosi as $pr): ?>
                        <div class="promo-card">
                            <strong><?= htmlspecialchars($pr['judul_promo']) ?></strong>
                            <div class="small-muted">
                                <?= $pr['tanggal_mulai'] ?> → <?= $pr['tanggal_selesai'] ?>
                            </div>
                            <div class="mt-1">
                                <small>
                                    <?= $pr['tipe_diskon']=='persen'
                                        ? $pr['nilai_diskon'].'%'
                                        // MENGGUNAKAN format_rupiah() dari helper
                                        : format_rupiah($pr['nilai_diskon']) ?> 
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small-muted">Belum ada promosi.</p>
            <?php endif; ?>

            <hr>

            <strong>Kontak</strong>
            <div class="small-muted mt-1"><?= htmlspecialchars($mitra['no_telepon'] ?? '-') ?></div>

            <div class="mt-2">
                <?php if (!empty($mitra['no_telepon'])): ?>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$mitra['no_telepon']) ?>" 
                        target="_blank" class="btn btn-success btn-sm">WhatsApp</a>
                <?php endif; ?>
                <a href="tel:<?= $mitra['no_telepon'] ?>" 
                    class="btn btn-outline-primary btn-sm">Telepon</a>
            </div>

        </div>
    </div>

    <div class="col-lg-8">

        <div class="card card-main p-4 mb-3">
            <h5>Informasi</h5>
            <table class="table table-borderless mb-0">
                <tr><th>Pemilik</th><td><?= htmlspecialchars($mitra['username']) ?></td></tr>
                <tr><th>Email</th><td><?= htmlspecialchars($mitra['email']) ?></td></tr>
                
                <tr><th>Harga Awal</th><td><?= isset($mitra['harga_awal']) ? formatHargaAwal($mitra['harga_awal']): '-' ?></td></tr>
                
                <tr><th>Deskripsi</th><td><?= nl2br(htmlspecialchars($mitra['deskripsi'])) ?></td></tr>
            </table>
        </div>

        <div class="card card-main p-3 mb-3">
            <h5>Lokasi</h5>
            <div id="map"></div>
        </div>

        <div class="card card-main p-3 mb-3">
            <h5>Layanan & Harga</h5>
            <?php if (!$services): ?>
                <p class="small-muted">Belum ada layanan.</p>
            <?php else: ?>
                <?php foreach ($services as $s): ?>
                    <div class="border rounded p-2 mb-2 bg-white">
                        <strong><?= htmlspecialchars($s['nama_layanan']) ?></strong>
                        <div class="small-muted">
                            <?= strtoupper($s['metode_hitung']) ?> - <?= $s['durasi_jam'] ?> jam
                        </div>
                        <div class="fw-bold"><?= format_rupiah($s['harga_per_satuan']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="card card-main p-3 mb-3">
            <h5>Ulasan (<?= count($ulasan) ?>)</h5>
            <?php if (!$ulasan): ?>
                <p class="small-muted">Belum ada ulasan.</p>
            <?php else: ?>
                <?php foreach ($ulasan as $u): ?>
                    <div class="border rounded p-2 mb-2 bg-white">
                        <div class="d-flex justify-content-between">
                            <strong><?= htmlspecialchars($u['username']) ?></strong>
                            <small class="small-muted"><?= htmlspecialchars($u['tanggal']) ?></small>
                        </div>
                        <div class="small-muted">Rating: <?= htmlspecialchars($u['rating']) ?>/5</div>
                        <p><?= nl2br(htmlspecialchars($u['komentar'])) ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
let lat = <?= $mitra['latitude'] ?: -10.1772 ?>;
let lng = <?= $mitra['longitude'] ?: 123.6070 ?>;

const map = L.map('map').setView([lat, lng], 15);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
L.marker([lat, lng]).addTo(map).bindPopup("<?= addslashes($mitra['nama_laundry']) ?>");
</script>

</body>
</html>