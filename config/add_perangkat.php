<?php
// api/add_perangkat.php
require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);

$kode_barang = $data['kode_barang'] ?? '';
$nama_item = $data['nama_item'] ?? '';
$kategori = $data['kategori'] ?? '';
$status = $data['status'] ?? '';
$spesifikasi = $data['spesifikasi'] ?? '';
$catatan = $data['catatan'] ?? '';
$garansi = $data['garansi'] ?? null;
$tgl_beli = $data['tgl_beli'] ?? null;
$menu_id = $data['menu_id'] ?? '';

if (empty($kode_barang) || empty($nama_item) || empty($kategori) || empty($status) || empty($menu_id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Data tidak lengkap'
    ]);
    exit;
}

try {
    // Cek apakah kode barang sudah ada di menu yang sama
    $stmt = $pdo->prepare("SELECT id FROM perangkat WHERE kode_barang = ? AND menu_id = ?");
    $stmt->execute([$kode_barang, $menu_id]);
    
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Kode barang sudah digunakan di menu ini'
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO perangkat (kode_barang, nama_item, kategori, status, spesifikasi, catatan, garansi, tgl_beli, menu_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$kode_barang, $nama_item, $kategori, $status, $spesifikasi, $catatan, $garansi, $tgl_beli, $menu_id]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Perangkat berhasil ditambahkan'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menambah perangkat: ' . $e->getMessage()
    ]);
}
?>