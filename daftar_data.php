<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
include 'koneksi.php';

$kode_tp_user = $_SESSION['kode_tp'];
$role_user = $_SESSION['role'];
$search = isset($_GET['search']) ? $_GET['search'] : '';

try {
    // Menambahkan p.id ke select agar bisa digunakan untuk link edit/hapus
    $query = "SELECT p.*, 
              (p.saldo_co - IFNULL(SUM(r.jumlah_bayar), 0)) as sisa_saldo_real
              FROM pinjaman p
              LEFT JOIN riwayat_pembayaran_co r ON p.id = r.pinjaman_id
              WHERE 1=1"; 
    
    $params = [];
    if ($role_user != 'admin') {
        $query .= " AND p.kode_cabang = ?";
        $params[] = $kode_tp_user;
    }
    if (!empty($search)) {
        $query .= " AND (p.nama LIKE ? OR p.no_agt LIKE ?)";
        $params[] = "%$search%"; 
        $params[] = "%$search%";
    }

    $query .= " GROUP BY p.id ORDER BY p.id DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $data_pinjaman = $stmt->fetchAll();

} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Data | CU Semarong</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-dark: #1e3a8a;
            --primary: #2563eb;      
            --primary-light: #dbeafe; 
            --accent: #0ea5e9;       
            --success: #059669;
            --danger: #e11d48;
            --bg: #f1f5f9;
            --white: #ffffff;
            --text-main: #1e293b;
            --text-light: #64748b;
        }

        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
        body { background: var(--bg); color: var(--text-main); line-height: 1.6; }

        /* --- NAVBAR --- */
        .navbar { 
            background: var(--primary-dark); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 0 40px; 
            height: 70px; 
            position: sticky; 
            top: 0; 
            z-index: 1000; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
        }
        .navbar .brand { color: white; font-size: 1.25rem; font-weight: 800; display: flex; align-items: center; gap: 10px; z-index: 1001; }
        .navbar .brand i { color: var(--accent); }
        
        .menu-toggle { display: none; color: white; font-size: 1.5rem; cursor: pointer; z-index: 1001; }

        .nav-links { display: flex; gap: 5px; height: 100%; align-items: center; transition: 0.3s ease; }
        .nav-links a { 
            color: #cbd5e1; 
            text-decoration: none; 
            padding: 8px 16px; 
            font-size: 0.85rem; 
            font-weight: 600; 
            border-radius: 6px;
            transition: all 0.3s ease; 
        }
        .nav-links a:hover, .nav-links a.active { color: white; background: rgba(255,255,255,0.15); }
        .logout-btn { background: var(--danger) !important; color: white !important; }

        @media (max-width: 1024px) {
            .navbar { padding: 0 20px; }
            .menu-toggle { display: block; }
            .nav-links {
                position: fixed; top: 0; right: -100%; width: 280px; height: 100vh;
                background: var(--primary-dark); flex-direction: column; padding: 100px 20px; gap: 15px;
                box-shadow: -5px 0 15px rgba(0,0,0,0.2);
            }
            .nav-links.active { right: 0; }
            .nav-links a { width: 100%; font-size: 1rem; padding: 12px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        }

        /* --- CONTENT --- */
        .main-content { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        .header-flex { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px; flex-wrap: wrap; gap: 20px; }
        
        .action-bar { display: flex; gap: 12px; flex-wrap: wrap; }
        .search-box { position: relative; }
        .search-box input { padding: 12px 15px 12px 40px; border: 1px solid #cbd5e1; border-radius: 10px; width: 300px; font-size: 0.9rem; }

        /* Table Design */
        .table-card { background: var(--white); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); border: 1px solid #e2e8f0; overflow: hidden; }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 1000px; }
        
        th { background: #f8fafc; padding: 15px; text-align: left; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--primary-dark); border-bottom: 2px solid #e2e8f0; }
        td { padding: 15px; font-size: 0.9rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        
        .badge-cabang { background: var(--primary-light); color: var(--primary-dark); padding: 4px 10px; border-radius: 6px; font-weight: 700; font-size: 0.75rem; }
        .member-info .name { font-weight: 700; color: var(--primary-dark); display: block; }
        .currency-total { color: var(--primary); font-weight: 800; }
        .btn-tambah { background: var(--primary); color: white; padding: 12px 20px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.85rem; display: flex; align-items: center; gap: 8px; transition: 0.3s; }
        
        /* Action Buttons */
        .btn-action { font-size: 1.1rem; text-decoration: none; transition: transform 0.2s; }
        .btn-action:hover { transform: scale(1.2); }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="brand">
        <i class="fas fa-university"></i> KSP CU SEMARONG
    </div>
    <div class="menu-toggle" id="mobile-menu">
        <i class="fas fa-bars"></i>
    </div>
    <div class="nav-links" id="nav-list">
        <a href="index.php"><i class="fas fa-home"></i> &nbsp Beranda</a>
        <a href="transaksi_bayar.php"><i class="fas fa-hand-holding-usd"></i>&nbsp Transaksi</a>
        <a href="riwayat_pembayaran.php"><i class="fas fa-history"></i>&nbsp Riwayat</a>
        <a href="daftar_data.php" class="active"><i class="fas fa-list"></i>&nbsp Daftar Data</a>
        <?php if($role_user == 'admin'): ?>
            <a href="users.php"><i class="fas fa-user-shield"></i>&nbsp Users</a>
        <?php endif; ?>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar</a>
    </div>
</nav>

<div class="main-content">
    <div class="header-flex">
        <div class="header-title">
            <h1>Data Pinjaman Charge Off</h1>
            <p>Monitoring saldo secara real-time.</p>
        </div>
        
        <div class="action-bar">
            <form action="" method="GET" class="search-box">
                <i class="fas fa-search" style="position:absolute; margin: 15px; color: #94a3b8;"></i>
                <input type="text" name="search" placeholder="Cari Anggota..." value="<?= htmlspecialchars($search) ?>">
            </form>
            <a href="tambah.php" class="btn-tambah"><i class="fas fa-plus"></i> DATA BARU</a>
        </div>
    </div>

    <div class="table-card">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th width="50" style="text-align: center;">No</th>
                        <th width="100">Kode TP</th>
                        <th>Identitas Pinjaman CO</th>
                        <th>Data Anggota / NBA</th>
                        <th style="text-align: right;">Saldo Awal CO</th>
                        <th style="text-align: right;">Sisa Saldo</th>
                        <th style="text-align: center;">Opr</th>
                        <?php if($role_user == 'admin'): ?>
                            <th style="text-align: center;">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($data_pinjaman) > 0): ?>
                        <?php $no = 1; foreach ($data_pinjaman as $row): ?>
                        <tr>
                            <td align="center" style="font-weight: 700; color: #cbd5e1;"><?= $no++; ?></td>
                            <td><span class="badge-cabang"><?= htmlspecialchars($row['kode_cabang']); ?></span></td>
                            <td>
                                <div style="font-size: 0.85rem;">
                                    <span style="color: var(--text-light);">No.SPP:</span> <strong><?= htmlspecialchars($row['no_spp']); ?></strong><br>
                                    <span style="color: var(--text-light);">SK:</span> <code style="color: var(--danger);"><?= htmlspecialchars($row['no_sk']); ?></code>
                                </div>
                            </td>
                            <td>
                                <div class="member-info">
                                    <span class="name"><?= strtoupper(htmlspecialchars($row['nama'])); ?></span>
                                    <span class="no-agt">NBA: <?= htmlspecialchars($row['no_agt']); ?></span>
                                </div>
                            </td>
                            <td align="right">Rp <?= number_format($row['saldo_co'], 0, ',', '.'); ?></td>
                            <td align="right"><span class="currency-total">Rp <?= number_format($row['saldo_akhir'], 0, ',', '.'); ?></span></td>
                            <td align="center"><?= htmlspecialchars($row['kode_opr']); ?></td>
                            
                            <?php if($role_user == 'admin'): ?>
                            <td align="center">
                                <div style="display: flex; gap: 12px; justify-content: center;">
                                    <a href="edit.php?id=<?= $row['id']; ?>" class="btn-action" style="color: var(--accent);" title="Edit Data">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="hapus.php?id=<?= $row['id']; ?>" class="btn-action" style="color: var(--danger);" 
                                       onclick="return confirm('Hapus data <?= htmlspecialchars($row['nama']); ?>?')" title="Hapus Data">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="<?= ($role_user == 'admin') ? '8' : '7'; ?>" style="text-align:center; padding: 50px; color: var(--text-light);">Data tidak ditemukan.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const mobileMenu = document.getElementById('mobile-menu');
    const navList = document.getElementById('nav-list');

    mobileMenu.addEventListener('click', () => {
        navList.classList.toggle('active');
        const icon = mobileMenu.querySelector('i');
        if (navList.classList.contains('active')) {
            icon.classList.replace('fa-bars', 'fa-times');
        } else {
            icon.classList.replace('fa-times', 'fa-bars');
        }
    });

    document.addEventListener('click', (e) => {
        if (!mobileMenu.contains(e.target) && !navList.contains(e.target)) {
            navList.classList.remove('active');
            mobileMenu.querySelector('i').classList.add('fa-bars');
            mobileMenu.querySelector('i').classList.remove('fa-times');
        }
    });
</script>

</body>
</html>