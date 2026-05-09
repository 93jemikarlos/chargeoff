<?php
session_start();
// 1. Proteksi Login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

$role_user = $_SESSION['role'] ?? 'user';
$kode_tp_user = $_SESSION['kode_tp'] ?? ''; 

// ==========================================
// 2. LOGIKA PROSES PEMBAYARAN (POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_bayar'])) {
    $pinjaman_id  = $_POST['pinjaman_id'];
    $tgl_bayar    = $_POST['tgl_bayar'];
    $jumlah_bayar = $_POST['jumlah_bayar'];
    $keterangan   = $_POST['keterangan'];

    try {
        $pdo->beginTransaction();

        // A. Simpan ke Riwayat Pembayaran
        $sql1 = "INSERT INTO riwayat_pembayaran_co (pinjaman_id, tgl_bayar, jumlah_bayar, keterangan) VALUES (?, ?, ?, ?)";
        $stmt1 = $pdo->prepare($sql1);
        $stmt1->execute([$pinjaman_id, $tgl_bayar, $jumlah_bayar, $keterangan]);

        // B. Hitung Total Bayar saat ini untuk pinjaman tersebut
        $sqlSum = "SELECT SUM(jumlah_bayar) as total FROM riwayat_pembayaran_co WHERE pinjaman_id = ?";
        $stmtSum = $pdo->prepare($sqlSum);
        $stmtSum->execute([$pinjaman_id]);
        $total_terbayar = $stmtSum->fetch()['total'];

        // C. Update saldo_akhir di tabel pinjaman (Saldo Awal - Total Terbayar)
        $sqlUpdate = "UPDATE pinjaman SET saldo_akhir = saldo_co - ? WHERE id = ?";
        $stmtUpdate = $pdo->prepare($sqlUpdate);
        $stmtUpdate->execute([$total_terbayar, $pinjaman_id]);

        $pdo->commit();

        // D. Redirect ke daftar data setelah sukses
        echo "<script>alert('Pembayaran Berhasil!'); window.location='daftar_data.php';</script>";
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Gagal memproses transaksi: " . $e->getMessage());
    }
}

