<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['id_mitra'])) {
    die("Unauthorized");
}

$mitra_id = $_SESSION['id_mitra'];

// === BENAR ===
// Sesuai dengan JS: lat=... & lng=...
$lat = $_POST['lat'];
$lng = $_POST['lng'];

// Validasi sederhana
if ($lat == "" || $lng == "") {
    die("Invalid coordinates");
}

$stmt = $conn->prepare("
    UPDATE mitra_laundry 
    SET latitude = ?, longitude = ?
    WHERE id_mitra = ?
");
$stmt->bind_param("ddi", $lat, $lng, $mitra_id);

if ($stmt->execute()) {
    echo "OK";
} else {
    echo "ERR";
}
