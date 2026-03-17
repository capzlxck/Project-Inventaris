<?php
// api/get_menus.php
require_once '../config/database.php';

try {
    $stmt = $pdo->query("SELECT menu_id, menu_name FROM menus ORDER BY id ASC");
    $menus = $stmt->fetchAll();
    
    echo json_encode($menus);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal mengambil menu: ' . $e->getMessage()
    ]);
}
?>