<?php
// config/koneksi.php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'db_sistem_pemesanan';

// Membuat koneksi dengan MySQLi
$koneksi = new mysqli($host, $username, $password, $database);

// Cek koneksi
if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// Set charset
$koneksi->set_charset("utf8mb4");

// Fungsi untuk menjalankan query dengan prepared statement
function queryPrepared($sql, $params = [], $types = "") {
    global $koneksi;
    
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        die("Error prepare statement: " . $koneksi->error);
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    return $stmt;
}

// Fungsi untuk mengambil data dengan prepared statement
function selectPrepared($sql, $params = [], $types = "") {
    global $koneksi;
    
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        die("Error prepare statement: " . $koneksi->error);
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result;
}

// Fungsi untuk generate kode pesanan
function generateKodePesanan() {
    global $koneksi;
    $tgl = date('Ymd');
    $query = "SELECT COUNT(*) as total FROM pesanan WHERE DATE(created_at) = CURDATE()";
    $result = $koneksi->query($query);
    $row = $result->fetch_assoc();
    $urutan = str_pad($row['total'] + 1, 3, '0', STR_PAD_LEFT);
    return "ORD-" . $tgl . "-" . $urutan;
}

// Session start
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Fungsi cek login
function isLoggedIn() {
    return isset($_SESSION['id_user']);
}

// Fungsi cek role admin
function isAdmin() {
    return (isset($_SESSION['role']) && $_SESSION['role'] == 'admin');
}

// Fungsi redirect jika belum login
function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

// Fungsi redirect jika bukan admin
function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header("Location: ../index.php");
        exit();
    }
}

// Fungsi upload file
function uploadFile($file, $targetDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf'], $maxSize = 2097152) {
    $fileName = time() . '_' . basename($file['name']);
    $targetPath = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetPath, PATHINFO_EXTENSION));
    
    // Cek apakah file gambar asli
    $check = getimagesize($file['tmp_name']);
    if ($check === false && $fileType != 'pdf') {
        return ['success' => false, 'message' => 'File bukan gambar atau PDF'];
    }
    
    // Cek ukuran file
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 2MB)'];
    }
    
    // Cek tipe file yang diizinkan
    if (!in_array($fileType, $allowedTypes)) {
        return ['success' => false, 'message' => 'Hanya file JPG, JPEG, PNG & PDF yang diizinkan'];
    }
    
    // Upload file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'fileName' => $fileName];
    } else {
        return ['success' => false, 'message' => 'Gagal upload file'];
    }
}

// Fungsi format rupiah
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Fungsi status badge
function getStatusBadge($status) {
    $badges = [
        'menunggu_pembayaran' => 'warning',
        'menunggu_verifikasi' => 'info',
        'diproses' => 'primary',
        'selesai' => 'success',
        'dibatalkan' => 'danger',
        'aktif' => 'success',
        'nonaktif' => 'danger',
        'menunggu' => 'warning',
        'disetujui' => 'success',
        'ditolak' => 'danger'
    ];
    
    $colors = isset($badges[$status]) ? $badges[$status] : 'secondary';
    $text = ucwords(str_replace('_', ' ', $status));
    
    return "<span class='badge bg-{$colors}'>{$text}</span>";
}
?>