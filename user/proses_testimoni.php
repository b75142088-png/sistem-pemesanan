<?php
// user/proses_testimoni.php
require_once '../config/koneksi.php';
redirectIfNotLoggedIn();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_user = $_SESSION['id_user'];
    $id_pesanan = (int)$_POST['id_pesanan'];
    $rating = (int)$_POST['rating'];
    $komentar = trim($_POST['komentar']);
    
    // Validasi
    if ($rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Rating harus antara 1-5";
    } elseif (empty($komentar)) {
        $_SESSION['error'] = "Komentar tidak boleh kosong";
    } else {
        // Cek apakah pesanan milik user dan sudah selesai
        $sql_cek = "SELECT id_pesanan FROM pesanan WHERE id_pesanan = ? AND id_user = ? AND status_pesanan = 'selesai'";
        $stmt_cek = $koneksi->prepare($sql_cek);
        $stmt_cek->bind_param("ii", $id_pesanan, $id_user);
        $stmt_cek->execute();
        
        if ($stmt_cek->get_result()->num_rows == 0) {
            $_SESSION['error'] = "Pesanan tidak valid atau belum selesai";
        } else {
            // Cek apakah sudah pernah testimoni
            $sql_testi = "SELECT id_testimoni FROM testimoni WHERE id_pesanan = ?";
            $stmt_testi = $koneksi->prepare($sql_testi);
            $stmt_testi->bind_param("i", $id_pesanan);
            $stmt_testi->execute();
            
            if ($stmt_testi->get_result()->num_rows > 0) {
                $_SESSION['error'] = "Anda sudah memberikan testimoni untuk pesanan ini";
            } else {
                // Simpan testimoni
                $sql_insert = "INSERT INTO testimoni (id_user, id_pesanan, rating, komentar) VALUES (?, ?, ?, ?)";
                $stmt_insert = $koneksi->prepare($sql_insert);
                $stmt_insert->bind_param("iiis", $id_user, $id_pesanan, $rating, $komentar);
                
                if ($stmt_insert->execute()) {
                    $_SESSION['success'] = "Terima kasih atas testimoni Anda";
                } else {
                    $_SESSION['error'] = "Gagal menyimpan testimoni";
                }
                $stmt_insert->close();
            }
            $stmt_testi->close();
        }
        $stmt_cek->close();
    }
}

header("Location: pesanan_saya.php");
exit();
?>