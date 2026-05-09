<?php
session_start();

// 1. Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// 2. Cek apakah user adalah admin (sesuai logika di daftar_data.php)
if ($_SESSION['role'] !== 'admin') {
    echo "<script>
            alert('Akses ditolak! Hanya admin yang dapat menghapus data.');
            window.location.href = 'daftar_data.php';
          </script>";
    exit();
}

include 'koneksi.php';

// 3. Pastikan ID ada di parameter URL
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $id = $_GET['id'];

    try {
        // Mulai transaksi untuk memastikan konsistensi data
        $pdo->beginTransaction();

        // A. Hapus riwayat pembayaran terkait terlebih dahulu (karena foreign key)
        // Jika database Anda menggunakan ON DELETE CASCADE, bagian ini bisa dilewati.
        $query_riwayat = "DELETE FROM riwayat_pembayaran_co WHERE pinjaman_id = ?";
        $stmt_riwayat = $pdo->prepare($query_riwayat);
        $stmt_riwayat->execute([$id]);

        // B. Hapus data pinjaman utama
        $query_pinjaman = "DELETE FROM pinjaman WHERE id = ?";
        $stmt_pinjaman = $pdo->prepare($query_pinjaman);
        $stmt_pinjaman->execute([$id]);

        // Commit perubahan
        $pdo->commit();

        echo "<script>
                alert('Data berhasil dihapus!');
                window.location.href = 'daftar_data.php';
              </script>";
    } catch (Exception $e) {
        // Batalkan jika ada error
        $pdo->rollBack();
        die("Gagal menghapus data: " . $e->getMessage());
    }
} else {
    // Jika ID tidak ditemukan
    header("Location: daftar_data.php");
    exit();
}