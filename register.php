<?php
// Pastikan tidak ada spasi atau output sebelum session_start()
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/koneksi.php";

$error = "";
$success = "";
$username_input = ""; // Untuk mempertahankan input jika ada error
$role = "";          // SOLUSI: INISIALISASI VARIABEL $role

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? ''; // Diisi di sini jika request POST

    $username_input = htmlspecialchars($username);

    // 1. VALIDASI DASAR
    if (empty($username) || empty($password) || empty($role)) {
        $error = "Semua kolom wajib diisi.";
    } elseif (!in_array($role, ['pelanggan', 'mitra'])) {
        $error = "Pilih role yang valid!";
    } else {
        
        // Cek duplikasi username di kedua tabel (users dan mitra_laundry)
        $is_duplicate = false;
        
        // Cek di tabel users (untuk Pelanggan)
        $check_user = $conn->prepare("SELECT username FROM users WHERE username = ?");
        $check_user->bind_param("s", $username);
        $check_user->execute();
        if ($check_user->get_result()->num_rows > 0) {
            $is_duplicate = true;
        }
        $check_user->close();

        // Cek di tabel mitra_laundry (untuk Mitra)
        $check_mitra = $conn->prepare("SELECT username FROM mitra_laundry WHERE username = ?");
        $check_mitra->bind_param("s", $username);
        $check_mitra->execute();
        if ($check_mitra->get_result()->num_rows > 0) {
            $is_duplicate = true;
        }
        $check_mitra->close();


        if ($is_duplicate) {
            $error = "Username '{$username}' sudah terdaftar. Gunakan username lain.";
        } else {
            // 2. PROSES DAFTAR
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            if ($role === "pelanggan") {
                // Asumsi: role_id 3 = Pelanggan/Pengunjung (Sesuaikan jika role_id Anda berbeda)
                $role_id = 3; 
                
                // Daftarkan ke tabel users
                $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->bind_param("ssi", $username, $hashed, $role_id);
                
                if ($stmt->execute()) {
                    $success = "Pendaftaran Pelanggan berhasil! Silakan <a href='login.php'>masuk</a>.";
                    $username_input = ""; // Bersihkan input setelah sukses
                    $role = "";
                } else {
                    $error = "Gagal mendaftar pelanggan: " . $stmt->error;
                }

            } else {
                // Daftar mitra
                $status = 'pending';
                $stmt = $conn->prepare("INSERT INTO mitra_laundry (username, password, status_enum) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $username, $hashed, $status);
                
                if ($stmt->execute()) {
                    $success = "Pendaftaran Mitra berhasil! Akun Anda akan diverifikasi. Silakan <a href='login.php'>masuk</a>.";
                    $username_input = ""; // Bersihkan input setelah sukses
                    $role = "";
                } else {
                    $error = "Gagal mendaftar mitra: " . $stmt->error;
                }
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Akun Baru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .container { margin-top: 10vh; }
        .shadow { box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important; }
    </style>
</head>

<body class="bg-light">

<div class="container">
    <div class="mx-auto p-4 bg-white rounded shadow" style="max-width: 450px;">
        <div class="text-center mb-4">
            <i class="bi bi-person-plus-fill fs-1 text-primary"></i>
            <h3 class="mt-2">Daftar Akun Baru</h3>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i><?= $success ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-person me-2"></i>Username</label>
                <input name="username" class="form-control" value="<?= $username_input ?>" required autocomplete="off">
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-lock me-2"></i>Password</label>
                <input name="password" type="password" class="form-control" required>
            </div>

            <div class="mb-4">
                <label class="form-label"><i class="bi bi-tag me-2"></i>Daftar Sebagai</label>
                <select name="role" class="form-select" required>
                    <option value="">-- Pilih Role --</option>
                    <option value="pelanggan" <?= ($role === 'pelanggan') ? 'selected' : '' ?>>Pelanggan</option>
                    <option value="mitra" <?= ($role === 'mitra') ? 'selected' : '' ?>>Mitra Laundry</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary w-100 btn-lg">Daftar</button>
        </form>

        <p class="mt-4 text-center">
            Sudah punya akun? <a href="login.php" class="text-decoration-none">Masuk di sini</a>
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>