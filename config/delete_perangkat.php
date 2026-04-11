<?php
// api/delete_perangkat.php
require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$kode_barang = $data['kode_barang'] ?? '';
$menu_id = $data['menu_id'] ?? '';

if (empty($kode_barang) || empty($menu_id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Kode barang dan menu ID diperlukan'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM perangkat WHERE kode_barang = ? AND menu_id = ?");
    $stmt->execute([$kode_barang, $menu_id]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Perangkat berhasil dihapus'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menghapus perangkat: ' . $e->getMessage()
    ]);
}
?>