<?php
// php/admin/login_admin.php
session_start();

// Jika admin sudah login, redirect ke halaman verifikasi mitra
if (isset($_SESSION['id_admin'])) {
   header("Location: /laundry_kupang/php/admin/dashboard.php");
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';

$message = "";

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = htmlspecialchars($_POST['username']);
    $password = $_POST['password'];

    // Query untuk cek admin
    $stmt = $conn->prepare("SELECT id_admin, password FROM admin WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();
        // Asumsikan password di-hash dengan password_hash()
        if (password_verify($password, $admin['password'])) {
            $_SESSION['id_admin'] = $admin['id_admin'];  // FIX: gunakan id_admin, bukan id
            $_SESSION['username'] = $username;
            header("Location: /laundry_kupang/php/admin/dashboard.php"); // Redirect ke halaman verifikasi mitra
            exit;
        } else {
            $message = "Password salah!";
        }
    } else {
        $message = "Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Laundry Kupang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        .login-card h2 {
            text-align: center;
            color: #343a40;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }
        .form-floating {
            margin-bottom: 1rem;
        }
        .btn-login {
            background: linear-gradient(135deg, #007bff, #6610f2);
            border: none;
            border-radius: 10px;
            padding: 0.75rem;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: transform 0.2s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            color: white;
        }
        .alert {
            border-radius: 10px;
            font-weight: 500;
        }
    </style>
</head>
<body>

<div class="login-card">
    <h2><i class="bi bi-shield-lock-fill text-primary"></i> Login Admin</h2>

    <?php if ($message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle"></i> <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-floating">
            <input type="text" name="username" class="form-control" id="username" placeholder="Username" required>
            <label for="username"><i class="bi bi-person"></i> Username</label>
        </div>

        <div class="form-floating">
            <input type="password" name="password" class="form-control" id="password" placeholder="Password" required>
            <label for="password"><i class="bi bi-lock"></i> Password</label>
        </div>

        <button type="submit" class="btn btn-login">
            <i class="bi bi-box-arrow-in-right"></i> Login
        </button>
    </form>

    <p class="text-center mt-3">
        <small class="text-muted">Setelah login, Anda akan diarahkan ke halaman verifikasi mitra.</small>
    </p>
    
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
