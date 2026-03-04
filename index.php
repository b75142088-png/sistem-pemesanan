<?php
// index.php
require_once 'config/koneksi.php';

// Ambil data layanan untuk ditampilkan
$sql = "SELECT * FROM layanan ORDER BY created_at DESC LIMIT 6";
$result = $koneksi->query($sql);

// Ambil data portofolio
$sql_porto = "SELECT p.*, l.nama_layanan FROM portofolio p 
              LEFT JOIN layanan l ON p.id_layanan = l.id_layanan 
              ORDER BY p.created_at DESC LIMIT 9";
$result_porto = $koneksi->query($sql_porto);

// Ambil kategori unik untuk filter
$sql_kategori = "SELECT DISTINCT kategori FROM portofolio WHERE kategori IS NOT NULL";
$result_kategori = $koneksi->query($sql_kategori);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Sistem Pemesanan Layanan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-camera"></i> Pemesanan Layanan
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#layanan">Layanan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#portofolio">Portofolio</a>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="admin/dashboard.php">
                                    <i class="bi bi-speedometer2"></i> Dashboard Admin
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="user/dashboard.php">
                                    <i class="bi bi-person"></i> Dashboard User
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-light text-primary ms-2" href="register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section text-center text-white">
        <div class="container">
            <h1 class="display-4 fw-bold">Abadikan Momen Berharga Anda</h1>
            <p class="lead">Layanan fotografi dan videografi profesional untuk setiap momen spesial Anda</p>
            <a href="#layanan" class="btn btn-light btn-lg">Lihat Layanan Kami</a>
        </div>
    </section>

    <!-- Layanan Section -->
    <section id="layanan" class="py-5">
        <div class="container">
            <h2 class="text-center mb-5">Layanan Kami</h2>
            <div class="row g-4">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <div class="col-md-4">
                            <div class="card service-card h-100">
                                <img src="uploads/layanan/<?php echo $row['gambar'] ?: 'default.jpg'; ?>" 
                                     class="card-img-top" alt="<?php echo $row['nama_layanan']; ?>"
                                     onerror="this.src='https://via.placeholder.com/300x200?text=No+Image'">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $row['nama_layanan']; ?></h5>
                                    <p class="card-text text-muted"><?php echo substr($row['deskripsi'], 0, 100); ?>...</p>
                                    <h6 class="text-primary"><?php echo formatRupiah($row['harga']); ?></h6>
                                </div>
                                <div class="card-footer bg-transparent border-0 pb-3">
                                    <?php if (isLoggedIn() && !isAdmin()): ?>
                                        <a href="user/pesan.php?id=<?php echo $row['id_layanan']; ?>" 
                                           class="btn btn-primary w-100">Pesan Sekarang</a>
                                    <?php elseif (!isLoggedIn()): ?>
                                        <a href="login.php" class="btn btn-outline-primary w-100">Login untuk Pesan</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">Belum ada layanan tersedia.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Portofolio Section -->
    <section id="portofolio" class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5">Portofolio Kami</h2>
            
            <!-- Filter Buttons -->
            <div class="text-center mb-4">
                <button class="btn btn-outline-primary filter-btn active" data-filter="all">Semua</button>
                <?php if ($result_kategori->num_rows > 0): ?>
                    <?php while($kategori = $result_kategori->fetch_assoc()): ?>
                        <button class="btn btn-outline-primary filter-btn" data-filter="<?php echo $kategori['kategori']; ?>">
                            <?php echo $kategori['kategori']; ?>
                        </button>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
            
            <!-- Portfolio Grid -->
            <div class="row g-4 portfolio-grid">
                <?php if ($result_porto->num_rows > 0): ?>
                    <?php while($porto = $result_porto->fetch_assoc()): ?>
                        <div class="col-md-4 portfolio-item" data-category="<?php echo $porto['kategori']; ?>">
                            <div class="card portfolio-card">
                                <img src="uploads/portofolio/<?php echo $porto['gambar'] ?: 'default.jpg'; ?>" 
                                     class="card-img-top" alt="<?php echo $porto['judul_proyek']; ?>"
                                     onerror="this.src='https://via.placeholder.com/300x200?text=No+Image'">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo $porto['judul_proyek']; ?></h5>
                                    <p class="card-text text-muted"><?php echo substr($porto['deskripsi'], 0, 80); ?>...</p>
                                    <span class="badge bg-primary"><?php echo $porto['kategori']; ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12 text-center">
                        <p class="text-muted">Belum ada portofolio.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5>Sistem Pemesanan Layanan</h5>
                    <p>Solusi profesional untuk dokumentasi acara Anda.</p>
                </div>
                <div class="col-md-3">
                    <h5>Link Cepat</h5>
                    <ul class="list-unstyled">
                        <li><a href="#layanan" class="text-white text-decoration-none">Layanan</a></li>
                        <li><a href="#portofolio" class="text-white text-decoration-none">Portofolio</a></li>
                        <li><a href="login.php" class="text-white text-decoration-none">Login</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h5>Kontak</h5>
                    <ul class="list-unstyled">
                        <li><i class="bi bi-whatsapp"></i> 0812-3456-7890</li>
                        <li><i class="bi bi-envelope"></i> info@sistem.com</li>
                    </ul>
                </div>
            </div>
            <hr>
            <div class="text-center">
                <p class="mb-0">&copy; 2024 Sistem Pemesanan Layanan. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="assets/js/script.js"></script>
</body>
</html>