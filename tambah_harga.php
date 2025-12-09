<?php
// php/mitra/tambah_harga.php
session_start();
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../utils/helpers.php';

// Cek login mitra
if (!isset($_SESSION['mitra_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$mitra_id = $_SESSION['mitra_id'];

// Jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = clean_input($_POST['jenis']);
    $harga = (int) $_POST['harga'];

    $stmt = $conn->prepare("INSERT INTO harga_laundry (id_mitra, jenis_layanan, harga) VALUES (?, ?, ?)");
    $stmt->bind_param("isi", $mitra_id, $jenis, $harga);

    if ($stmt->execute()) {
        echo "<script>alert('Harga berhasil ditambahkan');window.location='tambah_harga.php';</script>";
    } else {
        echo "<script>alert('Gagal menambah harga');</script>";
    }
}

// Ambil daftar harga
$list = $conn->prepare("SELECT * FROM harga_laundry WHERE id_mitra = ? ORDER BY id_harga DESC");
$list->bind_param("i", $mitra_id);
$list->execute();
$harga_data = $list->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Harga Layanan</title>
    <link rel="stylesheet" href="/laundry_kupang/assets/css/mitra.css">
</head>
<body>
<h2>Tambah Harga Layanan</h2>

<form action="" method="POST" class="form-box">
    <label>Jenis Layanan</label>
    <input type="text" name="jenis" placeholder="Contoh: Cuci Kering" required>

    <label>Harga</label>
    <input type="number" name="harga" placeholder="Contoh: 10000" required>

    <button type="submit" class="btn">Tambah Harga</button>
</form>

<hr>
<h3>Daftar Harga</h3>

<table class="table-box">
    <tr>
        <th>Jenis Layanan</th>
        <th>Harga</th>
    </tr>

    <?php while ($row = $harga_data->fetch_assoc()): ?>
        <tr>
            <td><?= $row['jenis_layanan']; ?></td>
            <td><?= rupiah($row['harga']); ?></td>
        </tr>
    <?php endwhile; ?>
</table>

<?php if ($harga_data->num_rows === 0): ?>
    <p>Belum ada harga yang ditambahkan.</p>
<?php endif; ?>

</body>
</html>