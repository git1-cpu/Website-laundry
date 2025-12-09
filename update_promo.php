<?php
require_once __DIR__ . '/../config/koneksi.php';

$conn->query("
    UPDATE promosi
    SET aktif = 0 
    WHERE tanggal_selesai < CURDATE()
");

echo "Promo expired dinonaktifkan.";
