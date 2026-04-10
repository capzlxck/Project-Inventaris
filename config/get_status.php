<?php
// api/get_status.php
require_once '../config/database.php';

try {
    $stmt = $pdo->query("SELECT status FROM status ORDER BY id ASC");
    $status = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo json_encode([
        'status' => 'success',
        'data' => $status
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal mengambil status: ' . $e->getMessage()
    ]);
}
?>