<?php
// PASTIKAN FILE KONEKSI TERSEDIA DAN MENGANDUNG VARIABEL $conn
// Contoh: $conn = new mysqli($servername, $username, $password, $dbname);
require_once __DIR__ . '/php/config/koneksi.php'; 
// Asumsikan koneksi database tersedia sebagai variabel $conn (untuk MySQLi)

// Tentukan alamat email admin (masih berguna, tapi database adalah prioritas)
$admin_email = "admin@laundrykupang.com"; 

$status = ""; // Digunakan untuk status (success/error)
$message = ""; // Digunakan untuk pesan status

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Ambil dan bersihkan data input
    $nama    = htmlspecialchars(trim($_POST['nama'] ?? ''));
    $email   = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $subjek  = htmlspecialchars(trim($_POST['subjek'] ?? ''));
    $pesan   = htmlspecialchars(trim($_POST['pesan'] ?? ''));

    // 1. Validasi
    if (empty($nama) || empty($email) || empty($subjek) || empty($pesan) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $status = "error";
        $message = "Harap isi semua kolom dengan benar.";
    } else {
        // --- Bagian PENTING: Penyimpanan ke Database ---
        
        // Cek koneksi
        if (!isset($conn) || $conn->connect_error) {
             $status = "error";
             $message = "Kesalahan koneksi database: " . ($conn->connect_error ?? 'Tidak terkoneksi');
        } else {
            // Menggunakan Prepared Statement untuk keamanan SQL Injection
            $stmt = $conn->prepare("INSERT INTO pesan_kontak (nama, email, subjek, pesan, tanggal_kirim, status_baca) VALUES (?, ?, ?, ?, NOW(), 'belum')");
            
            if ($stmt === false) {
                 $status = "error";
                 $message = "Gagal menyiapkan statement: " . $conn->error;
            } else {
                 $stmt->bind_param("ssss", $nama, $email, $subjek, $pesan);

                 if ($stmt->execute()) {
                     $status = "success";
                     $message = "Pesan Anda berhasil terkirim dan tercatat! Terima kasih.";
                     
                     // Opsional: Clear form data setelah sukses
                     $_POST = array(); 
                 } else {
                     $status = "error";
                     $message = "Gagal mencatat pesan ke database. Silakan coba lagi nanti.";
                     // Tambahkan logging error_log("Error DB: " . $stmt->error);
                 }
                 $stmt->close();
            }
        }
        // --- Akhir Bagian Penyimpanan ke Database ---
        
        // Optional: Anda masih bisa mengirim email notifikasi ke admin
        /*
        $email_subjek = "Pesan Kontak BARU dari " . $nama . ": " . $subjek;
        // ... (sisanya kode mail() jika Anda tetap ingin notifikasi email)
        // mail($admin_email, $email_subjek, $email_body, $headers);
        */
    }
}
// Tambahkan pesan status dari GET (jika ada redirect dari tempat lain)
if (isset($_GET['status']) && isset($_GET['msg'])) {
    $status = $_GET['status'];
    $message = htmlspecialchars($_GET['msg']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak - LaundryKupang</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body>

    <header class="main-header">
        <div class="container text-center">
            <h1 class="logo">LaundryKupang</h1>
            <p class="tagline">Kami siap membantu kebutuhan Anda</p>
        </div>
    </header>

    <nav class="navbar navbar-expand-lg bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">LaundryKupang</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a href="index.php" class="nav-link">Beranda</a></li>
                    <li class="nav-item"><a href="about.php" class="nav-link">Tentang</a></li>
                    <li class="nav-item"><a href="contact.php" class="nav-link active">Kontak</a></li>
                    <li class="nav-item"><a href="php/auth/login.php" class="nav-link">Login</a></li>
                    <li class="nav-item"><a href="php/auth/register.php" class="btn btn-primary ms-2">Daftar</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4">Hubungi Kami</h2>

            <?php
            // Tampilkan pesan status
            if (!empty($message)) {
                $alert_class = ($status === 'success') ? 'alert-success' : 'alert-danger';
                echo '<div class="alert ' . $alert_class . ' text-center mb-4" role="alert">' . $message . '</div>';
            }
            ?>

            <p class="text-center mb-5">
                Jika Anda memiliki pertanyaan, kritik, atau membutuhkan bantuan, silakan isi formulir berikut.
                Tim kami akan merespons secepatnya.
            </p>

            <div class="row g-4">
                
                <div class="col-md-7">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h4 class="mb-3">Kirim Pesan</h4>

                            <form action="contact.php" method="POST"> 

                                <div class="mb-3">
                                    <label for="nama">Nama Lengkap</label>
                                    <input type="text" id="nama" name="nama" class="form-control" required 
                                            value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" class="form-control" required
                                            value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="subjek">Subjek</label>
                                    <input type="text" id="subjek" name="subjek" class="form-control" required
                                            value="<?php echo htmlspecialchars($_POST['subjek'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label for="pesan">Pesan</label>
                                    <textarea id="pesan" name="pesan" class="form-control" rows="5" required><?php echo htmlspecialchars($_POST['pesan'] ?? ''); ?></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary">Kirim Pesan</button>

                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-5">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h4 class="mb-3">Informasi Kontak</h4>

                            <p><strong>Alamat:</strong><br>
                                Jl. El Tari No. 45, Kupang, NTT
                            </p>

                            <p><strong>Email:</strong><br>
                                support@laundrykupang.com
                            </p>

                            <p><strong>Telepon:</strong><br>
                                0812-3456-7890
                            </p>

                            <p><strong>Jam Operasional:</strong><br>
                                Senin - Jumat: 08:00 - 20:00 WITA<br>
                                Sabtu - Minggu: 09:00 - 17:00 WITA
                            </p>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <footer class="main-footer text-center py-3">
        <p>&copy; 2025 LaundryKupang. All Rights Reserved.</p>
        <p>Developed with ❤️ by LaundryKupang Team</p>
    </footer>

    <script src="assets/js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>