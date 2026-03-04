<?php
// admin/rekening.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Handle Delete
if ($action == 'delete' && $id > 0) {
    $sql = "DELETE FROM rekening_admin WHERE id_rekening = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = "Rekening berhasil dihapus";
    } else {
        $error = "Gagal menghapus rekening";
    }
    $stmt->close();
    $action = 'list';
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_bank = trim($_POST['nama_bank']);
    $nomor_rekening = trim($_POST['nomor_rekening']);
    $atas_nama = trim($_POST['atas_nama']);
    $status = $_POST['status'];
    
    if ($action == 'edit' && $id > 0) {
        $sql = "UPDATE rekening_admin SET nama_bank=?, nomor_rekening=?, atas_nama=?, status=? WHERE id_rekening=?";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("ssssi", $nama_bank, $nomor_rekening, $atas_nama, $status, $id);
    } else {
        $sql = "INSERT INTO rekening_admin (nama_bank, nomor_rekening, atas_nama, status) VALUES (?, ?, ?, ?)";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("ssss", $nama_bank, $nomor_rekening, $atas_nama, $status);
    }
    
    if ($stmt->execute()) {
        $message = $action == 'edit' ? "Rekening berhasil diperbarui" : "Rekening berhasil ditambahkan";
        $action = 'list';
    } else {
        $error = "Gagal menyimpan data";
    }
    $stmt->close();
}

// Ambil data untuk edit
$editData = null;
if ($action == 'edit' && $id > 0) {
    $sql = "SELECT * FROM rekening_admin WHERE id_rekening = ?";
    $stmt = $koneksi->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editData = $result->fetch_assoc();
    $stmt->close();
    
    if (!$editData) {
        $action = 'list';
    }
}

// Ambil semua rekening
$sql_list = "SELECT * FROM rekening_admin ORDER BY status DESC, nama_bank ASC";
$result_list = $koneksi->query($sql_list);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Rekening - Admin</title>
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
                        <a href="rekening.php" class="nav-link text-white active">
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
                    <span class="navbar-brand">Manajemen Rekening</span>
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
                
                <?php if ($action == 'list'): ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Daftar Rekening</h5>
                            <a href="?action=add" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus"></i> Tambah Rekening
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nama Bank</th>
                                            <th>Nomor Rekening</th>
                                            <th>Atas Nama</th>
                                            <th>Status</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result_list->num_rows > 0): ?>
                                            <?php while($row = $result_list->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $row['id_rekening']; ?></td>
                                                <td><?php echo $row['nama_bank']; ?></td>
                                                <td><?php echo $row['nomor_rekening']; ?></td>
                                                <td><?php echo $row['atas_nama']; ?></td>
                                                <td><?php echo getStatusBadge($row['status']); ?></td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $row['id_rekening']; ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $row['id_rekening']; ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Yakin ingin menghapus?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center">Belum ada data rekening</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Rekening</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="nama_bank" class="form-label">Nama Bank</label>
                                    <input type="text" class="form-control" id="nama_bank" name="nama_bank" 
                                           value="<?php echo $editData ? htmlspecialchars($editData['nama_bank']) : ''; ?>" 
                                           required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="nomor_rekening" class="form-label">Nomor Rekening</label>
                                    <input type="text" class="form-control" id="nomor_rekening" name="nomor_rekening" 
                                           value="<?php echo $editData ? htmlspecialchars($editData['nomor_rekening']) : ''; ?>" 
                                           required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="atas_nama" class="form-label">Atas Nama</label>
                                    <input type="text" class="form-control" id="atas_nama" name="atas_nama" 
                                           value="<?php echo $editData ? htmlspecialchars($editData['atas_nama']) : ''; ?>" 
                                           required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-control" id="status" name="status" required>
                                        <option value="aktif" <?php echo ($editData && $editData['status'] == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                                        <option value="nonaktif" <?php echo ($editData && $editData['status'] == 'nonaktif') ? 'selected' : ''; ?>>Nonaktif</option>
                                    </select>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                    <a href="rekening.php" class="btn btn-secondary">Batal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>