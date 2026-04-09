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
            
        // ==================== CATEGORY MANAGEMENT ====================
        case 'getCategories':
            getCategories();
            break;
        case 'addCategory':
            addCategory();
            break;
        case 'deleteCategory':
            deleteCategory();
            break;
            
        // ==================== STATUS MANAGEMENT ====================
        case 'getStatusList':
            getStatusList();
            break;
        case 'addStatus':
            addStatus();
            break;
        case 'deleteStatus':
            deleteStatus();
            break;
            
        // ==================== REPORT & STATISTICS ====================
        case 'getAllDevices':
            getAllDevices();
            break;
        case 'getStatistics':
            getStatistics();
            break;
            
        // ==================== AUTHENTICATION ====================
        case 'login':
            login();
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Aksi tidak ditemukan']);
            break;
    }
} catch(Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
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
    
    // Cek apakah menu sudah ada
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
    
    // Cek apakah menu memiliki data devices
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
    
    $stmt = $conn->prepare("SELECT kode_barang as kode, kategori, nama_item as merk, spesifikasi as spek, catatan, status, garansi, tgl_pembelian as tglBeli FROM devices WHERE menu_id = ? ORDER BY created_at DESC");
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
    $nama = $data['merk'];
    $kategori = $data['kategori'];
    $status = $data['status'];
    $spesifikasi = $data['spek'] ?? null;
    $catatan = $data['catatan'] ?? null;
    $garansi = ($data['garansi'] ?? '-') !== '-' ? $data['garansi'] : null;
    $tglBeli = ($data['tglBeli'] ?? '-') !== '-' ? $data['tglBeli'] : null;
    
    // Cek apakah kode sudah ada
    $check = $conn->prepare("SELECT id FROM devices WHERE menu_id = ? AND kode_barang = ?");
    $check->bind_param("ss", $menuId, $kode);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Kode barang sudah ada']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO devices (menu_id, kode_barang, nama_item, kategori, status, spesifikasi, catatan, garansi, tgl_pembelian) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssss", $menuId, $kode, $nama, $kategori, $status, $spesifikasi, $catatan, $garansi, $tglBeli);
    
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
    $nama = $data['merk'];
    $kategori = $data['kategori'];
    $status = $data['status'];
    $spesifikasi = $data['spek'] ?? null;
    $catatan = $data['catatan'] ?? null;
    $garansi = ($data['garansi'] ?? '-') !== '-' ? $data['garansi'] : null;
    $tglBeli = ($data['tglBeli'] ?? '-') !== '-' ? $data['tglBeli'] : null;
    
    // Jika kode berubah, cek duplikasi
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
    
    $stmt = $conn->prepare("UPDATE devices SET kode_barang = ?, nama_item = ?, kategori = ?, status = ?, spesifikasi = ?, catatan = ?, garansi = ?, tgl_pembelian = ? WHERE menu_id = ? AND kode_barang = ?");
    $stmt->bind_param("ssssssssss", $newKode, $nama, $kategori, $status, $spesifikasi, $catatan, $garansi, $tglBeli, $menuId, $oldKode);
    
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

// ==================== CATEGORY FUNCTIONS ====================
function getCategories() {
    global $conn;
    $menuId = isset($_GET['menu_id']) ? $_GET['menu_id'] : '';
    
    if(empty($menuId)) {
        echo json_encode([]);
        return;
    }
    
    $stmt = $conn->prepare("SELECT category_name as name FROM categories WHERE menu_id = ? ORDER BY category_name");
    $stmt->bind_param("s", $menuId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $categories = [];
    while($row = $result->fetch_assoc()) {
        $categories[] = $row['name'];
    }
    
    echo json_encode($categories);
}

function addCategory() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $menuId = $data['menu_id'];
    $categoryName = $data['name'];
    
    // Cek apakah kategori sudah ada
    $check = $conn->prepare("SELECT id FROM categories WHERE menu_id = ? AND category_name = ?");
    $check->bind_param("ss", $menuId, $categoryName);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Kategori sudah ada']);
        return;
    }
    
    $stmt = $conn->prepare("INSERT INTO categories (menu_id, category_name) VALUES (?, ?)");
    $stmt->bind_param("ss", $menuId, $categoryName);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Kategori berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}

function deleteCategory() {
    global $conn;
    $data = json_decode(file_get_contents('php://input'), true);
    
    $menuId = $data['menu_id'];
    $categoryName = $data['name'];
    
    // Cek apakah kategori digunakan
    $check = $conn->prepare("SELECT id FROM devices WHERE menu_id = ? AND kategori = ?");
    $check->bind_param("ss", $menuId, $categoryName);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        echo json_encode(['success' => false, 'error' => 'Kategori masih digunakan oleh perangkat']);
        return;
    }
    
    $stmt = $conn->prepare("DELETE FROM categories WHERE menu_id = ? AND category_name = ?");
    $stmt->bind_param("ss", $menuId, $categoryName);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Kategori berhasil dihapus']);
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
    
    // Cek apakah status sudah ada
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
    
    // Cek apakah status digunakan
    $check = $conn->prepare("SELECT id FROM devices WHERE status = ?");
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

// ==================== REPORT FUNCTIONS ====================
function getAllDevices() {
    global $conn;
    $stmt = $conn->query("
        SELECT d.*, m.menu_name as menu_name 
        FROM devices d 
        JOIN menus m ON d.menu_id = m.menu_id 
        ORDER BY d.created_at DESC
    ");
    $devices = [];
    while($row = $stmt->fetch_assoc()) {
        $devices[] = [
            'kode' => $row['kode_barang'],
            'kategori' => $row['kategori'],
            'merk' => $row['nama_item'],
            'spek' => $row['spesifikasi'],
            'catatan' => $row['catatan'],
            'status' => $row['status'],
            'garansi' => $row['garansi'],
            'tglBeli' => $row['tgl_pembelian'],
            'menu_name' => $row['menu_name']
        ];
    }
    echo json_encode($devices);
}

function getStatistics() {
    global $conn;
    
    // Get total devices
    $result = $conn->query("SELECT COUNT(*) as total FROM devices");
    $total = $result->fetch_assoc();
    
    // Get devices by status
    $byStatus = [];
    $result = $conn->query("SELECT status, COUNT(*) as count FROM devices GROUP BY status");
    while($row = $result->fetch_assoc()) {
        $byStatus[] = $row;
    }
    
    // Get devices by category
    $byCategory = [];
    $result = $conn->query("SELECT kategori, COUNT(*) as count FROM devices GROUP BY kategori");
    while($row = $result->fetch_assoc()) {
        $byCategory[] = $row;
    }
    
    // Get devices with expiring warranty (next 90 days)
    $result = $conn->query("
        SELECT COUNT(*) as count FROM devices 
        WHERE garansi IS NOT NULL 
        AND garansi BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)
    ");
    $warrantyExpiring = $result->fetch_assoc();
    
    echo json_encode([
        'total' => $total['total'],
        'byStatus' => $byStatus,
        'byCategory' => $byCategory,
        'warrantyExpiring' => $warrantyExpiring['count']
    ]);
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
    
    if($user = $result->fetch_assoc()) {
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
?>