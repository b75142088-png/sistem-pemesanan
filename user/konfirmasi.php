<?php
// user/konfirmasi.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();

// Redirect if admin
if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$id_pesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Ambil data pesanan
$sql = "SELECT p.*, l.nama_layanan, l.harga, u.nama_lengkap, u.no_whatsapp 
        FROM pesanan p 
        JOIN layanan l ON p.id_layanan = l.id_layanan 
        JOIN users u ON p.id_user = u.id_user 
        WHERE p.id_pesanan = ? AND p.id_user = ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("ii", $id_pesanan, $id_user);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header("Location: pesanan_saya.php");
    exit();
}

// Ambil daftar rekening aktif
$sql_rekening = "SELECT * FROM rekening_admin WHERE status = 'aktif'";
$result_rekening = $koneksi->query($sql_rekening);

// Proses upload bukti transfer
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_bukti'])) {
    $id_rekening = (int)$_POST['id_rekening'];
    
    $targetDir = "../uploads/bukti_transfer/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    if (!empty($_FILES['bukti_transfer']['name'])) {
        $upload = uploadFile($_FILES['bukti_transfer'], $targetDir);
        if ($upload['success']) {
            // Update pesanan
            $sql_update = "UPDATE pesanan SET id_rekening = ?, bukti_transfer = ?, status_pesanan = 'menunggu_verifikasi' WHERE id_pesanan = ?";
            $stmt_update = $koneksi->prepare($sql_update);
            $stmt_update->bind_param("isi", $id_rekening, $upload['fileName'], $id_pesanan);
            
            if ($stmt_update->execute()) {
                $message = "Bukti transfer berhasil diupload. Status pesanan: Menunggu Verifikasi";
                // Refresh data
                $pesanan['status_pesanan'] = 'menunggu_verifikasi';
                $pesanan['bukti_transfer'] = $upload['fileName'];
            } else {
                $error = "Gagal mengupdate pesanan";
            }
            $stmt_update->close();
        } else {
            $error = $upload['message'];
        }
    } else {
        $error = "Pilih file bukti transfer";
    }
}

// Generate link WhatsApp
$no_admin = '6281234567890'; // Ganti dengan nomor admin
$pesan_wa = "Halo Admin%2C saya ingin mengkonfirmasi pembayaran untuk pesanan berikut%3A%0A%0A";
$pesan_wa .= "*Nama*%3A " . urlencode($pesanan['nama_lengkap']) . "%0A";
$pesan_wa .= "*No. WhatsApp*%3A " . urlencode($pesanan['no_whatsapp']) . "%0A";
$pesan_wa .= "*Kode Pesanan*%3A " . urlencode($pesanan['kode_pesanan']) . "%0A";
$pesan_wa .= "*Layanan*%3A " . urlencode($pesanan['nama_layanan']) . "%0A";
$pesan_wa .= "*Total Pembayaran*%3A " . urlencode(formatRupiah($pesanan['harga_total'])) . "%0A";
$pesan_wa .= "*Tanggal Transfer*%3A " . urlencode(date('d/m/Y H:i')) . "%0A%0A";
$pesan_wa .= "Bukti transfer sudah saya upload di sistem. Mohon segera diverifikasi. Terima kasih.";

