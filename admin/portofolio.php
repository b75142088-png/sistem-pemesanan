<?php
// admin/portofolio.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Handle Delete
if ($action == 'delete' && $id > 0) {
    // Hapus file gambar
    $sql_gambar = "SELECT gambar FROM portofolio WHERE id_portofolio = ?";
    $stmt_gambar = $koneksi->prepare($sql_gambar);
    $stmt_gambar->bind_param("i", $id);
    $stmt_gambar->execute();
    $result_gambar = $stmt_gambar->get_result();
    $row = $result_gambar->fetch_assoc();
    
    if ($row && $row['gambar'] && file_exists("../uploads/portofolio/" . $row['gambar'])) {
        unlink("../uploads/portofolio/" . $row['gambar']);
    }
    
    // Hapus data
    $sql_delete = "DELETE FROM portofolio WHERE id_portofolio = ?";
    $stmt_delete = $koneksi->prepare($sql_delete);
    $stmt_delete->bind_param("i", $id);
    
    if ($stmt_delete->execute()) {
        $message = "Portofolio berhasil dihapus";
    } else {
        $error = "Gagal menghapus portofolio";
    }
    $stmt_delete->close();
    $action = 'list';
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_layanan = !empty($_POST['id_layanan']) ? (int)$_POST['id_layanan'] : null;
    $judul_proyek = trim($_POST['judul_proyek']);
    $deskripsi = trim($_POST['deskripsi']);
    $kategori = trim($_POST['kategori']);
    $tanggal_proyek = $_POST['tanggal_proyek'];
    
    $targetDir = "../uploads/portofolio/";
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    if ($action == 'edit' && $id > 0) {
        // Update
        if (!empty($_FILES['gambar']['name'])) {
            // Upload file baru
            $upload = uploadFile($_FILES['gambar'], $targetDir);
            if ($upload['success']) {
                // Hapus file lama
                $sql_old = "SELECT gambar FROM portofolio WHERE id_portofolio = ?";
                $stmt_old = $koneksi->prepare($sql_old);
                $stmt_old->bind_param("i", $id);
                $stmt_old->execute();
                $result_old = $stmt_old->get_result();
                $old = $result_old->fetch_assoc();
                if ($old && $old['gambar'] && file_exists($targetDir . $old['gambar'])) {
                    unlink($targetDir . $old['gambar']);
                }
                
                $gambar = $upload['fileName'];
                $sql = "UPDATE portofolio SET id_layanan=?, judul_proyek=?, deskripsi=?, kategori=?, tanggal_proyek=?, gambar=? WHERE id_portofolio=?";
                $stmt = $koneksi->prepare($sql);
                $stmt->bind_param("isssssi", $id_layanan, $judul_proyek, $deskripsi, $kategori, $tanggal_proyek, $gambar, $id);
            } else {
                $error = $upload['message'];
            }
        } else {
            $sql = "UPDATE portofolio SET id_layanan=?, judul_proyek=?, deskripsi=?, kategori=?, tanggal_proyek=? WHERE id_portofolio=?";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param("issssi", $id_layanan, $judul_proyek, $deskripsi, $kategori, $tanggal_proyek, $id);
        }
        
        if (!isset($error) && isset($stmt)) {
            if ($stmt->execute()) {
                $message = "Portofolio berhasil diperbarui";
                $action = 'list';
            } else {
                $error = "Gagal memperbarui portofolio";
            }
            $stmt->close();
        }
    } else {
        // Add
        $gambar = '';
        if (!empty($_FILES['gambar']['name'])) {
            $upload = uploadFile($_FILES['gambar'], $targetDir);
            if ($upload['success']) {
                $gambar = $upload['fileName'];
            } else {
                $error = $upload['message'];
            }
        }
        
        if (!isset($error)) {
            $sql = "INSERT INTO portofolio (id_layanan, judul_proyek, deskripsi, kategori, tanggal_proyek, gambar) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param("isssss", $id_layanan, $judul_proyek, $deskripsi, $kategori, $tanggal_proyek, $gambar);
            
            if ($stmt->execute()) {
                $message = "Portofolio berhasil ditambahkan";
                $action = 'list';
            } else {
                $error = "Gagal menambahkan portofolio";
            }
            $stmt->close();
        }
    }
}

