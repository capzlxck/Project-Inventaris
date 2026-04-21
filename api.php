<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Konfigurasi database
$host = 'localhost';
$dbname = 'inventaris_labkom';
$username = 'root'; // default Laragon: root
$password = ''; // default Laragon: password kosong

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die(json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]));
}

$action = $_GET['action'] ?? '';

// ==================== MENU ====================
if ($action === 'getMenus') {
    $stmt = $pdo->query("SELECT * FROM menus ORDER BY created_at");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === 'addMenu') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    $name = $data['name'] ?? '';
    
    if (!$id || !$name) {
        echo json_encode(['success' => false, 'error' => 'ID dan Name diperlukan']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO menus (id, name) VALUES (?, ?)");
        $stmt->execute([$id, $name]);
        echo json_encode(['success' => true, 'message' => 'Menu berhasil ditambahkan']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'deleteMenu') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'ID diperlukan']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Menu berhasil dihapus']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ==================== DEVICES ====================
if ($action === 'getDevices') {
    $menu_id = $_GET['menu_id'] ?? '';
    
    if (!$menu_id) {
        echo json_encode([]);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM devices WHERE menu_id = ? ORDER BY created_at");
    $stmt->execute([$menu_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === 'addDevice') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $menu_id = $data['menu_id'] ?? '';
    $kode = $data['kode'] ?? '';
    $namaBarang = $data['namaBarang'] ?? '';
    $merk = $data['merk'] ?? '';
    $type = $data['type'] ?? '';
    $jumlah = $data['jumlah'] ?? 1;
    $keadaan = $data['keadaan'] ?? '';
    $sumber = $data['sumber'] ?? '';
    $tahun = $data['tahun'] ?? null;
    $catatan = $data['catatan'] ?? '';
    
    if (!$menu_id || !$kode || !$namaBarang || !$merk || !$type || !$keadaan || !$sumber) {
        echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO devices (menu_id, kode, nama_barang, merk, type, jumlah, keadaan, sumber, tahun, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$menu_id, $kode, $namaBarang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan]);
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil ditambahkan']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'updateDevice') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $menu_id = $data['menu_id'] ?? '';
    $old_kode = $data['old_kode'] ?? '';
    $kode = $data['kode'] ?? '';
    $namaBarang = $data['namaBarang'] ?? '';
    $merk = $data['merk'] ?? '';
    $type = $data['type'] ?? '';
    $jumlah = $data['jumlah'] ?? 1;
    $keadaan = $data['keadaan'] ?? '';
    $sumber = $data['sumber'] ?? '';
    $tahun = $data['tahun'] ?? null;
    $catatan = $data['catatan'] ?? '';
    
    try {
        $stmt = $pdo->prepare("UPDATE devices SET kode = ?, nama_barang = ?, merk = ?, type = ?, jumlah = ?, keadaan = ?, sumber = ?, tahun = ?, catatan = ? WHERE menu_id = ? AND kode = ?");
        $stmt->execute([$kode, $namaBarang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan, $menu_id, $old_kode]);
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil diupdate']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'deleteDevice') {
    $data = json_decode(file_get_contents('php://input'), true);
    $menu_id = $data['menu_id'] ?? '';
    $kode = $data['kode'] ?? '';
    
    try {
        $stmt = $pdo->prepare("DELETE FROM devices WHERE menu_id = ? AND kode = ?");
        $stmt->execute([$menu_id, $kode]);
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil dihapus']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ==================== LOGIN ====================
if ($action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = MD5(?)");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo json_encode([
            'success' => true,
            'user' => [
                'username' => $user['username'],
                'role' => $user['role'],
                'nama_lengkap' => $user['nama_lengkap']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Username atau password salah']);
    }
    exit;
}

// ==================== PENDING REQUESTS ====================
if ($action === 'getPendingRequests') {
    $stmt = $pdo->query("SELECT * FROM pending_requests WHERE status = 'pending' ORDER BY created_at DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($action === 'addPendingRequest') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("INSERT INTO pending_requests (kode, nama_barang, merk, type, jumlah, keadaan, sumber, tahun, catatan, tanggal) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $data['kode'], $data['namaBarang'], $data['merk'], $data['type'],
        $data['jumlah'], $data['keadaan'], $data['sumber'], $data['tahun'] ?? null,
        $data['catatan'] ?? '', date('d/m/Y H:i:s')
    ]);
    
    echo json_encode(['success' => true, 'message' => 'Permintaan berhasil dikirim']);
    exit;
}

if ($action === 'updatePendingRequest') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE pending_requests SET status = ? WHERE id = ?");
    $stmt->execute([$data['status'], $id]);
    
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'deletePendingRequest') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? '';
    
    $stmt = $pdo->prepare("DELETE FROM pending_requests WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true]);
    exit;
}

// Jika action tidak ditemukan
echo json_encode(['success' => false, 'error' => 'Action tidak ditemukan']);
?>