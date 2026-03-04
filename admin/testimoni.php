<?php
// admin/testimoni.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Handle Update Status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $id_testimoni = (int)$_POST['id_testimoni'];
    $status = $_POST['status'];
    
    $sql = "UPDATE testimoni SET status = ? WHERE id_testimoni = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("si", $status, $id_testimoni);
    
    if ($stmt->execute()) {
        $message = "Status testimoni berhasil diperbarui";
    } else {
        $error = "Gagal memperbarui status";
    }
    $stmt->close();
}

// Handle Delete
if ($action == 'delete' && $id > 0) {
    $sql = "DELETE FROM testimoni WHERE id_testimoni = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = "Testimoni berhasil dihapus";
    } else {
        $error = "Gagal menghapus testimoni";
    }
    $stmt->close();
    $action = 'list';
}

// Filter status
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Ambil semua testimoni
$sql = "SELECT t.*, u.nama_lengkap, u.email, p.kode_pesanan, l.nama_layanan 
        FROM testimoni t 
        JOIN users u ON t.id_user = u.id_user 
        JOIN pesanan p ON t.id_pesanan = p.id_pesanan 
        JOIN layanan l ON p.id_layanan = l.id_layanan 
        WHERE 1=1";

if (!empty($status_filter)) {
    $sql .= " AND t.status = '$status_filter'";
}

$sql .= " ORDER BY t.created_at DESC";
$result = $koneksi->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Testimoni - Admin</title>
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
                        <a href="testimoni.php" class="nav-link text-white active">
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
                    <span class="navbar-brand">Manajemen Testimoni</span>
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
                                <select name="status" class="form-control" onchange="this.form.submit()">
                                    <option value="">Semua Status</option>
                                    <option value="menunggu" <?php echo $status_filter == 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                    <option value="disetujui" <?php echo $status_filter == 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                                    <option value="ditolak" <?php echo $status_filter == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Testimoni List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Daftar Testimoni</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Pesanan</th>
                                        <th>Rating</th>
                                        <th>Komentar</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result->num_rows > 0): ?>
                                        <?php while($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $row['id_testimoni']; ?></td>
                                            <td>
                                                <?php echo $row['nama_lengkap']; ?><br>
                                                <small class="text-muted"><?php echo $row['email']; ?></small>
                                            </td>
                                            <td>
                                                <?php echo $row['kode_pesanan']; ?><br>
                                                <small><?php echo $row['nama_layanan']; ?></small>
                                            </td>
                                            <td>
                                                <?php for($i = 1; $i <= 5; $i++): ?>
                                                    <i class="bi bi-star<?php echo $i <= $row['rating'] ? '-fill' : ''; ?> text-warning"></i>
                                                <?php endfor; ?>
                                            </td>
                                            <td><?php echo nl2br(htmlspecialchars($row['komentar'])); ?></td>
                                            <td><?php echo getStatusBadge($row['status']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <button type="button" class="btn btn-primary btn-sm" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#modalStatus<?php echo $row['id_testimoni']; ?>">
                                                    <i class="bi bi-pencil-square"></i> Update
                                                </button>
                                                <a href="?action=delete&id=<?php echo $row['id_testimoni']; ?>" 
                                                   class="btn btn-danger btn-sm"
                                                   onclick="return confirm('Yakin ingin menghapus testimoni ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        
                                        <!-- Modal Update Status -->
                                        <div class="modal fade" id="modalStatus<?php echo $row['id_testimoni']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Update Status Testimoni</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="id_testimoni" value="<?php echo $row['id_testimoni']; ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Komentar</label>
                                                                <p class="form-control-static"><?php echo nl2br(htmlspecialchars($row['komentar'])); ?></p>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Rating</label>
                                                                <div>
                                                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                                                        <i class="bi bi-star<?php echo $i <= $row['rating'] ? '-fill' : ''; ?> text-warning fs-5"></i>
                                                                    <?php endfor; ?>
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Status</label>
                                                                <select name="status" class="form-control" required>
                                                                    <option value="menunggu" <?php echo $row['status'] == 'menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                                                    <option value="disetujui" <?php echo $row['status'] == 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                                                                    <option value="ditolak" <?php echo $row['status'] == 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                                                </select>
                                                            </div>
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
                                            <td colspan="8" class="text-center">Tidak ada testimoni</td>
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