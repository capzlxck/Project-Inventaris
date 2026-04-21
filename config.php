<?php
// config.php - Konfigurasi database
$host = 'localhost';
$username = 'root'; // Ganti dengan username MySQL Anda
$password = ''; // Ganti dengan password MySQL Anda
$database = 'inventaris_labkom';

// Membuat koneksi
$conn = new mysqli($host, $username, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'error' => 'Koneksi database gagal: ' . $conn->connect_error]));
}

// Set charset ke UTF-8
$conn->set_charset("utf8");
?>