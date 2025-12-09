<?php
// php/utils/helpers.php

// Fungsi untuk membersihkan input agar aman dari SQL Injection dan XSS
function clean_input($data) {
    // Pastikan kita bekerja dengan string
    $data = (string)$data; 
    return htmlspecialchars(strip_tags(trim($data)));
}

// 1. Fungsi rupiah standar (hanya untuk angka)
function rupiah($angka) {
    // Jika input bukan angka (atau string yang tidak bisa diubah), kembalikan input awal
    if (!is_numeric($angka)) {
        return $angka;
    }
    // Cast input menjadi float sebelum format
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// 2. Fungsi untuk menampilkan harga yang fleksibel (misalnya, harga/satuan)
function formatHargaAwal($input_harga) {
    // Pastikan input diubah menjadi string dan dibersihkan dari potensi XSS
    $harga_bersih = clean_input($input_harga); // Gunakan clean_input yang sudah ada
    
    // Cek apakah input mengandung string non-numerik yang mengindikasikan satuan/metode hitung
    if (preg_match('/[^0-9\.,]/', str_replace(['Rp ', ' '], '', $harga_bersih))) {
        // Jika mengandung karakter non-angka (seperti /kg), tampilkan apa adanya
        return 'Rp ' . $harga_bersih;
    }
    
    // Jika hanya angka, format sebagai rupiah standar
    return rupiah($harga_bersih);
}

// Fungsi redirect cepat
function redirect($url) {
    header("Location: $url");
    exit;
}

// Fungsi untuk memeriksa apakah user login (digunakan admin/mitra)
function cek_login($role) {
    // PENTING: session_start() HARUS dipanggil di awal script utama.
    // Asumsikan session_start() sudah dipanggil di file utama.
    
    // Periksa role yang sesuai (misal: 'admin_id' atau 'mitra_id')
    if (!isset($_SESSION[$role . '_id'])) {
        // Tentukan path redirect yang benar, disarankan menggunakan root path
        $redirect_url = '/auth/login_' . $role . '.php'; 
        header('Location: ' . $redirect_url);
        exit;
    }

    // Mengembalikan ID user yang sedang login
    return $_SESSION[$role . '_id'];
}
// TIDAK ADA TAG PENUTUP ?>