<?php
// admin/pesanan.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Handle Update Status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id_pesanan = (int)$_POST['id_pesanan'];
    $status = $_POST['status'];
    $catatan_admin = trim($_POST['catatan_admin']);
    
    $sql = "UPDATE pesanan SET status_pesanan = ?, catatan_admin = ? WHERE id_pesanan = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("ssi", $status, $catatan_admin, $id_pesanan);
    
    if ($stmt->execute()) {
        $message = "Status pesanan berhasil diperbarui";
    } else {
        $error = "Gagal memperbarui status";
    }
    $stmt->close();
}

// Filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query with filters
$sql = "SELECT p.*, u.nama_lengkap, u.no_whatsapp, l.nama_layanan, r.nama_bank, r.nomor_rekening 
        FROM pesanan p 
        JOIN users u ON p.id_user = u.id_user 
        JOIN layanan l ON p.id_layanan = l.id_layanan 
        LEFT JOIN rekening_admin r ON p.id_rekening = r.id_rekening 
        WHERE 1=1";

$params = [];
$types = "";

if (!empty($status_filter)) {
    $sql .= " AND p.status_pesanan = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($search)) {
    $sql .= " AND (p.kode_pesanan LIKE ? OR u.nama_lengkap LIKE ? OR l.nama_layanan LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $koneksi->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pesanan - Admin</title>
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
                        <a href="pesanan.php" class="nav-link text-white active">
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
                        <a href="laporan.php" class="nav-link text-white">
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
                    <span class="navbar-brand">Manajemen Pesanan</span>
                    <div class="d-flex">
                        <span class="navbar-text">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['nama_lengkap']; ?> (Admin)
                        </span>
                    </div>
                </div>
            </nav>
            
            <!-- Content -->
            <div class="container-fluid p-4">
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Filter Card -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Filter Status</label>
                                <select name="status" class="form-control">
                                    <option value="">Semua Status</option>
                                    <option value="menunggu_pembayaran" <?php echo $status_filter == 'menunggu_pembayaran' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                                    <option value="menunggu_verifikasi" <?php echo $status_filter == 'menunggu_verifikasi' ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
                                    <option value="diproses" <?php echo $status_filter == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                    <option value="selesai" <?php echo $status_filter == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                    <option value="dibatalkan" <?php echo $status_filter == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Pencarian</label>
                                <input type="text" name="search" class="form-control" 
                                       placeholder="Cari kode pesanan, nama user, atau layanan" 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Pesanan List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Daftar Pesanan</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>User</th>
                                        <th>Layanan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Bukti Transfer</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result->num_rows > 0): ?>
                                        <?php while($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo $row['kode_pesanan']; ?></strong></td>
                                            <td>
                                                <?php echo $row['nama_lengkap']; ?><br>
                                                <small class="text-muted"><?php echo $row['no_whatsapp']; ?></small>
                                            </td>
                                            <td><?php echo $row['nama_layanan']; ?></td>
                                            <td><?php echo formatRupiah($row['harga_total']); ?></td>
                                            <td><?php echo getStatusBadge($row['status_pesanan']); ?></td>
                                            <td>
                                                <?php if ($row['bukti_transfer']): ?>
                                                    <a href="../uploads/bukti_transfer/<?php echo $row['bukti_transfer']; ?>" 
                                                       target="_blank" class="btn btn-sm btn-info">
                                                        <i class="bi bi-eye"></i> Lihat
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-primary btn-sm" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#modalStatus<?php echo $row['id_pesanan']; ?>">
                                                    <i class="bi bi-pencil-square"></i> Update
                                                </button>
                                            </td>
                                        </tr>
                                        
                                        <!-- Modal Update Status -->
                                        <div class="modal fade" id="modalStatus<?php echo $row['id_pesanan']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Update Status Pesanan</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id_pesanan" value="<?php echo $row['id_pesanan']; ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Kode Pesanan</label>
                                                                <input type="text" class="form-control" value="<?php echo $row['kode_pesanan']; ?>" readonly>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Status</label>
                                                                <select name="status" class="form-control" required>
                                                                    <option value="menunggu_pembayaran" <?php echo $row['status_pesanan'] == 'menunggu_pembayaran' ? 'selected' : ''; ?>>Menunggu Pembayaran</option>
                                                                    <option value="menunggu_verifikasi" <?php echo $row['status_pesanan'] == 'menunggu_verifikasi' ? 'selected' : ''; ?>>Menunggu Verifikasi</option>
                                                                    <option value="diproses" <?php echo $row['status_pesanan'] == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                                                    <option value="selesai" <?php echo $row['status_pesanan'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                                                    <option value="dibatalkan" <?php echo $row['status_pesanan'] == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                                                                </select>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Catatan Admin</label>
                                                                <textarea name="catatan_admin" class="form-control" rows="3"><?php echo $row['catatan_admin']; ?></textarea>
                                                            </div>
                                                            
                                                            <?php if ($row['bukti_transfer']): ?>
                                                            <div class="mb-3">
                                                                <label class="form-label">Bukti Transfer</label>
                                                                <div>
                                                                    <img src="../uploads/bukti_transfer/<?php echo $row['bukti_transfer']; ?>" 
                                                                         class="img-fluid img-thumbnail" style="max-height: 200px;">
                                                                </div>
                                                            </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                            <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">Tidak ada pesanan</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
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