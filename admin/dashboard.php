<?php
// admin/dashboard.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Ambil statistik
// Total users
$sql_users = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";
$result_users = $koneksi->query($sql_users);
$total_users = $result_users->fetch_assoc()['total'];

// Total pesanan
$sql_pesanan = "SELECT COUNT(*) as total FROM pesanan";
$result_pesanan = $koneksi->query($sql_pesanan);
$total_pesanan = $result_pesanan->fetch_assoc()['total'];

// Total pendapatan (pesanan selesai)
$sql_pendapatan = "SELECT SUM(harga_total) as total FROM pesanan WHERE status_pesanan = 'selesai'";
$result_pendapatan = $koneksi->query($sql_pendapatan);
$total_pendapatan = $result_pendapatan->fetch_assoc()['total'] ?? 0;

// Pesanan pending (menunggu verifikasi)
$sql_pending = "SELECT COUNT(*) as total FROM pesanan WHERE status_pesanan = 'menunggu_verifikasi'";
$result_pending = $koneksi->query($sql_pending);
$total_pending = $result_pending->fetch_assoc()['total'];

// Grafik pesanan per bulan (6 bulan terakhir)
$sql_grafik = "SELECT 
                DATE_FORMAT(tanggal_pesanan, '%Y-%m') as bulan,
                COUNT(*) as total,
                SUM(CASE WHEN status_pesanan = 'selesai' THEN 1 ELSE 0 END) as selesai
               FROM pesanan 
               WHERE tanggal_pesanan >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
               GROUP BY DATE_FORMAT(tanggal_pesanan, '%Y-%m')
               ORDER BY bulan ASC";
$result_grafik = $koneksi->query($sql_grafik);

$labels = [];
$data_total = [];
$data_selesai = [];

while ($row = $result_grafik->fetch_assoc()) {
    $labels[] = $row['bulan'];
    $data_total[] = $row['total'];
    $data_selesai[] = $row['selesai'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Pemesanan</title>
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
                        <a href="dashboard.php" class="nav-link text-white active">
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
                            <?php if ($total_pending > 0): ?>
                                <span class="badge bg-danger float-end"><?php echo $total_pending; ?></span>
                            <?php endif; ?>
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
                    <span class="navbar-brand">Dashboard</span>
                    <div class="d-flex">
                        <span class="navbar-text">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['nama_lengkap']; ?> (Admin)
                        </span>
                    </div>
                </div>
            </nav>
            
            <!-- Content -->
            <div class="container-fluid p-4">
                <h2 class="mb-4">Overview</h2>
                
                <!-- Stat Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Users</h6>
                                        <h3 class="mb-0"><?php echo $total_users; ?></h3>
                                    </div>
                                    <i class="bi bi-people fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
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
                    
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Pending Verifikasi</h6>
                                        <h3 class="mb-0"><?php echo $total_pending; ?></h3>
                                    </div>
                                    <i class="bi bi-clock-history fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Pendapatan</h6>
                                        <h3 class="mb-0"><?php echo formatRupiah($total_pendapatan); ?></h3>
                                    </div>
                                    <i class="bi bi-cash-stack fs-1"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Chart -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Grafik Pesanan 6 Bulan Terakhir</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="orderChart" style="height: 300px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Orders -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Pesanan Terbaru</h5>
                                <a href="pesanan.php" class="btn btn-sm btn-primary">Lihat Semua</a>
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
                                                <th>Tanggal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $sql_recent = "SELECT p.*, u.nama_lengkap, l.nama_layanan 
                                                          FROM pesanan p 
                                                          JOIN users u ON p.id_user = u.id_user 
                                                          JOIN layanan l ON p.id_layanan = l.id_layanan 
                                                          ORDER BY p.created_at DESC LIMIT 10";
                                            $result_recent = $koneksi->query($sql_recent);
                                            
                                            if ($result_recent->num_rows > 0):
                                                while($row = $result_recent->fetch_assoc()):
                                            ?>
                                            <tr>
                                                <td><strong><?php echo $row['kode_pesanan']; ?></strong></td>
                                                <td><?php echo $row['nama_lengkap']; ?></td>
                                                <td><?php echo $row['nama_layanan']; ?></td>
                                                <td><?php echo formatRupiah($row['harga_total']); ?></td>
                                                <td><?php echo getStatusBadge($row['status_pesanan']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                            </tr>
                                            <?php 
                                                endwhile;
                                            else:
                                            ?>
                                            <tr>
                                                <td colspan="6" class="text-center">Belum ada pesanan</td>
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
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Grafik
        const ctx = document.getElementById('orderChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Total Pesanan',
                    data: <?php echo json_encode($data_total); ?>,
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1
                }, {
                    label: 'Pesanan Selesai',
                    data: <?php echo json_encode($data_selesai); ?>,
                    borderColor: 'rgb(54, 162, 235)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    </script>
</body>
</html>