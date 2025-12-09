<?php 
session_start();
require_once __DIR__ . '/../config/koneksi.php';
// WAJIB: Memuat file helpers agar formatHargaAwal() bisa digunakan
require_once __DIR__ . '/../utils/helpers.php';

// Cek apakah admin sudah login
if (!isset($_SESSION['id_admin'])) {
    header("Location: login.php");
    exit;
}

// Ambil semua mitra
$query = "
    SELECT id_mitra, nama_laundry, alamat_lengkap, harga_awal, deskripsi, kota, no_telepon, status_enum
    FROM mitra_laundry
    ORDER BY id_mitra DESC
";
$result = $conn->query($query);

// TIDAK MENGUBAH BAGIAN PHP LAINNYA.
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Verifikasi Mitra</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">
    <h2 class="mb-4">Verifikasi Mitra Laundry</h2>

<div class="d-flex justify-content-end mb-3">
    <a href="dashboard.php" class="btn btn-secondary">Kembali</a>
</div>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Nama Laundry</th>
                <th>Alamat</th>
                <th>Kota</th>
                <th>Harga</th>
                <th>Telepon</th>
                <th>Deskripsi</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($row = $result->fetch_assoc()) : ?>
            <tr>
                <td><?= $row['id_mitra']; ?></td>
                <td><?= $row['nama_laundry']; ?></td>
                <td><?= $row['alamat_lengkap']; ?></td>
                <td><?= $row['kota']; ?></td>
                
                <td><?= formatHargaAwal($row['harga_awal']); ?></td> 
                
                <td><?= $row['no_telepon']; ?></td>
                <td><?= $row['deskripsi']; ?></td>

                <td>
                    <?php 
                        if ($row['status_enum'] == 'approved') {
                            echo "<span class='badge bg-success'>✅</span>";
                        } elseif ($row['status_enum'] == 'rejected') {
                            echo "<span class='badge bg-danger'>❌</span>";
                        } else {
                            echo "<span class='badge bg-warning text-dark'>Tunda</span>";
                        }
                    ?>
                </td>

                <td>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Aksi Mitra">
                        
                        <a href="verifikasi_mitra_pilih.php?id=<?= $row['id_mitra']; ?>" 
                            class="btn btn-primary" title="Pilih Status Verifikasi">
                           <i class="bi bi-list-check"></i> Status
                        </a>
                        
                        <a href="hapus_mitra.php?id=<?= $row['id_mitra']; ?>" 
                            class="btn btn-danger" 
                            onclick="return confirm('Yakin ingin menghapus?')" 
                            title="Hapus Mitra">
                           <i class="bi bi-trash"></i>
                        </a>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>

    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>