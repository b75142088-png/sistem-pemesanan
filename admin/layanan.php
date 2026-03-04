<?php
// admin/layanan.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';
$error = '';

// Handle Delete
if ($action == 'delete' && $id > 0) {
    // Cek apakah layanan digunakan di pesanan
    $sql_check = "SELECT id_pesanan FROM pesanan WHERE id_layanan = ?";
    $stmt_check = $koneksi->prepare($sql_check);
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    
    if ($result_check->num_rows > 0) {
        $error = "Layanan tidak dapat dihapus karena sudah digunakan dalam pesanan";
    } else {
        // Hapus file gambar
        $sql_gambar = "SELECT gambar FROM layanan WHERE id_layanan = ?";
        $stmt_gambar = $koneksi->prepare($sql_gambar);
        $stmt_gambar->bind_param("i", $id);
        $stmt_gambar->execute();
        $result_gambar = $stmt_gambar->get_result();
        $row = $result_gambar->fetch_assoc();
        
        if ($row && $row['gambar'] && file_exists("../uploads/layanan/" . $row['gambar'])) {
            unlink("../uploads/layanan/" . $row['gambar']);
        }
        
        // Hapus data
        $sql_delete = "DELETE FROM layanan WHERE id_layanan = ?";
        $stmt_delete = $koneksi->prepare($sql_delete);
        $stmt_delete->bind_param("i", $id);
        
        if ($stmt_delete->execute()) {
            $message = "Layanan berhasil dihapus";
        } else {
            $error = "Gagal menghapus layanan";
        }
        $stmt_delete->close();
    }
    $action = 'list';
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_layanan = trim($_POST['nama_layanan']);
    $deskripsi = trim($_POST['deskripsi']);
    $harga = str_replace(['.', ','], '', $_POST['harga']);
    $kategori = trim($_POST['kategori']);
    
    $targetDir = "../uploads/layanan/";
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
                $sql_old = "SELECT gambar FROM layanan WHERE id_layanan = ?";
                $stmt_old = $koneksi->prepare($sql_old);
                $stmt_old->bind_param("i", $id);
                $stmt_old->execute();
                $result_old = $stmt_old->get_result();
                $old = $result_old->fetch_assoc();
                if ($old && $old['gambar'] && file_exists($targetDir . $old['gambar'])) {
                    unlink($targetDir . $old['gambar']);
                }
                
                $gambar = $upload['fileName'];
                $sql = "UPDATE layanan SET nama_layanan=?, deskripsi=?, harga=?, kategori=?, gambar=? WHERE id_layanan=?";
                $stmt = $koneksi->prepare($sql);
                $stmt->bind_param("ssissi", $nama_layanan, $deskripsi, $harga, $kategori, $gambar, $id);
            } else {
                $error = $upload['message'];
            }
        } else {
            $sql = "UPDATE layanan SET nama_layanan=?, deskripsi=?, harga=?, kategori=? WHERE id_layanan=?";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param("ssisi", $nama_layanan, $deskripsi, $harga, $kategori, $id);
        }
        
        if (!isset($error) && isset($stmt)) {
            if ($stmt->execute()) {
                $message = "Layanan berhasil diperbarui";
                $action = 'list';
            } else {
                $error = "Gagal memperbarui layanan";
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
            $sql = "INSERT INTO layanan (nama_layanan, deskripsi, harga, kategori, gambar) VALUES (?, ?, ?, ?, ?)";
            $stmt = $koneksi->prepare($sql);
            $stmt->bind_param("ssiss", $nama_layanan, $deskripsi, $harga, $kategori, $gambar);
            
            if ($stmt->execute()) {
                $message = "Layanan berhasil ditambahkan";
                $action = 'list';
            } else {
                $error = "Gagal menambahkan layanan";
            }
            $stmt->close();
        }
    }
}

