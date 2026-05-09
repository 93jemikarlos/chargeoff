<?php
// 1. Jalankan session untuk mengambil data login
session_start();
include 'koneksi.php';

// Cek apakah user sudah login dan memiliki session kode_cabang
if (!isset($_SESSION['kode_tp'])) {
    die("Akses ditolak: Anda tidak memiliki izin atau session telah habis.");
}

$kode_cabang_login = $_SESSION['kode_tp'];

// 2. Nama file yang dinamis berdasarkan cabang dan waktu
$filename = "Riwayat_Pembayaran_Cabang_" . $kode_cabang_login . "_" . date('Ymd_His') . ".xls";

// 3. Header HTTP untuk ekspor ke Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

/**
 * 4. Query Database
 * Kita memfilter berdasarkan p.kode_cabang (tabel pinjaman)
 */
try {
    $query = "SELECT r.*, p.nama, p.no_agt, p.kode_cabang
              FROM riwayat_pembayaran_co r 
              JOIN pinjaman p ON r.pinjaman_id = p.id 
              WHERE p.kode_cabang = :kode_cabang
              ORDER BY r.created_at DESC";

    $stmt = $pdo->prepare($query);
    $stmt->execute(['kode_cabang' => $kode_cabang_login]);
    $riwayat = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<table border="1">
    <thead>
        <tr>
            <th colspan="7" style="background-color: #f2f2f2; font-weight: bold;">
                LAPORAN RIWAYAT PEMBAYARAN CABANG: <?= $kode_cabang_login ?>
            </th>
        </tr>
        <tr style="background-color: #1e3c72; color: white;">
            <th>No</th>
            <th>Tanggal Bayar</th>
            <th>No. Anggota</th>
            <th>Nama Nasabah</th>
            <th>Jumlah Bayar (Rp)</th>
            <th>Keterangan</th>
            <th>Waktu Input</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1; 
        if (count($riwayat) > 0):
            foreach($riwayat as $row): 
        ?>
        <tr>
            <td align="center"><?= $no++ ?></td>
            <td><?= $row['tgl_bayar'] ?></td>
            <td>'<?= $row['no_agt'] ?></td> 
            <td><?= strtoupper($row['nama']) ?></td>
            <td align="right"><?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
            <td><?= $row['keterangan'] ?></td>
            <td><?= $row['created_at'] ?></td>
        </tr>
        <?php 
            endforeach; 
        else: 
        ?>
        <tr>
            <td colspan="7" align="center">Data tidak ditemukan untuk cabang ini.</td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>