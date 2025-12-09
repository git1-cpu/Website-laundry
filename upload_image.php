<?php
// php/utils/upload_image.php

function upload_image($inputName, $targetDir = "../assets/img/laundry/", $oldFile = null)
{
    // Tidak ada file baru → return file lama
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return [true, $oldFile]; 
    }

    $file = $_FILES[$inputName];
    $fileName = $file['name'];
    $fileTmp  = $file['tmp_name'];
    $fileErr  = $file['error'];
    $fileSize = $file['size'];

    // Error upload
    if ($fileErr !== UPLOAD_ERR_OK) {
        return [false, "Terjadi kesalahan saat upload file (Error Code: $fileErr)"];
    }

    // Valid extension
    $validExt = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (!in_array($ext, $validExt)) {
        return [false, "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP"];
    }

    // Validasi ukuran file (maks 2MB)
    if ($fileSize > 1024 * 1024) {
        return [false, "Ukuran file terlalu besar. Maks 2 MB"];
    }

    // Nama file unik
    $newName = time() . "_" . uniqid() . "." . $ext;

    // Pastikan folder ada
    $targetDir = rtrim($targetDir, '/') . '/';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $uploadPath = $targetDir . $newName;

    // Pindahkan file
    if (!move_uploaded_file($fileTmp, $uploadPath)) {
        return [false, "Gagal menyimpan file ke folder upload"];
    }

    // Hapus foto lama jika ada
    if ($oldFile && file_exists($targetDir . $oldFile)) {
        unlink($targetDir . $oldFile);
    }

    return [true, $newName];
}
