<?php
// user/pesanan_saya.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();

// Redirect if admin
if (isAdmin()) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Ambil semua pesanan user
$sql = "SELECT p.*, l.nama_layanan, l.gambar as gambar_layanan, r.nama_bank, r.nomor_rekening, r.atas_nama 
        FROM pesanan p 
        JOIN layanan l ON p.id_layanan = l.id_layanan 
        LEFT JOIN rekening_admin r ON p.id_rekening = r.id_rekening 
        WHERE p.id_user = ? 
        ORDER BY p.created_at DESC";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - Sistem Pemesanan</title>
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
                        <a class="nav-link active" href="pesanan_saya.php">Pesanan Saya</a>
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
        <h4 class="mb-4">Daftar Pesanan Saya</h4>
        
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div class="card mb-3" id="<?php echo $row['id_pesanan']; ?>">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <strong>Kode Pesanan: <?php echo $row['kode_pesanan']; ?></strong>
                            <span class="ms-3"><?php echo getStatusBadge($row['status_pesanan']); ?></span>
                        </div>
                        <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></small>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <img src="../uploads/layanan/<?php echo $row['gambar_layanan'] ?: 'default.jpg'; ?>" 
                                     class="img-fluid rounded" alt="<?php echo $row['nama_layanan']; ?>"
                                     onerror="this.src='https://via.placeholder.com/200x150?text=No+Image'">
                            </div>
                            <div class="col-md-6">
                                <h5><?php echo $row['nama_layanan']; ?></h5>
                                <p><strong>Tanggal Acara:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_acara'])); ?></p>
                                <p><strong>Keterangan:</strong> <?php echo nl2br(htmlspecialchars($row['keterangan'] ?: '-')); ?></p>
                                <?php if ($row['catatan_admin']): ?>
                                    <p><strong>Catatan Admin:</strong> <?php echo nl2br(htmlspecialchars($row['catatan_admin'])); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-3">
                                <h5 class="text-primary"><?php echo formatRupiah($row['harga_total']); ?></h5>
                                
                                <?php if ($row['status_pesanan'] == 'menunggu_pembayaran'): ?>
                                    <a href="konfirmasi.php?id=<?php echo $row['id_pesanan']; ?>" 
                                       class="btn btn-success btn-sm w-100 mb-2">
                                        <i class="bi bi-cash"></i> Konfirmasi Pembayaran
                                    </a>
                                <?php elseif ($row['status_pesanan'] == 'menunggu_verifikasi'): ?>
                                    <span class="badge bg-warning text-dark d-block p-2 mb-2">
                                        <i class="bi bi-clock-history"></i> Menunggu Verifikasi Admin
                                    </span>
                                    <a href="konfirmasi.php?id=<?php echo $row['id_pesanan']; ?>" 
                                       class="btn btn-info btn-sm w-100">
                                        <i class="bi bi-eye"></i> Lihat Detail
                                    </a>
                                <?php elseif ($row['status_pesanan'] == 'selesai'): ?>
                                    <?php
                                    // Cek apakah sudah memberi testimoni
                                    $sql_testi = "SELECT id_testimoni FROM testimoni WHERE id_pesanan = ?";
                                    $stmt_testi = $koneksi->prepare($sql_testi);
                                    $stmt_testi->bind_param("i", $row['id_pesanan']);
                                    $stmt_testi->execute();
                                    $sudah_testi = $stmt_testi->get_result()->num_rows > 0;
                                    ?>
                                    
                                    <?php if (!$sudah_testi): ?>
                                        <button type="button" class="btn btn-warning btn-sm w-100 mb-2" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalTestimoni<?php echo $row['id_pesanan']; ?>">
                                            <i class="bi bi-star"></i> Beri Testimoni
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($row['bukti_transfer']): ?>
                        <div class="mt-3 p-3 bg-light">
                            <strong>Bukti Transfer:</strong><br>
                            <img src="../uploads/bukti_transfer/<?php echo $row['bukti_transfer']; ?>" 
                                 class="img-fluid img-thumbnail" style="max-height: 100px;">
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Modal Testimoni -->
                <div class="modal fade" id="modalTestimoni<?php echo $row['id_pesanan']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Beri Testimoni</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form action="proses_testimoni.php" method="POST">
                                <div class="modal-body">
                                    <input type="hidden" name="id_pesanan" value="<?php echo $row['id_pesanan']; ?>">
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Rating</label>
                                        <div class="rating">
                                            <?php for($i = 5; $i >= 1; $i--): ?>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="rating" 
                                                           id="rating<?php echo $i; ?>_<?php echo $row['id_pesanan']; ?>" 
                                                           value="<?php echo $i; ?>" required>
                                                    <label class="form-check-label" for="rating<?php echo $i; ?>_<?php echo $row['id_pesanan']; ?>">
                                                        <?php echo $i; ?> <i class="bi bi-star-fill text-warning"></i>
                                                    </label>
                                                </div>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="komentar" class="form-label">Komentar</label>
                                        <textarea class="form-control" id="komentar" name="komentar" rows="4" required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Kirim Testimoni</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Anda belum memiliki pesanan. 
                <a href="dashboard.php">Pesan layanan sekarang</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>