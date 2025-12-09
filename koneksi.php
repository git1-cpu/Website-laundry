<?php
// file: /laundry_kupang/php/config/koneksi.php

// 1. Setting koneksi database
$host = 'localhost';
$user = 'root'; // PASTIKAN USERNAME BENAR
$pass = '';     // PASTIKAN PASSWORD BENAR
$db   = 'laundry_kupang'; // PASTIKAN NAMA DATABASE BENAR

// 2. Membuat koneksi
$conn = new mysqli($host, $user, $pass, $db);

// 3. Cek koneksi
if ($conn->connect_error) {
    // Gunakan die() hanya jika ini script utama, atau throw error di lingkungan produksi
    die('Koneksi gagal: ' . $conn->connect_error);
}

// 4. Set charset untuk menghindari error karakter
$conn->set_charset('utf8');


// 5. Logic AUTO-CRON (Perhatian pada Path dan Output file cron!)
// Lokasi file: /laundry_kupang/php/cron/auto_update_promo.php
$cron_file = __DIR__ . '/../cron/auto_update_promo.php';

// Pastikan file cron ada, dan file cron tersebut TIDAK MENGHASILKAN OUTPUT APA PUN
if (file_exists($cron_file)) {
    // Gunakan require_once atau include_once tergantung kebutuhan
    // include_once lebih aman jika file mungkin dipanggil lebih dari satu kali
    include_once $cron_file;
}

// TIDAK ADA TAG PENUTUP ?> 