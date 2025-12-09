<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tentang Kami - LaundryKupang</title>

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/responsive.css">

    <!-- Bootstrap -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>

<body>

    <!-- HEADER -->
    <header class="main-header">
        <div class="container text-center">
            <h1 class="logo">Laundry Kupang</h1>
            <p class="tagline">Solusi Laundry Modern di Kota Kupang</p>
        </div>
    </header>

    <!-- NAVBAR -->
    <nav class="navbar navbar-expand-lg bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">Laundry Kupang</a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a href="index.php" class="nav-link  active">Beranda</a></li>
                    <li class="nav-item"><a href="about.php" class="nav-link active">Tentang</a></li>
                    <li class="nav-item"><a href="contact.php" class="nav-link">Kontak</a></li>
                    <li class="nav-item">
                        <a href="php/auth/login.php" class="nav-link">Login</a>
                    </li>
                    <li class="nav-item">
                        <a href="php/auth/register.php" class="btn btn-primary ms-2">Daftar</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- TENTANG KAMI -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4">Tentang LaundryKupang</h2>

            <p class="lead text-center mb-5">
                LaundryKupang adalah platform agregator laundry pertama di Kota Kupang yang membantu
                masyarakat menemukan layanan laundry terbaik dengan mudah, cepat, dan terpercaya.
            </p>

            <!-- 3 Kolom -->
            <div class="row g-4">

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <h4 class="fw-bold mb-3">Misi Kami</h4>
                            <p>
                                Menghubungkan pelanggan dengan penyedia layanan laundry terbaik
                                di Kota Kupang melalui teknologi modern yang mudah diakses siapa saja.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <h4 class="fw-bold mb-3">Apa yang Kami Lakukan</h4>
                            <p>
                                Menyediakan platform untuk melihat daftar laundry, harga,
                                layanan, promo, ulasan, hingga lokasi terdekat dari pengguna.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body text-center">
                            <h4 class="fw-bold mb-3">Untuk Mitra Laundry</h4>
                            <p>
                                Kami membantu pemilik laundry memperluas jangkauan pelanggan
                                melalui sistem promosi dan dashboard pengelolaan usaha.
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- VISI -->
            <div class="mt-5">
                <h3 class="mb-3">Visi Kami</h3>
                <p>
                    Menjadi platform layanan laundry terbesar dan terpercaya di Nusa Tenggara Timur
                    dengan menyediakan layanan cepat, mudah, dan membantu UMKM untuk berkembang.
                </p>
            </div>

            <!-- NILAI -->
            <div class="mt-4">
                <h3 class="mb-3">Nilai Perusahaan</h3>
                <ul>
                    <li>Pelayanan terbaik untuk pelanggan dan mitra.</li>
                    <li>Transparansi dalam informasi.</li>
                    <li>Inovasi teknologi yang berkelanjutan.</li>
                    <li>Dukungan penuh untuk pengembangan UMKM lokal.</li>
                </ul>
            </div>

        </div>
    </section>

    <!-- FOOTER -->
    <footer class="main-footer text-center py-3">
        <p>&copy; 2025 LaundryKupang. All Rights Reserved.</p>
        <p>Developed with ❤️ by LaundryKupang Team</p>
    </footer>

    <!-- JS -->
    <script src="assets/js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<style>
    body { background: linear-gradient(135deg, #dd59efff, #10c9f2ff); color: #223a40ff; }
    .card { border-radius: 12px; background:linear-gradient(135deg, #e1b9e6ff, #8bccdbff); color: #d1dfd5ff; padding: 30px; border-radius: 12px;  }
</style>
</body>
</html>
