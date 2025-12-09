<?php
// php/mitra/dashboard.php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../utils/helpers.php'; // PASTIKAN FILE INI ADA DAN BERISI FUNGSI rupiah()

// Cek login mitra
if (!isset($_SESSION['id_mitra'])) {
    header('Location: ../auth/login.php'); 
    exit;
}
$mitra_id = $_SESSION['id_mitra'];

/* ======================================================
    AMBIL DATA MITRA
====================================================== */
$stmt = $conn->prepare("
    SELECT nama_laundry, alamat_lengkap, kota, harga_awal,
           deskripsi, jam_operasional_text, foto, status_enum, komentar
    FROM mitra_laundry
    WHERE id_mitra = ?
");
$stmt->bind_param("i", $mitra_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$data) exit("Data mitra tidak ditemukan.");


/* ======================================================
    AMBIL MEDIA GALERI
====================================================== */
$qMedia = $conn->prepare("
    SELECT tipe_media, file_path
    FROM mitra_media
    WHERE id_mitra = ?
    ORDER BY created_at DESC
");
$qMedia->bind_param("i", $mitra_id);
$qMedia->execute();
$media_result = $qMedia->get_result();
$galeri_media = $media_result->fetch_all(MYSQLI_ASSOC);
$qMedia->close();


/* ======================================================
    PAGINATION + LIST PROMO (Termasuk tipe_diskon)
====================================================== */
$limitPromo = 6;
$pagePromo  = isset($_GET['pagePromo']) ? (int)$_GET['pagePromo'] : 1;
$startPromo = ($pagePromo - 1) * $limitPromo;

$qPromo = $conn->prepare("
    SELECT id_promosi, judul_promo, nilai_diskon, tanggal_selesai, foto, tipe_diskon
    FROM promosi
    WHERE id_mitra = ?
    ORDER BY id_promosi DESC
    LIMIT ?, ?
");
$qPromo->bind_param("iii", $mitra_id, $startPromo, $limitPromo);
$qPromo->execute();
$promo_result = $qPromo->get_result();
$qPromo->close();

$qCountPromo = $conn->prepare("SELECT COUNT(*) AS total FROM promosi WHERE id_mitra = ?");
$qCountPromo->bind_param("i", $mitra_id);
$qCountPromo->execute();
$totalPromo = $qCountPromo->get_result()->fetch_assoc()['total'];
$qCountPromo->close();
$total_pagesPromo = ceil($totalPromo / $limitPromo);

/* ======================================================
    PAGINATION + LIST LAYANAN MILIK MITRA
====================================================== */
$limitL = 6;
$pageL  = isset($_GET['pageL']) ? (int)$_GET['pageL'] : 1;
$startL = ($pageL - 1) * $limitL;

$qLayanan = $conn->prepare("
    SELECT l.id_layanan, l.nama_layanan, l.deskripsi, l.foto,
           h.id_harga, h.metode_hitung, h.harga_per_satuan, h.durasi_jam
    FROM layanan l
    JOIN harga_layanan h ON l.id_layanan = h.id_layanan
    WHERE h.id_mitra = ?
    ORDER BY l.id_layanan DESC
    LIMIT ?, ?
");
$qLayanan->bind_param("iii", $mitra_id, $startL, $limitL);
$qLayanan->execute();
$layanan_result = $qLayanan->get_result();
$qLayanan->close();

// Hitung total layanan milik mitra
$qCountL = $conn->prepare("SELECT COUNT(*) AS total FROM harga_layanan WHERE id_mitra = ?");
$qCountL->bind_param("i", $mitra_id);
$qCountL->execute();
$totalL = $qCountL->get_result()->fetch_assoc()['total'];
$qCountL->close();
$total_pagesL = ceil($totalL / $limitL);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Mitra - <?= htmlspecialchars($data['nama_laundry']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body { background-color: #2c01ffff; }
    .dashboard-header { 
        background: linear-gradient(135deg, #dd59efff, #10c9f2ff); 
        color: #ffffffff; 
        padding: 30px; 
        border-radius: 12px; 
    }
    .profile-img { 
        width: 110px; 
        height: 110px; 
        border-radius: 50%; 
        border: 3px solid #fff; 
        object-fit: cover; 
    }
    .card { 
        border-radius: 12px; 
        background:linear-gradient(135deg, #e1b9e6ff, #8bccdbff); 
        color: #f2f5f5ff; 
        padding: 30px; 
        border-radius: 12px;  
    }
    .promo-card img, .layanan-card img { 
        height: 160px; 
        object-fit: cover; 
        border-radius: 12px 12px 0 0; 
        width:100%; 
    }
    .galeri-media-item {
        width: 100px;
        height: 100px;
        object-fit: cover;
        border-radius: 8px;
        border: 2px solid #ffffff;
    }
    .btn-fixed-logout {
        position: fixed; 
        top: 20px;       
        right: 20px;     
        z-index: 1050;   
        
        background: rgba(255, 255, 255, 0.2); 
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.4);
        padding: 8px 20px; 
        border-radius: 8px;
        transition: background-color 0.3s;
        backdrop-filter: blur(5px); 
    }
    .btn-fixed-logout:hover {
        background: #dd59efff; 
        border-color: #ffffff;
        color: #ffffff;
    }
</style>
</head>
<body>

<a href="../auth/logout.php" class="btn btn-fixed-logout">
    <i class="bi bi-box-arrow-right"></i> Logout
</a>

<div class="container mt-4">

    <?php 
    // Menampilkan pesan sukses/gagal dari proses hapus
    if (isset($_SESSION['pesan'])): 
        list($tipe, $pesan) = explode('|', $_SESSION['pesan']);
        unset($_SESSION['pesan']);
    ?>
    <div class="alert alert-<?= htmlspecialchars($tipe) ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="dashboard-header d-flex justify-content-between align-items-start"> 
        
        <div>
            <h2 class="fw-bold">Dashboard Mitra</h2>
            <p>Kelola informasi laundry Anda dengan mudah.</p>
        </div>

        <div> 
             <img src="/laundry_kupang/assets/img/laundry/<?= htmlspecialchars($data['foto'] ?: 'default-laundry.png') ?>" 
                 class="profile-img">
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header bg-primary text-white"><strong>Informasi Laundry</strong></div>
        <div class="card-body">
            <p><strong>Nama Laundry:</strong> <?= htmlspecialchars($data['nama_laundry']) ?></p>
            <p><strong>Alamat:</strong> <?= htmlspecialchars($data['alamat_lengkap']) ?></p>
            <p><strong>Kota:</strong> <?= htmlspecialchars($data['kota']) ?></p>
            <p><strong>Harga Awal:</strong> <?= htmlspecialchars($data['harga_awal']) ?></p>
            <p><strong>Jam Operasional:</strong> <?= htmlspecialchars($data['jam_operasional_text']) ?></p>
            <p><strong>Deskripsi:</strong><br><?= nl2br(htmlspecialchars($data['deskripsi'])) ?></p>
            <p><strong>Status:</strong>
                <?php if($data['status_enum']=='approved'): ?>
                    <span class="badge bg-success">Terverifikasi</span>
                <?php elseif($data['status_enum']=='pending'): ?>
                    <span class="badge bg-warning">Menunggu</span>
                <?php else: ?>
                    <span class="badge bg-danger">Ditolak</span>
                <?php endif; ?>
            </p>
            <?php if(!empty($data['komentar'])): ?>
                <div class="alert alert-info"><?= nl2br(htmlspecialchars($data['komentar'])) ?></div>
            <?php endif; ?>
        </div>
    </div>

---

<div class="card mt-4">
    <div class="card-header bg-dark text-white">
        <strong>Galeri Media Laundry (<?= count($galeri_media) ?> item)</strong>
    </div>
    <div class="card-body">
        <?php if(empty($galeri_media)): ?>
            <p class="text-center text-muted py-3">Belum ada gambar atau video tambahan di galeri.</p>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-3 justify-content-center">
                <?php foreach($galeri_media as $media): ?>
                    <?php $file_url = "/laundry_kupang/assets/img/laundry/" . $media['file_path']; ?>
                    
                    <?php if ($media['tipe_media'] == 'gambar'): ?>
                        <img src="<?= htmlspecialchars($file_url) ?>" 
                              alt="Gambar Galeri" 
                              class="galeri-media-item">
                    <?php elseif ($media['tipe_media'] == 'video'): ?>
                        <video controls 
                              class="galeri-media-item bg-black">
                            <source src="<?= htmlspecialchars($file_url) ?>" type="video/mp4">
                            Browser Anda tidak mendukung tag video.
                        </video>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="text-center mt-3">
             <a href="profil.php" class="btn btn-sm btn-outline-light"><i class="bi bi-pencil-square"></i> Kelola Galeri di Edit Profil</a>
        </div>
    </div>
</div>

---

    <div class="card mt-4">
        <div class="card-header bg-secondary text-white"><strong>Aksi Cepat</strong></div>
        <div class="card-body d-flex gap-3 flex-wrap">
            <a href="tambah_layanan.php" class="btn btn-outline-primary"><i class="bi bi-gear"></i> Kelola Layanan</a>
            <a href="tambah_promo.php" class="btn btn-outline-success"><i class="bi bi-tags"></i> Tambah Promo</a>
            <a href="profil.php" class="btn btn-outline-info"><i class="bi bi-person"></i> Edit Profil & Galeri</a>
        </div>
    </div>

---

    <div class="card mt-4">
        <div class="card-header bg-info text-white"><strong>Promo Anda</strong></div>
        <div class="card-body">
            <div class="row g-3">
                <?php if($promo_result->num_rows==0): ?>
                    <div class="text-center text-muted py-4">Belum ada promo.</div>
                <?php endif; ?>
                <?php while($p = $promo_result->fetch_assoc()): ?>
                    <div class="col-md-4">
                        <div class="card promo-card">
                            <img src="/laundry_kupang/assets/img/promo/<?= htmlspecialchars($p['foto'] ?: 'default-promo.png') ?>" class="card-img-top">
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($p['judul_promo']) ?></h5>

                                <?php
                                    $tipe_diskon_db = strtolower(htmlspecialchars($p['tipe_diskon'] ?? '')); 
                                    if ($tipe_diskon_db == 'nominal' || $tipe_diskon_db == 'rupiah') {
                                        $nilai_diskon_format = rupiah($p['nilai_diskon']); 
                                    } elseif ($tipe_diskon_db == 'persen') {
                                        // Menambahkan tanda %, misal: 25%
                                        $nilai_diskon_format = htmlspecialchars($p['nilai_diskon']) . '%';
                                    } else {
                                        $nilai_diskon_format = htmlspecialchars($p['nilai_diskon']);
                                    }
                                ?>
                                <p><strong>Diskon:</strong> <?= $nilai_diskon_format ?></p> 
                                <p><strong>Berakhir:</strong> <?= htmlspecialchars($p['tanggal_selesai']) ?></p>
                                <a href="hapus_promo.php?id=<?= $p['id_promosi'] ?>" 
                                   onclick="return confirm('Yakin ingin menghapus promo ini?')" 
                                   class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i> Hapus
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if($pagePromo>1): ?>
                        <li class="page-item"><a class="page-link" href="?pagePromo=<?= $pagePromo-1 ?>&pageL=<?= $pageL ?>">« Prev</a></li>
                    <?php endif; ?>
                    <?php for($i=1;$i<=$total_pagesPromo;$i++): ?>
                        <li class="page-item <?= ($i==$pagePromo?'active':'') ?>"><a class="page-link" href="?pagePromo=<?= $i ?>&pageL=<?= $pageL ?>"><?= $i ?></a></li>
                    <?php endfor; ?>
                    <?php if($pagePromo<$total_pagesPromo): ?>
                        <li class="page-item"><a class="page-link" href="?pagePromo=<?= $pagePromo+1 ?>&pageL=<?= $pageL ?>">Next »</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>

---

    <div class="card mt-4">
        <div class="card-header bg-warning text-white"><strong>Layanan Anda</strong></div>
        <div class="card-body">
            <div class="row g-3">
                <?php if($layanan_result->num_rows==0): ?>
                    <div class="text-center text-muted py-4">Belum ada layanan.</div>
                <?php endif; ?>
                <?php while($l = $layanan_result->fetch_assoc()): ?>
                    <div class="col-md-4">
                        <div class="card layanan-card">
                            <img src="/laundry_kupang/assets/img/layanan/<?= htmlspecialchars($l['foto'] ?: 'default-layanan.png') ?>" class="card-img-top">
                            <div class="card-body">
                                <h5 class="card-title mb-1"><?= htmlspecialchars($l['nama_layanan']) ?></h5>
                                <p><strong>Harga:</strong> <?= rupiah($l['harga_per_satuan']) ?> / <?= htmlspecialchars($l['metode_hitung']) ?></p>
                                <p><strong>Durasi pengerjaan:</strong> <?= htmlspecialchars($l['durasi_jam']) ?> jam</p>
                                <p class="text-muted"><?= htmlspecialchars(substr($l['deskripsi'],0,90)) ?>...</p>
                                <a href="hapus_layanan.php?id=<?= $l['id_layanan'] ?>" 
                                   onclick="return confirm('Yakin ingin menghapus layanan ini?')" 
                                   class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i> Hapus
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>

            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if($pageL>1): ?>
                        <li class="page-item"><a class="page-link" href="?pageL=<?= $pageL-1 ?>&pagePromo=<?= $pagePromo ?>">« Prev</a></li>
                    <?php endif; ?>
                    <?php for($i=1;$i<=$total_pagesL;$i++): ?>
                        <li class="page-item <?= ($i==$pageL?'active':'') ?>"><a class="page-link" href="?pageL=<?= $i ?>&pagePromo=<?= $pagePromo ?>"><?= $i ?></a></li>
                    <?php endfor; ?>
                    <?php if($pageL<$total_pagesL): ?>
                        <li class="page-item"><a class="page-link" href="?pageL=<?= $pageL+1 ?>&pagePromo=<?= $pagePromo ?>">Next »</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>