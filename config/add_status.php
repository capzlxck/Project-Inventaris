<?php
// api/add_status.php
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
    // Cek apakah status sudah ada
    $stmt = $pdo->prepare("SELECT id FROM status WHERE status = ?");
    $stmt->execute([$status]);
    
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Status sudah ada'
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("INSERT INTO status (status) VALUES (?)");
    $stmt->execute([$status]);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Status berhasil ditambahkan'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Gagal menambah status: ' . $e->getMessage()
    ]);
}
?>