$link_wa = "https://wa.me/" . $no_admin . "?text=" . $pesan_wa;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - Sistem Pemesanan</title>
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
                        <h5 class="mb-0">Konfirmasi Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <!-- Detail Pesanan -->
                        <div class="alert alert-info">
                            <h6>Detail Pesanan:</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td>Kode Pesanan</td>
                                    <td><strong><?php echo $pesanan['kode_pesanan']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td>Layanan</td>
                                    <td><?php echo $pesanan['nama_layanan']; ?></td>
                                </tr>
                                <tr>
                                    <td>Total</td>
                                    <td><h5 class="text-primary"><?php echo formatRupiah($pesanan['harga_total']); ?></h5></td>
                                </tr>
                                <tr>
                                    <td>Status</td>
                                    <td><?php echo getStatusBadge($pesanan['status_pesanan']); ?></td>
                                </tr>
                            </table>
                        </div>
                        
                        <?php if ($pesanan['status_pesanan'] == 'menunggu_pembayaran'): ?>
                            <!-- Daftar Rekening -->
                            <h6 class="mb-3">Rekening Tujuan Transfer:</h6>
                            <?php if ($result_rekening->num_rows > 0): ?>
                                <?php while($rek = $result_rekening->fetch_assoc()): ?>
                                    <div class="card mb-2">
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <strong><?php echo $rek['nama_bank']; ?></strong>
                                                </div>
                                                <div class="col-md-4">
                                                    <?php echo $rek['nomor_rekening']; ?>
                                                </div>
                                                <div class="col-md-4">
                                                    a.n. <?php echo $rek['atas_nama']; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="alert alert-warning">Belum ada rekening tersedia</div>
                            <?php endif; ?>
                            
                            <hr>
                            
                            <!-- Form Upload Bukti -->
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label for="id_rekening" class="form-label">Pilih Rekening Tujuan</label>
                                    <select class="form-control" id="id_rekening" name="id_rekening" required>
                                        <option value="">-- Pilih Rekening --</option>
                                        <?php 
                                        $result_rekening->data_seek(0);
                                        while($rek = $result_rekening->fetch_assoc()): 
                                        ?>
                                            <option value="<?php echo $rek['id_rekening']; ?>">
                                                <?php echo $rek['nama_bank'] . ' - ' . $rek['nomor_rekening']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="bukti_transfer" class="form-label">Upload Bukti Transfer</label>
                                    <input type="file" class="form-control" id="bukti_transfer" name="bukti_transfer" 
                                           accept=".jpg,.jpeg,.png,.pdf" required>
                                    <small class="text-muted">Format: JPG, JPEG, PNG, PDF. Maks: 2MB</small>
                                </div>
                                
                                <button type="submit" name="upload_bukti" class="btn btn-primary">
                                    <i class="bi bi-upload"></i> Upload Bukti Transfer
                                </button>
                            </form>
                            
                            <hr>
                            
                            <!-- Tombol WhatsApp -->
                            <div class="text-center">
                                <p class="mb-2">Setelah upload bukti, konfirmasi via WhatsApp:</p>
                                <a href="<?php echo $link_wa; ?>" target="_blank" class="btn btn-success btn-lg">
                                    <i class="bi bi-whatsapp"></i> Kirim Konfirmasi via WhatsApp
                                </a>
                            </div>
                            
                        <?php elseif ($pesanan['status_pesanan'] == 'menunggu_verifikasi'): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-clock-history"></i> 
                                Bukti transfer Anda sedang diverifikasi oleh admin. Mohon tunggu konfirmasi selanjutnya.
                            </div>
                            
                            <?php if ($pesanan['bukti_transfer']): ?>
                                <div class="text-center">
                                    <p>Bukti Transfer Anda:</p>
                                    <img src="../uploads/bukti_transfer/<?php echo $pesanan['bukti_transfer']; ?>" 
                                         class="img-fluid img-thumbnail" style="max-height: 200px;">
                                </div>
                            <?php endif; ?>
                            
                            <div class="text-center mt-3">
                                <a href="pesanan_saya.php" class="btn btn-primary">
                                    Kembali ke Daftar Pesanan
                                </a>
                            </div>
                            
                        <?php else: ?>
                            <div class="alert alert-info">
                                Status pesanan Anda: <?php echo getStatusBadge($pesanan['status_pesanan']); ?>
                            </div>
                            <div class="text-center">
                                <a href="pesanan_saya.php" class="btn btn-primary">
                                    Kembali ke Daftar Pesanan
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>