<?php
if (!isset($conn) || $conn->connect_error) {
    // Jika koneksi gagal, hentikan eksekusi cron
    return;
}

// 2. Tentukan lokasi file log (Relatif terhadap direktori file ini: /php/cron/)
$logFile = __DIR__ . '/last_update.txt';

// 3. Inisialisasi file log jika belum ada
if (!file_exists($logFile)) {
    // Set tanggal log ke kemarin agar query segera dijalankan
    file_put_contents($logFile, date('Y-m-d', strtotime('-1 day')));
}

// 4. Baca tanggal update terakhir dan tanggal hari ini
$lastUpdate = trim(file_get_contents($logFile));
$today = date('Y-m-d');

// 5. Jalankan update jika tanggal terakhir < tanggal hari ini (hanya sekali sehari)
if ($lastUpdate < $today) {
    // Query yang aman untuk menonaktifkan promosi yang tanggal selesainya sudah lewat
    $conn->query("
        UPDATE promosi
        SET aktif = 0 
        WHERE tanggal_selesai < CURDATE()
    ");

    // Tulis tanggal hari ini ke file log
    file_put_contents($logFile, $today);
}

// JANGAN gunakan tag penutup ?> 