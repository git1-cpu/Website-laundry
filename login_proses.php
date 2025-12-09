<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

$username = $_POST['username'];
$password = $_POST['password'];

$stmt = $conn->prepare("SELECT * FROM users WHERE username=? AND role='pelanggan'");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

$user = $result->fetch_assoc();

if (!$user) {
    header("Location: login.php?error=Username tidak ditemukan");
    exit;
}

if (!password_verify($password, $user['password'])) {
    header("Location: login.php?error=Password salah");
    exit;
}

// Simpan session
$_SESSION['pelanggan_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = 'pelanggan';

// Redirect
header("Location: /laundry_kupang/php/pengunjung/detail_laundry.php");
exit;
