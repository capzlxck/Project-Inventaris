<?php
<<<<<<< HEAD
// ======================================================
// API Inventaris Lab Komputer - Universitas Uniska
// ======================================================

=======
// api.php - API endpoint untuk komunikasi dengan frontend
>>>>>>> 1c0eb573699654be2ccb648d73577cb5684e0f8f
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

<<<<<<< HEAD
// Konfigurasi Database
$host = 'localhost';
$dbname = 'inventaris_labkom';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die(json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]));
}

// Mendapatkan action dari request
$action = $_GET['action'] ?? '';

// Routing berdasarkan action
switch($action) {
    case 'login':
        handleLogin($pdo);
        break;
    case 'getAllDevices':
        getAllDevices($pdo);
        break;
    case 'addDeviceGlobal':
        addDeviceGlobal($pdo);
        break;
    case 'updateDeviceGlobal':
        updateDeviceGlobal($pdo);
        break;
    case 'deleteDeviceGlobal':
        deleteDeviceGlobal($pdo);
        break;
    case 'getPermintaan':
        getPermintaan($pdo);
        break;
    case 'addPermintaan':
        addPermintaan($pdo);
        break;
    case 'updatePermintaan':
        updatePermintaan($pdo);
        break;
    case 'deletePermintaan':
        deletePermintaan($pdo);
        break;
    case 'terimaPermintaan':
        terimaPermintaan($pdo);
        break;
    case 'tolakPermintaan':
        tolakPermintaan($pdo);
        break;
    case 'getStatistik':
        getStatistik($pdo);
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Action tidak ditemukan']);
        break;
}

// ======================================================
// Fungsi Login
// ======================================================
function handleLogin($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $username = $input['username'] ?? '';
    $password = $input['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'error' => 'Username dan password diperlukan']);
        return;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = MD5(?)");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();
    
    if ($user) {
=======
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
>>>>>>> 1c0eb573699654be2ccb648d73577cb5684e0f8f
        echo json_encode([
            'success' => true,
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
<<<<<<< HEAD
                'role' => $user['role'],
                'nama_lengkap' => $user['nama_lengkap']
=======
                'role' => $user['role']
>>>>>>> 1c0eb573699654be2ccb648d73577cb5684e0f8f
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Username atau password salah']);
    }
}

<<<<<<< HEAD
// ======================================================
// Fungsi untuk mengambil semua perangkat
// ======================================================
function getAllDevices($pdo) {
    $stmt = $pdo->query("SELECT * FROM perangkat ORDER BY nama_barang");
    $devices = $stmt->fetchAll();
    echo json_encode($devices);
}

// ======================================================
// Fungsi untuk menambah perangkat
// ======================================================
function addDeviceGlobal($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $kode = $input['kode'] ?? '';
    $nama_barang = $input['namaBarang'] ?? '';
    $merk = $input['merk'] ?? '';
    $type = $input['type'] ?? '';
    $jumlah = $input['jumlah'] ?? 1;
    $keadaan = $input['keadaan'] ?? 'Baik';
    $sumber = $input['sumber'] ?? '';
    $tahun = $input['tahun'] ?? null;
    $catatan = $input['catatan'] ?? '';
    
    // Validasi
    if (empty($kode) || empty($nama_barang) || empty($merk) || empty($type) || empty($sumber)) {
        echo json_encode(['success' => false, 'error' => 'Semua field wajib diisi']);
        return;
    }
    
    // Cek apakah kode sudah ada
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM perangkat WHERE kode = ?");
    $stmt->execute([$kode]);
    if ($stmt->fetchColumn() > 0) {
=======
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
>>>>>>> 1c0eb573699654be2ccb648d73577cb5684e0f8f
        echo json_encode(['success' => false, 'error' => 'Kode barang sudah ada']);
        return;
    }
    
<<<<<<< HEAD
    $stmt = $pdo->prepare("INSERT INTO perangkat (kode, nama_barang, merk, type, jumlah, keadaan, sumber, tahun, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$kode, $nama_barang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil ditambahkan']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Gagal menambahkan perangkat']);
    }
}

// ======================================================
// Fungsi untuk update perangkat
// ======================================================
function updateDeviceGlobal($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $old_kode = $input['old_kode'] ?? '';
    $kode = $input['kode'] ?? '';
    $nama_barang = $input['namaBarang'] ?? '';
    $merk = $input['merk'] ?? '';
    $type = $input['type'] ?? '';
    $jumlah = $input['jumlah'] ?? 1;
    $keadaan = $input['keadaan'] ?? 'Baik';
    $sumber = $input['sumber'] ?? '';
    $tahun = $input['tahun'] ?? null;
    $catatan = $input['catatan'] ?? '';
    
    if (empty($old_kode)) {
        echo json_encode(['success' => false, 'error' => 'Kode lama diperlukan']);
        return;
    }
    
    // Jika kode berubah, cek apakah kode baru sudah ada
    if ($old_kode !== $kode) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM perangkat WHERE kode = ? AND kode != ?");
        $stmt->execute([$kode, $old_kode]);
        if ($stmt->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'error' => 'Kode barang baru sudah ada']);
=======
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
>>>>>>> 1c0eb573699654be2ccb648d73577cb5684e0f8f
            return;
        }
    }
    
<<<<<<< HEAD
    $stmt = $pdo->prepare("UPDATE perangkat SET kode = ?, nama_barang = ?, merk = ?, type = ?, jumlah = ?, keadaan = ?, sumber = ?, tahun = ?, catatan = ? WHERE kode = ?");
    $result = $stmt->execute([$kode, $nama_barang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan, $old_kode]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil diupdate']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Gagal mengupdate perangkat']);
    }
}

