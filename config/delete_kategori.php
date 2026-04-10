<?php
// api/delete_kategori.php
require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$kategori = $data['kategori'] ?? '';
$menu_id = $data['menu_id'] ?? '';

if (empty($kategori) || empty($menu_id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Kategori dan menu ID diperlukan'
    ]);
    exit;
}

try {
    // Cek apakah kategori sedang digunakan
    $stmt = $pdo->prepare("SELECT id FROM perangkat WHERE kategori = ? AND menu_id = ? LIMIT 1");
    $stmt->execute([$kategori, $menu_id]);
    
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Kategori sedang digunakan oleh perangkat'
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM kategori WHERE kategori = ? AND menu_id = ?");
    $stmt->execute([$kategori, $menu_id]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Kategori berhasil dihapus'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menghapus kategori: ' . $e->getMessage()
    ]);
}
?>