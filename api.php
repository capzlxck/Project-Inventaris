<?php
// api.php - API endpoint untuk komunikasi dengan frontend
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    switch($action) {
        // ==================== AUTHENTICATION ====================
        case 'login':
            login();
            break;
            
        // ==================== MENU MANAGEMENT ====================
        case 'getMenus':
            getMenus();
            break;
        case 'addMenu':
            addMenu();
            break;
        case 'deleteMenu':
            deleteMenu();
            break;
            
        // ==================== DEVICE MANAGEMENT ====================
        case 'getDevices':
            getDevices();
            break;
        case 'addDevice':
            addDevice();
            break;
        case 'updateDevice':
            updateDevice();
            break;
        case 'deleteDevice':
            deleteDevice();
            break;
            
        // ==================== STATUS MANAGEMENT (KEADAAN) ====================
        case 'getStatusList':
            getStatusList();
            break;
        case 'addStatus':
            addStatus();
            break;
        case 'deleteStatus':
            deleteStatus();
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Aksi tidak ditemukan']);
            break;
    }
} catch(Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

// ==================== AUTHENTICATION ====================
function login() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    $stmt = $conn->prepare("SELECT id, username, role FROM users WHERE username = ? AND password = MD5(?)");
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($user = $result->fetch_assoc()) {
        echo json_encode([
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Username atau password salah']);
    }
}

// ==================== MENU FUNCTIONS ====================
function getMenus() {
    global $conn;
    $result = $conn->query("SELECT menu_id as id, menu_name as name FROM menus ORDER BY created_at");
    $menus = [];
    while($row = $result->fetch_assoc()) {
        $menus[] = $row;
    }
    echo json_encode($menus);
}

function addMenu() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    $menuId = $data['id'];
    $menuName = $data['name'];
    
    $check = $conn->prepare("SELECT menu_id FROM menus WHERE menu_id = ?");
    $check->bind_param("s", $menuId);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Menu sudah ada']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO menus (menu_id, menu_name) VALUES (?, ?)");
    $stmt->bind_param("ss", $menuId, $menuName);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Menu berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function deleteMenu() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    $menuId = $data['id'];
    
    $check = $conn->prepare("SELECT id FROM devices WHERE menu_id = ?");
    $check->bind_param("s", $menuId);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Menu masih memiliki data perangkat, hapus data terlebih dahulu']);
        return;
    }
    
    $stmt = $conn->prepare("DELETE FROM menus WHERE menu_id = ?");
    $stmt->bind_param("s", $menuId);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Menu berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

// ==================== DEVICE FUNCTIONS ====================
function getDevices() {
    global $conn;
    $menuId = isset($_GET['menu_id']) ? $_GET['menu_id'] : '';
    
    if(empty($menuId)) {
        echo json_encode([]);
        return;
    }
    
    $stmt = $conn->prepare("SELECT 
        kode_barang as kode, 
        nama_barang as namaBarang, 
        merk, 
        type, 
        jumlah, 
        keadaan, 
        sumber, 
        tahun 
        FROM devices WHERE menu_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("s", $menuId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $devices = [];
    while($row = $result->fetch_assoc()) {
        $devices[] = $row;
    }
    
    echo json_encode($devices);
}

function addDevice() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $menuId = $data['menu_id'];
    $kode = $data['kode'];
    $namaBarang = $data['namaBarang'];
    $merk = $data['merk'];
    $type = $data['type'];
    $jumlah = $data['jumlah'];
    $keadaan = $data['keadaan'];
    $sumber = $data['sumber'];
    $tahun = !empty($data['tahun']) ? $data['tahun'] : null;
    $catatan = isset($data['catatan']) ? $data['catatan'] : null;
    
    $check = $conn->prepare("SELECT id FROM devices WHERE menu_id = ? AND kode_barang = ?");
    $check->bind_param("ss", $menuId, $kode);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Kode barang sudah ada']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO devices 
        (menu_id, kode_barang, nama_barang, merk, type, jumlah, keadaan, sumber, tahun, catatan) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssissss", $menuId, $kode, $namaBarang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function updateDevice() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $menuId = $data['menu_id'];
    $oldKode = $data['old_kode'];
    $newKode = $data['kode'];
    $namaBarang = $data['namaBarang'];
    $merk = $data['merk'];
    $type = $data['type'];
    $jumlah = $data['jumlah'];
    $keadaan = $data['keadaan'];
    $sumber = $data['sumber'];
    $tahun = !empty($data['tahun']) ? $data['tahun'] : null;
    $catatan = isset($data['catatan']) ? $data['catatan'] : null;
    
    if($oldKode !== $newKode) {
        $check = $conn->prepare("SELECT id FROM devices WHERE menu_id = ? AND kode_barang = ?");
        $check->bind_param("ss", $menuId, $newKode);
        $check->execute();
        $check->store_result();
        
        if($check->num_rows > 0) {
            echo json_encode(['success' => false, 'error' => 'Kode barang sudah ada']);
            return;
        }
    }
    
    $stmt = $conn->prepare("UPDATE devices SET 
        kode_barang = ?, 
        nama_barang = ?, 
        merk = ?, 
        type = ?, 
        jumlah = ?, 
        keadaan = ?, 
        sumber = ?, 
        tahun = ?,
        catatan = ?
        WHERE menu_id = ? AND kode_barang = ?");
    $stmt->bind_param("ssssissssss", 
        $newKode, $namaBarang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan, $menuId, $oldKode);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil diupdate']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function deleteDevice() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $menuId = $data['menu_id'];
    $kode = $data['kode'];
    
    $stmt = $conn->prepare("DELETE FROM devices WHERE menu_id = ? AND kode_barang = ?");
    $stmt->bind_param("ss", $menuId, $kode);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

// ==================== STATUS FUNCTIONS ====================
function getStatusList() {
    global $conn;
    $result = $conn->query("SELECT status_name as name FROM status_list ORDER BY id");
    $statuses = [];
    while($row = $result->fetch_assoc()) {
        $statuses[] = $row['name'];
    }
    echo json_encode($statuses);
}

function addStatus() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    $statusName = $data['name'];
    
    $check = $conn->prepare("SELECT id FROM status_list WHERE status_name = ?");
    $check->bind_param("s", $statusName);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Status sudah ada']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO status_list (status_name) VALUES (?)");
    $stmt->bind_param("s", $statusName);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Status berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function deleteStatus() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    $statusName = $data['name'];
    
    $check = $conn->prepare("SELECT id FROM devices WHERE keadaan = ?");
    $check->bind_param("s", $statusName);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Status masih digunakan oleh perangkat']);
        return;
    }
    
    $stmt = $conn->prepare("DELETE FROM status_list WHERE status_name = ?");
    $stmt->bind_param("s", $statusName);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Status berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}
?>