// ======================================================
// Fungsi untuk hapus perangkat
// ======================================================
function deleteDeviceGlobal($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $kode = $input['kode'] ?? '';
    
    if (empty($kode)) {
        echo json_encode(['success' => false, 'error' => 'Kode barang diperlukan']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM perangkat WHERE kode = ?");
    $result = $stmt->execute([$kode]);
    
    if ($result && $stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Perangkat berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Perangkat tidak ditemukan']);
    }
}

// ======================================================
// Fungsi untuk mengambil semua permintaan
// ======================================================
function getPermintaan($pdo) {
    $status = $_GET['status'] ?? 'pending';
    $stmt = $pdo->prepare("SELECT * FROM permintaan WHERE status = ? ORDER BY tanggal_diajukan DESC");
    $stmt->execute([$status]);
    $permintaan = $stmt->fetchAll();
    echo json_encode($permintaan);
}

// ======================================================
// Fungsi untuk menambah permintaan
// ======================================================
function addPermintaan($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $kode = $input['kode'] ?? '';
    $nama_barang = $input['namaBarang'] ?? '';
    $merk = $input['merk'] ?? '';
    $type = $input['type'] ?? '';
    $jumlah = $input['jumlah'] ?? 1;
    $keadaan = $input['keadaan'] ?? 'Baik';
    $sumber = $input['sumber'] ?? '';
    $tahun = $input['tahun'] ?? null;
    $catatan = $input['catatan'] ?? '';
    
    $stmt = $pdo->prepare("INSERT INTO permintaan (kode, nama_barang, merk, type, jumlah, keadaan, sumber, tahun, catatan, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
    $result = $stmt->execute([$kode, $nama_barang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Permintaan berhasil diajukan']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Gagal mengajukan permintaan']);
    }
}

// ======================================================
// Fungsi untuk update permintaan
// ======================================================
function updatePermintaan($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? 0;
    $kode = $input['kode'] ?? '';
    $nama_barang = $input['namaBarang'] ?? '';
    $merk = $input['merk'] ?? '';
    $type = $input['type'] ?? '';
    $jumlah = $input['jumlah'] ?? 1;
    $keadaan = $input['keadaan'] ?? 'Baik';
    $sumber = $input['sumber'] ?? '';
    $tahun = $input['tahun'] ?? null;
    $catatan = $input['catatan'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE permintaan SET kode = ?, nama_barang = ?, merk = ?, type = ?, jumlah = ?, keadaan = ?, sumber = ?, tahun = ?, catatan = ? WHERE id = ? AND status = 'pending'");
    $result = $stmt->execute([$kode, $nama_barang, $merk, $type, $jumlah, $keadaan, $sumber, $tahun, $catatan, $id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Permintaan berhasil diupdate']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Gagal mengupdate permintaan']);
    }
}

// ======================================================
// Fungsi untuk hapus permintaan
// ======================================================
function deletePermintaan($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? 0;
    
    $stmt = $pdo->prepare("DELETE FROM permintaan WHERE id = ? AND status = 'pending'");
    $result = $stmt->execute([$id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Permintaan berhasil dihapus']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Gagal menghapus permintaan']);
    }
}

// ======================================================
// Fungsi untuk menerima permintaan
// ======================================================
function terimaPermintaan($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? 0;
    
    // Mulai transaction
    $pdo->beginTransaction();
    
    try {
        // Ambil data permintaan
        $stmt = $pdo->prepare("SELECT * FROM permintaan WHERE id = ? AND status = 'pending'");
        $stmt->execute([$id]);
        $permintaan = $stmt->fetch();
        
        if (!$permintaan) {
            throw new Exception('Permintaan tidak ditemukan');
        }
        
        // Cek apakah kode sudah ada di perangkat
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM perangkat WHERE kode = ?");
        $stmt->execute([$permintaan['kode']]);
        if ($stmt->fetchColumn() > 0) {
            throw new Exception('Kode barang sudah ada di inventaris');
        }
        
        // Tambahkan ke perangkat
        $stmt = $pdo->prepare("INSERT INTO perangkat (kode, nama_barang, merk, type, jumlah, keadaan, sumber, tahun, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $permintaan['kode'],
            $permintaan['nama_barang'],
            $permintaan['merk'],
            $permintaan['type'],
            $permintaan['jumlah'],
            $permintaan['keadaan'],
            $permintaan['sumber'],
            $permintaan['tahun'],
            $permintaan['catatan']
        ]);
        
        // Update status permintaan
        $stmt = $pdo->prepare("UPDATE permintaan SET status = 'diterima', tanggal_diproses = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Permintaan diterima dan barang ditambahkan']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}

// ======================================================
// Fungsi untuk menolak permintaan
// ======================================================
function tolakPermintaan($pdo) {
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? 0;
    
    $stmt = $pdo->prepare("UPDATE permintaan SET status = 'ditolak', tanggal_diproses = NOW() WHERE id = ? AND status = 'pending'");
    $result = $stmt->execute([$id]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Permintaan ditolak']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Gagal menolak permintaan']);
    }
}

// ======================================================
// Fungsi untuk mendapatkan statistik
// ======================================================
function getStatistik($pdo) {
    $stmt = $pdo->query("CALL sp_statistik_perangkat()");
    $statistik = $stmt->fetch();
    $stmt->nextRowset(); // Clear results
    
    // Statistik per tahun
    $stmtTahun = $pdo->query("SELECT tahun, COUNT(*) as jumlah FROM perangkat WHERE tahun IS NOT NULL GROUP BY tahun ORDER BY tahun");
    $perTahun = $stmtTahun->fetchAll();
    
    echo json_encode([
        'success' => true,
        'total' => $statistik['total'],
        'baik' => $statistik['baik'],
        'rusak' => $statistik['rusak'],
        'per_tahun' => $perTahun
    ]);
}

=======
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
>>>>>>> 1c0eb573699654be2ccb648d73577cb5684e0f8f
?>