// Ambil data untuk edit
$editData = null;
if ($action == 'edit' && $id > 0) {
    $sql = "SELECT * FROM layanan WHERE id_layanan = ?";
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

// Ambil semua layanan untuk ditampilkan
$sql_list = "SELECT * FROM layanan ORDER BY created_at DESC";
$result_list = $koneksi->query($sql_list);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Layanan - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar (sama dengan dashboard) -->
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
                        <a href="layanan.php" class="nav-link text-white active">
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
                    <span class="navbar-brand">Manajemen Layanan</span>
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
                            <h5 class="mb-0">Daftar Layanan</h5>
                            <a href="?action=add" class="btn btn-primary btn-sm">
                                <i class="bi bi-plus"></i> Tambah Layanan
                            </a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Gambar</th>
                                            <th>Nama Layanan</th>
                                            <th>Kategori</th>
                                            <th>Harga</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($result_list->num_rows > 0): ?>
                                            <?php while($row = $result_list->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $row['id_layanan']; ?></td>
                                                <td>
                                                    <?php if ($row['gambar']): ?>
                                                        <img src="../uploads/layanan/<?php echo $row['gambar']; ?>" 
                                                             width="50" height="50" style="object-fit: cover;">
                                                    <?php else: ?>
                                                        <span class="text-muted">No Image</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $row['nama_layanan']; ?></td>
                                                <td><?php echo $row['kategori'] ?: '-'; ?></td>
                                                <td><?php echo formatRupiah($row['harga']); ?></td>
                                                <td>
                                                    <a href="?action=edit&id=<?php echo $row['id_layanan']; ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="?action=delete&id=<?php echo $row['id_layanan']; ?>" 
                                                       class="btn btn-danger btn-sm"
                                                       onclick="return confirm('Yakin ingin menghapus?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center">Belum ada data layanan</td>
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
                            <h5 class="mb-0"><?php echo $action == 'add' ? 'Tambah' : 'Edit'; ?> Layanan</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label for="nama_layanan" class="form-label">Nama Layanan</label>
                                    <input type="text" class="form-control" id="nama_layanan" name="nama_layanan" 
                                           value="<?php echo $editData ? htmlspecialchars($editData['nama_layanan']) : ''; ?>" 
                                           required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="kategori" class="form-label">Kategori</label>
                                    <input type="text" class="form-control" id="kategori" name="kategori" 
                                           value="<?php echo $editData ? htmlspecialchars($editData['kategori']) : ''; ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="harga" class="form-label">Harga</label>
                                    <input type="text" class="form-control" id="harga" name="harga" 
                                           value="<?php echo $editData ? number_format($editData['harga'], 0, ',', '.') : ''; ?>" 
                                           required onkeyup="formatRupiah(this)">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="deskripsi" class="form-label">Deskripsi</label>
                                    <textarea class="form-control" id="deskripsi" name="deskripsi" rows="5" required><?php echo $editData ? htmlspecialchars($editData['deskripsi']) : ''; ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="gambar" class="form-label">Gambar</label>
                                    <?php if ($editData && $editData['gambar']): ?>
                                        <div class="mb-2">
                                            <img src="../uploads/layanan/<?php echo $editData['gambar']; ?>" 
                                                 width="100" class="img-thumbnail">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" id="gambar" name="gambar" 
                                           accept="image/*">
                                    <small class="text-muted">Format: JPG, JPEG, PNG. Maks: 2MB</small>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">Simpan</button>
                                    <a href="layanan.php" class="btn btn-secondary">Batal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function formatRupiah(input) {
            let value = input.value.replace(/[^,\d]/g, '').toString();
            let split = value.split(',');
            let sisa = split[0].length % 3;
            let rupiah = split[0].substr(0, sisa);
            let ribuan = split[0].substr(sisa).match(/\d{3}/gi);
            
            if (ribuan) {
                let separator = sisa ? '.' : '';
                rupiah += separator + ribuan.join('.');
            }
            
            input.value = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
        }
    </script>
</body>
</html>