// Ambil data untuk edit
$editData = null;
if ($action == 'edit' && $id > 0) {
    $sql = "SELECT * FROM portofolio WHERE id_portofolio = ?";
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

// Ambil daftar layanan untuk dropdown
$sql_layanan = "SELECT id_layanan, nama_layanan FROM layanan ORDER BY nama_layanan";
$result_layanan = $koneksi->query($sql_layanan);

// Ambil semua portofolio untuk ditampilkan
$sql_list = "SELECT p.*, l.nama_layanan 
             FROM portofolio p 
             LEFT JOIN layanan l ON p.id_layanan = l.id_layanan 
             ORDER BY p.created_at DESC";
$result_list = $koneksi->query($sql_list);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Portofolio - Admin</title>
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
                        <a href="portofolio.php" class="nav-link text-white active">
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
                    <span class="navbar-brand">Manajemen Portofolio</span>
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
                            <h5 class="mb-0">Daftar Portofolio</h5>
                            <a href="?action=add" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus"></i> Tambah Portofolio
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Gambar</th>
                                            <th>Judul Proyek</th>
                                            <th>Layanan</th>
                                            <th>Kategori</th>
                                            <th>Tanggal Proyek</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result_list->num_rows > 0): ?>
                                            <?php while($row = $result_list->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $row['id_portofolio']; ?></td>
                                                <td>
                                                    <?php if ($row['gambar']): ?>
                                                        <img src="../uploads/portofolio/<?php echo $row['gambar']; ?>" 
                                                             width="50" height="50" style="object-fit: cover;">
                                                    <?php else: ?>
                                                        <span class="text-muted">No Image</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $row['judul_proyek']; ?></td>
                                                <td><?php echo $row['nama_layanan'] ?: '-'; ?></td>
                                                <td><?php echo $row['kategori'] ?: '-'; ?></td>
                                                <td><?php echo $row['tanggal_proyek'] ? date('d/m/Y', strtotime($row['tanggal_proyek'])) : '-'; ?></td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $row['id_portofolio']; ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $row['id_portofolio']; ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Yakin ingin menghapus?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center">Belum ada data portofolio</td>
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
                            <h5 class="mb-0"><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Portofolio</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label for="id_layanan" class="form-label">Layanan Terkait</label>
                                    <select class="form-control" id="id_layanan" name="id_layanan">
                                        <option value="">-- Pilih Layanan (Opsional) --</option>
                                        <?php while($layanan = $result_layanan->fetch_assoc()): ?>
                                            <option value="<?php echo $layanan['id_layanan']; ?>"
                                                <?php echo ($editData && $editData['id_layanan'] == $layanan['id_layanan']) ? 'selected' : ''; ?>>
                                                <?php echo $layanan['nama_layanan']; ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="judul_proyek" class="form-label">Judul Proyek</label>
                                    <input type="text" class="form-control" id="judul_proyek" name="judul_proyek" 
                                           value="<?php echo $editData ? htmlspecialchars($editData['judul_proyek']) : ''; ?>" 
                                           required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="kategori" class="form-label">Kategori</label>
                                    <input type="text" class="form-control" id="kategori" name="kategori" 
                                           value="<?php echo $editData ? htmlspecialchars($editData['kategori']) : ''; ?>"
                                           placeholder="Contoh: Wedding, Pre-wedding, Event">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="tanggal_proyek" class="form-label">Tanggal Proyek</label>
                                    <input type="date" class="form-control" id="tanggal_proyek" name="tanggal_proyek" 
                                           value="<?php echo $editData ? $editData['tanggal_proyek'] : ''; ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="deskripsi" class="form-label">Deskripsi</label>
                                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" required><?php echo $editData ? htmlspecialchars($editData['deskripsi']) : ''; ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="gambar" class="form-label">Gambar</label>
                                    <?php if ($editData && $editData['gambar']): ?>
                                        <div class="mb-2">
                                            <img src="../uploads/portofolio/<?php echo $editData['gambar']; ?>" 
                                                 width="100" class="img-thumbnail">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" id="gambar" name="gambar" 
                                           accept="image/*">
                                    <small class="text-muted">Format: JPG, JPEG, PNG. Maks: 2MB</small>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                    <a href="portofolio.php" class="btn btn-secondary">Batal</a>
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