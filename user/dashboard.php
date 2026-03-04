<?php
// user/dashboard.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();

// Redirect if admin
if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Ambil data user
$sql_user = "SELECT * FROM users WHERE id_user = ?";
$stmt_user = $koneksi->prepare($sql_user);
$stmt_user->bind_param("i", $id_user);
$stmt_user->execute();
$user = $stmt_user->get_result()->fetch_assoc();

// Ambil statistik pesanan user
$sql_total = "SELECT COUNT(*) as total FROM pesanan WHERE id_user = ?";
$stmt_total = $koneksi->prepare($sql_total);
$stmt_total->bind_param("i", $id_user);
$stmt_total->execute();
$total_pesanan = $stmt_total->get_result()->fetch_assoc()['total'];

$sql_selesai = "SELECT COUNT(*) as total FROM pesanan WHERE id_user = ? AND status_pesanan = 'selesai'";
$stmt_selesai = $koneksi->prepare($sql_selesai);
$stmt_selesai->bind_param("i", $id_user);
$stmt_selesai->execute();
$selesai = $stmt_selesai->get_result()->fetch_assoc()['total'];

$sql_diproses = "SELECT COUNT(*) as total FROM pesanan WHERE id_user = ? AND status_pesanan IN ('diproses', 'menunggu_verifikasi')";
$stmt_diproses = $koneksi->prepare($sql_diproses);
$stmt_diproses->bind_param("i", $id_user);
$stmt_diproses->execute();
$diproses = $stmt_diproses->get_result()->fetch_assoc()['total'];

// Ambil pesanan terbaru
$sql_pesanan = "SELECT p.*, l.nama_layanan, l.gambar as gambar_layanan 
                FROM pesanan p 
                JOIN layanan l ON p.id_layanan = l.id_layanan 
                WHERE p.id_user = ? 
                ORDER BY p.created_at DESC LIMIT 5";
$stmt_pesanan = $koneksi->prepare($sql_pesanan);
$stmt_pesanan->bind_param("i", $id_user);
$stmt_pesanan->execute();
$pesanan = $stmt_pesanan->get_result();

// Ambil layanan untuk quick order
$sql_layanan = "SELECT * FROM layanan ORDER BY created_at DESC LIMIT 6";
$result_layanan = $koneksi->query($sql_layanan);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - Sistem Pemesanan</title>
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
                        <a class="nav-link active" href="dashboard.php">Dashboard</a>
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
        <!-- Welcome Banner -->
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Selamat datang, <?php echo $_SESSION['nama_lengkap']; ?>!</h4>
                <small>No. WhatsApp: <?php echo $user['no_whatsapp']; ?></small>
            </div>
            <a href="pesan.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Pesan Layanan Baru
            </a>
        </div>
        
        <!-- Stat Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Total Pesanan</h6>
                                <h3 class="mb-0"><?php echo $total_pesanan; ?></h3>
                            </div>
                            <i class="bi bi-cart-check fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Sedang Diproses</h6>
                                <h3 class="mb-0"><?php echo $diproses; ?></h3>
                            </div>
                            <i class="bi bi-gear fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title">Selesai</h6>
                                <h3 class="mb-0"><?php echo $selesai; ?></h3>
                            </div>
                            <i class="bi bi-check-circle fs-1"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Orders -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Pesanan Terbaru</h5>
                        <a href="pesanan_saya.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Layanan</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($pesanan->num_rows > 0): ?>
                                        <?php while($row = $pesanan->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo $row['kode_pesanan']; ?></strong></td>
                                            <td><?php echo $row['nama_layanan']; ?></td>
                                            <td><?php echo formatRupiah($row['harga_total']); ?></td>
                                            <td><?php echo getStatusBadge($row['status_pesanan']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <a href="pesanan_saya.php#<?php echo $row['id_pesanan']; ?>" 
                                                   class="btn btn-info btn-sm">
                                                    <i class="bi bi-eye"></i> Detail
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">
                                                Belum ada pesanan. 
                                                <a href="pesan.php">Pesan sekarang</a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Order -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Layanan Populer</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <?php if ($result_layanan->num_rows > 0): ?>
                                <?php while($row = $result_layanan->fetch_assoc()): ?>
                                    <div class="col-md-4">
                                        <div class="card h-100">
                                            <img src="../uploads/layanan/<?php echo $row['gambar'] ?: 'default.jpg'; ?>" 
                                                 class="card-img-top" alt="<?php echo $row['nama_layanan']; ?>"
                                                 style="height: 150px; object-fit: cover;"
                                                 onerror="this.src='https://via.placeholder.com/300x150?text=No+Image'">
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo $row['nama_layanan']; ?></h6>
                                                <p class="card-text text-muted small"><?php echo substr($row['deskripsi'], 0, 50); ?>...</p>
                                                <h6 class="text-primary"><?php echo formatRupiah($row['harga']); ?></h6>
                                                <a href="pesan.php?id=<?php echo $row['id_layanan']; ?>" 
                                                   class="btn btn-primary btn-sm w-100">Pesan</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>