<?php
// api/get_kategori.php
require_once '../config/database.php';

$menu_id = $_GET['menu_id'] ?? '';

if (empty($menu_id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Menu ID diperlukan'
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT kategori FROM kategori WHERE menu_id = ? ORDER BY id ASC");
    $stmt->execute([$menu_id]);
    $kategori = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'status' => 'success',
        'data' => $kategori
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal mengambil kategori: ' . $e->getMessage()
    ]);
}
?>