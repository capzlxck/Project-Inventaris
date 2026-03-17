<?php
// api/add_kategori.php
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
    // Cek apakah kategori sudah ada di menu yang sama
    $stmt = $pdo->prepare("SELECT id FROM kategori WHERE kategori = ? AND menu_id = ?");
    $stmt->execute([$kategori, $menu_id]);
    
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Kategori sudah ada di menu ini'
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO kategori (kategori, menu_id) VALUES (?, ?)");
    $stmt->execute([$kategori, $menu_id]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Kategori berhasil ditambahkan'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menambah kategori: ' . $e->getMessage()
    ]);
}
?>