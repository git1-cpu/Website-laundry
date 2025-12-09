<?php
require_once __DIR__ . '/../config/koneksi.php';

$username = 'admin';
$password = password_hash('passwordku123', PASSWORD_DEFAULT); // hash otomatis aman
$nama = 'Administrator';

$stmt = $conn->prepare("INSERT INTO admin (username, password, nama, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("sss", $username, $password, $nama);
$stmt->execute();

echo "Akun admin berhasil dibuat!";
