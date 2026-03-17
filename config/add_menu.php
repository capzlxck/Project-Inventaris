<?php
// api/add_menu.php
require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$menu_id = $data['menu_id'] ?? '';
$menu_name = $data['menu_name'] ?? '';

if (empty($menu_id) || empty($menu_name)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Menu ID dan nama menu diperlukan'
    ]);
    exit;
}

try {
    // Cek apakah menu sudah ada
    $stmt = $pdo->prepare("SELECT id FROM menus WHERE menu_id = ?");
    $stmt->execute([$menu_id]);
    
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Menu ID sudah ada'
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO menus (menu_id, menu_name) VALUES (?, ?)");
    $stmt->execute([$menu_id, $menu_name]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Menu berhasil ditambahkan'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menambah menu: ' . $e->getMessage()
    ]);
}
?>