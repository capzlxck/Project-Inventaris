<?php
// api/delete_status.php
require_once '../config/database.php';

$data = json_decode(file_get_contents('php://input'), true);
$status = $data['status'] ?? '';

if (empty($status)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Status diperlukan'
    ]);
    exit;
}

try {
    // Cek apakah status sedang digunakan
    $stmt = $pdo->prepare("SELECT id FROM perangkat WHERE status = ? LIMIT 1");
    $stmt->execute([$status]);
    
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Status sedang digunakan oleh perangkat'
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM status WHERE status = ?");
    $stmt->execute([$status]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Status berhasil dihapus'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menghapus status: ' . $e->getMessage()
    ]);
}
?>