// ==========================================
// 3. LOGIKA AMBIL DATA ANGGOTA (GET)
// ==========================================
try {
    // Query mengambil sisa saldo secara real-time
    $query = "SELECT p.id, p.no_agt, p.nama, p.saldo_co, p.saldo_akhir 
              FROM pinjaman p";
    
    if ($role_user !== 'admin') {
        $query .= " WHERE p.kode_cabang = :kode_cabang AND p.saldo_akhir > 0";
    } else {
        $query .= " WHERE p.saldo_akhir > 0";
    }

    $query .= " ORDER BY p.nama ASC";

    $stmt = $pdo->prepare($query);
    if ($role_user !== 'admin') {
        $stmt->bindParam(':kode_cabang', $kode_tp_user);
    }
    $stmt->execute();
    $anggota = $stmt->fetchAll();
} catch (Exception $e) {
    die("Error mengambil data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Pembayaran | CU Semarong</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-dark: #1e3c72;
            --primary: #2563eb;
            --accent: #f39c12;
            --success: #10b981;
            --danger: #e11d48;
            --bg: #f8fafc;
        }

        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
        body { background: var(--bg); color: #1e293b; }

        .navbar { 
            background: var(--primary-dark); color: white; 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 0 40px; height: 70px; position: fixed; top: 0; width: 100%; z-index: 1000; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
        }
        .navbar .brand { font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 10px; }
        .nav-links { display: flex; align-items: center; gap: 5px; }
        .nav-links a { 
            color: #cbd5e1; text-decoration: none; padding: 8px 15px; 
            font-size: 0.85rem; font-weight: 600; border-radius: 6px; transition: 0.3s; 
        }
        .nav-links a.active { color: white; background: rgba(255,255,255,0.2); }

        .main-content { margin-top: 100px; padding: 20px; display: flex; justify-content: center; min-height: 80vh; }
        .form-container { 
            background: white; padding: 35px; border-radius: 20px; width: 100%; 
            max-width: 550px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); 
            border: 1px solid #e2e8f0; position: relative; overflow: hidden;
        }
        .form-container::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 6px; background: var(--success); }

        h2 { color: var(--primary-dark); font-weight: 800; margin-bottom: 5px; }
        label { display: block; font-weight: 700; font-size: 0.7rem; color: #64748b; margin-top: 20px; text-transform: uppercase; }

        select, input { 
            width: 100%; padding: 14px; border: 1px solid #e2e8f0; border-radius: 12px; 
            outline: none; font-size: 0.95rem; background: #f8fafc;
        }

        .info-saldo { 
            background: #ecfdf5; padding: 20px; border-radius: 15px; margin: 20px 0; 
            border: 1px solid #10b981; text-align: center; 
        }

        .btn-pay { 
            background: var(--success); color: white; padding: 18px; border: none; 
            border-radius: 12px; width: 100%; font-weight: 700; cursor: pointer; 
            margin-top: 25px; transition: 0.3s; font-size: 1rem;
        }
        .btn-pay:hover { background: #059669; transform: translateY(-2px); }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="brand"><i class="fas fa-university"></i> KSP CU SEMARONG</div>
    <div class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="transaksi_bayar.php" class="active">Transaksi</a>
        <a href="daftar_data.php">Daftar Data</a>
    </div>
</nav>

<div class="main-content">
    <div class="form-container">
        <h2>Input Pembayaran</h2>
        <p style="font-size: 0.85rem; color: #64748b;">Wilayah TP: <strong><?= htmlspecialchars($kode_tp_user) ?></strong></p>
        
        <form action="" method="POST" id="formBayar">
            <label>Pilih Anggota</label>
            <select name="pinjaman_id" id="pilih_anggota" required onchange="updateSaldo()">
                <option value="" data-saldo="0">-- Pilih Anggota --</option>
                <?php foreach($anggota as $row): ?>
                    <option value="<?= $row['id'] ?>" data-saldo="<?= $row['saldo_akhir'] ?>">
                        <?= $row['no_agt'] ?> - <?= strtoupper($row['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="info-saldo">
                <label style="margin-top:0; color: #065f46;">Sisa Tagihan Saat Ini</label>
                <h3 id="display_saldo" style="color: #047857; font-size: 2rem; font-weight: 800;">Rp 0</h3>
            </div>

            <label>Tanggal Bayar</label>
            <input type="date" name="tgl_bayar" value="<?= date('Y-m-d') ?>" required>

            <label>Jumlah Setoran (Rp)</label>
            <input type="text" id="rupiah_mask" placeholder="0" required autocomplete="off">
            <input type="hidden" name="jumlah_bayar" id="saldo_asli">

            <label>Keterangan</label>
            <input type="text" name="keterangan" placeholder="Misal: Cicilan ke-1">

            <button type="submit" name="proses_bayar" class="btn-pay" onclick="return confirm('Proses transaksi sekarang?')">
                <i class="fas fa-paper-plane"></i> Proses Pembayaran
            </button>
        </form>
    </div>
</div>

<script>
    function updateSaldo() {
        const select = document.getElementById('pilih_anggota');
        const selectedOption = select.options[select.selectedIndex];
        const saldo = selectedOption.getAttribute('data-saldo');
        document.getElementById('display_saldo').innerText = "Rp " + new Intl.NumberFormat('id-ID').format(saldo);
    }

    const rupiahMask = document.getElementById('rupiah_mask');
    const saldoAsli = document.getElementById('saldo_asli');
    
    rupiahMask.addEventListener('keyup', function() {
        let val = this.value.replace(/[^0-9]/g, '');
        this.value = val ? new Intl.NumberFormat('id-ID').format(val) : '';
        saldoAsli.value = val; 
    });
</script>

</body>
</html>