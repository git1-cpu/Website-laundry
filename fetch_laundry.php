<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/koneksi.php';

// Selalu kembalikan array kosong agar tidak ada laundry yang tampil
$response = [
    'status' => 'success',
    'data' => [],
    'message' => 'Tidak ada laundry yang ditampilkan.'
];

echo json_encode($response);
