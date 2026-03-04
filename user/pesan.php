<?php
// user/pesan.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();

// Redirect if admin
if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$message = '';
$error = '';

// Ambil ID layanan dari URL
$id_layanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data layanan
$sql_layanan = "SELECT * FROM layanan WHERE id_layanan = ?";
$stmt_layanan = $koneksi->prepare($sql_layanan);
$stmt_layanan->bind_param("i", $id_layanan);
$stmt_layanan->execute();
$layanan = $stmt_layanan->get_result()->fetch_assoc();

if (!$layanan) {
    header("Location: dashboard.php");
    exit();
}

// Proses pemesanan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tanggal_acara = $_POST['tanggal_acara'];
    $keterangan = trim($_POST['keterangan']);
    $harga_total = $layanan['harga'];
    
    // Generate kode pesanan
    $kode_pesanan = generateKodePesanan();
    
    // Insert pesanan
    $sql = "INSERT INTO pesanan (kode_pesanan, id_user, id_layanan, tanggal_acara, keterangan, harga_total, status_pesanan) 
            VALUES (?, ?, ?, ?, ?, ?, 'menunggu_pembayaran')";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("siissd", $kode_pesanan, $id_user, $id_layanan, $tanggal_acara, $keterangan, $harga_total);
    
    if ($stmt->execute()) {
        $id_pesanan = $stmt->insert_id;
        header("Location: konfirmasi.php?id=" . $id_pesanan);
        exit();
    } else {
        $error = "Gagal membuat pesanan: " . $koneksi->error;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Layanan - Sistem Pemesanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-camera"></i> Pemesanan Layanan
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pesanan_saya.php">Pesanan Saya</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" 
                           data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['nama_lengkap']; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Form Pemesanan Layanan</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <!-- Detail Layanan -->
                        <div class="alert alert-info">
                            <div class="row">
                                <div class="col-md-4">
                                    <img src="../uploads/layanan/<?php echo $layanan['gambar'] ?: 'default.jpg'; ?>" 
                                         class="img-fluid rounded" alt="<?php echo $layanan['nama_layanan']; ?>"
                                         onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'">
                                </div>
                                <div class="col-md-8">
                                    <h5><?php echo $layanan['nama_layanan']; ?></h5>
                                    <p><?php echo $layanan['deskripsi']; ?></p>
                                    <h4 class="text-primary"><?php echo formatRupiah($layanan['harga']); ?></h4>
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="tanggal_acara" class="form-label">Tanggal Acara <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="tanggal_acara" name="tanggal_acara" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                                <small class="text-muted">Minimal H-1 dari hari ini</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="keterangan" class="form-label">Keterangan Tambahan</label>
                                <textarea class="form-control" id="keterangan" name="keterangan" rows="4" 
                                          placeholder="Contoh: lokasi acara, request khusus, dll"></textarea>
                            </div>
                            
                            <div class="alert alert-warning">
                                <i class="bi bi-info-circle"></i> 
                                Setelah melakukan pemesanan, Anda akan diarahkan ke halaman konfirmasi pembayaran.
                                Silahkan transfer ke rekening yang ditampilkan dan kirim bukti transfer via WhatsApp.
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Buat Pesanan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>