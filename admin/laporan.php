<?php
// admin/laporan.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$message = '';
$error = '';

// Filter tanggal
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Ambil data laporan
$sql = "SELECT p.*, u.nama_lengkap, u.no_whatsapp, l.nama_layanan, r.nama_bank 
        FROM pesanan p 
        JOIN users u ON p.id_user = u.id_user 
        JOIN layanan l ON p.id_layanan = l.id_layanan 
        LEFT JOIN rekening_admin r ON p.id_rekening = r.id_rekening 
        WHERE DATE(p.created_at) BETWEEN ? AND ?";

$params = [$tanggal_awal, $tanggal_akhir];
$types = "ss";

if (!empty($status)) {
    $sql .= " AND p.status_pesanan = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $koneksi->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Hitung total
$total_pendapatan = 0;
$total_pesanan = $result->num_rows;
$result->data_seek(0);
while($row = $result->fetch_assoc()) {
    if ($row['status_pesanan'] == 'selesai') {
        $total_pendapatan += $row['harga_total'];
    }
}
$result->data_seek(0);

// Export Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header("Content-type: application/vnd-ms-excel");
    header("Content-Disposition: attachment; filename=laporan_transaksi_".$tanggal_awal."_".$tanggal_akhir.".xls");
    
    echo "<table border='1'>";
    echo "<tr>
            <th>No</th>
            <th>Kode Pesanan</th>
            <th>Tanggal</th>
            <th>User</th>
            <th>No WhatsApp</th>
            <th>Layanan</th>
            <th>Total</th>
            <th>Status</th>
            <th>Bank</th>
          </tr>";
    
    $no = 1;
    $result->data_seek(0);
    while($row = $result->fetch_assoc()) {
        echo "<tr>
                <td>".$no++."</td>
                <td>".$row['kode_pesanan']."</td>
                <td>".date('d/m/Y H:i', strtotime($row['created_at']))."</td>
                <td>".$row['nama_lengkap']."</td>
                <td>".$row['no_whatsapp']."</td>
                <td>".$row['nama_layanan']."</td>
                <td>".$row['harga_total']."</td>
                <td>".$row['status_pesanan']."</td>
                <td>".($row['nama_bank'] ?: '-')."</td>
              </tr>";
    }
    echo "</table>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="bg-dark text-white sidebar" style="width: 250px; min-height: 100vh;">
            <div class="p-3">
                <h4 class="text-center py-3"><i class="bi bi-camera"></i> Admin Panel</h4>
                <hr>
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link text-white">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="layanan.php" class="nav-link text-white">
                            <i class="bi bi-grid"></i> Layanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="portofolio.php" class="nav-link text-white">
                            <i class="bi bi-images"></i> Portofolio
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="pesanan.php" class="nav-link text-white">
                            <i class="bi bi-cart"></i> Pesanan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="rekening.php" class="nav-link text-white">
                            <i class="bi bi-bank"></i> Rekening
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="testimoni.php" class="nav-link text-white">
                            <i class="bi bi-star"></i> Testimoni
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="laporan.php" class="nav-link text-white active">
                            <i class="bi bi-file-text"></i> Laporan
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a href="../logout.php" class="nav-link text-white bg-danger">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="flex-grow-1 bg-light">
            <!-- Top Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                <div class="container-fluid">
                    <span class="navbar-brand">Laporan Transaksi</span>
                    <div class="d-flex">
                        <span class="navbar-text">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['nama_lengkap']; ?> (Admin)
                        </span>
                    </div>
                </div>
            </nav>
            
            <!-- Content -->
            <div class="container-fluid p-4">
                <!-- Filter Card -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Filter Laporan</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Awal</label>
                                <input type="date" name="tanggal_awal" class="form-control" 
                                       value="<?php echo $tanggal_awal; ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Tanggal Akhir</label>
                                <input type="date" name="tanggal_akhir" class="form-control" 
                                       value="<?php echo $tanggal_akhir; ?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="menunggu_pembayaran" <?php echo $status == 'menunggu_pembayaran' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                                    <option value="menunggu_verifikasi" <?php echo $status == 'menunggu_verifikasi' ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
                                    <option value="diproses" <?php echo $status == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                    <option value="selesai" <?php echo $status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                    <option value="dibatalkan" <?php echo $status == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search"></i> Tampilkan
                                </button>
                                <a href="?export=excel&tanggal_awal=<?php echo $tanggal_awal; ?>&tanggal_akhir=<?php echo $tanggal_akhir; ?>&status=<?php echo $status; ?>" 
                                   class="btn btn-success">
                                    <i class="bi bi-file-excel"></i> Export Excel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Summary Card -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Pesanan</h5>
                                <h3><?php echo $total_pesanan; ?></h3>
                                <small>Periode: <?php echo date('d/m/Y', strtotime($tanggal_awal)); ?> - <?php echo date('d/m/Y', strtotime($tanggal_akhir)); ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <h5 class="card-title">Total Pendapatan</h5>
                                <h3><?php echo formatRupiah($total_pendapatan); ?></h3>
                                <small>Dari pesanan dengan status Selesai</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Laporan Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Detail Transaksi</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="laporanTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode Pesanan</th>
                                        <th>Tanggal</th>
                                        <th>User</th>
                                        <th>No WhatsApp</th>
                                        <th>Layanan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Bank</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result->num_rows > 0): ?>
                                        <?php 
                                        $no = 1;
                                        while($row = $result->fetch_assoc()): 
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><strong><?php echo $row['kode_pesanan']; ?></strong></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td><?php echo $row['nama_lengkap']; ?></td>
                                            <td><?php echo $row['no_whatsapp']; ?></td>
                                            <td><?php echo $row['nama_layanan']; ?></td>
                                            <td><?php echo formatRupiah($row['harga_total']); ?></td>
                                            <td><?php echo getStatusBadge($row['status_pesanan']); ?></td>
                                            <td><?php echo $row['nama_bank'] ?: '-'; ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center">Tidak ada data transaksi</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="table-info">
                                        <th colspan="6" class="text-end">Total Pendapatan (Selesai):</th>
                                        <th colspan="3"><?php echo formatRupiah($total_pendapatan); ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>