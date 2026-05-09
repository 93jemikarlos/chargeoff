<?php
session_start();
include 'koneksi.php';

// 1. CEK LOGIN
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$kode_tp_user = $_SESSION['kode_tp'];
$role_user    = $_SESSION['role'];

// 2. AMBIL PARAMETER PENCARIAN
$search_nama = isset($_GET['search_nama']) ? $_GET['search_nama'] : '';
$tgl_mulai   = isset($_GET['tgl_mulai']) ? $_GET['tgl_mulai'] : '';
$tgl_selesai = isset($_GET['tgl_selesai']) ? $_GET['tgl_selesai'] : '';

// 3. LOGIKA QUERY DINAMIS
try {
    $query = "SELECT r.*, p.nama, p.no_agt, p.kode_cabang 
              FROM riwayat_pembayaran_co r 
              JOIN pinjaman p ON r.pinjaman_id = p.id 
              WHERE 1=1";
    $params = [];

    if ($role_user !== 'admin') {
        $query .= " AND p.kode_cabang = ?";
        $params[] = $kode_tp_user;
    }

    if (!empty($search_nama)) {
        $query .= " AND p.nama LIKE ?";
        $params[] = "%$search_nama%";
    }

    if (!empty($tgl_mulai) && !empty($tgl_selesai)) {
        $query .= " AND r.tgl_bayar BETWEEN ? AND ?";
        $params[] = $tgl_mulai;
        $params[] = $tgl_selesai;
    }

    $query .= " ORDER BY r.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pembayaran | CU Semarong</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-dark: #1e3a8a;
            --primary: #2563eb;
            --accent: #f39c12;
            --danger: #e11d48;
            --bg: #f1f5f9;
        }

        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
        body { background: var(--bg); color: #1e293b; line-height: 1.6; }

        /* --- NAVBAR RESPONSIVE --- */
        .navbar { 
            background: var(--primary-dark); color: white; 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 0 40px; height: 70px; position: fixed; top: 0; width: 100%; z-index: 1000; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
        }
        .navbar .brand { font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 10px; }
        .menu-toggle { display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        .nav-links { display: flex; align-items: center; gap: 5px; height: 100%; transition: 0.3s ease; }
        .nav-links a { 
            color: #cbd5e1; text-decoration: none; padding: 8px 15px; 
            font-size: 0.85rem; font-weight: 600; border-radius: 6px; transition: 0.3s; 
        }
        .nav-links a:hover, .nav-links a.active { color: white; background: rgba(255,255,255,0.15); }
        .logout-btn { background: var(--danger) !important; color: white !important; margin-left: 10px; }

        /* --- LAYOUT --- */
        .main-content { padding: 100px 20px 40px; max-width: 1400px; margin: 0 auto; }
        
        .header-flex { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px; flex-wrap: wrap; gap: 20px; }
        .header-flex h1 { color: var(--primary-dark); font-size: 1.7rem; font-weight: 800; }

        .btn-export { background: #059669; color: white; padding: 12px 20px; border-radius: 10px; text-decoration: none; font-weight: 700; font-size: 0.85rem; transition: 0.3s; display: inline-flex; align-items: center; border: none; cursor: pointer; }
        .btn-export:hover { background: #047857; transform: translateY(-2px); }

        /* --- SEARCH CARD --- */
        .search-card { background: white; padding: 25px; border-radius: 15px; margin-bottom: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        .search-form { display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end; }
        .form-group { display: flex; flex-direction: column; gap: 8px; flex: 1; min-width: 200px; }
        .form-group label { font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .form-group input { padding: 12px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 0.9rem; outline: none; transition: 0.3s; }
        .form-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .btn-search { background: var(--primary); color: white; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; font-weight: 700; transition: 0.3s; }
        .btn-search:hover { background: var(--primary-dark); }
        .btn-reset { background: #f1f5f9; color: #475569; text-decoration: none; padding: 12px 25px; border-radius: 10px; font-size: 0.9rem; font-weight: 700; border: 1px solid #e2e8f0; }

        /* --- TABLE --- */
        .table-container { background: white; border-radius: 15px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; overflow: hidden; }
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 1000px; }
        th { background: #f8fafc; padding: 15px; text-align: left; border-bottom: 2px solid #e2e8f0; color: var(--primary-dark); font-size: 0.75rem; text-transform: uppercase; font-weight: 700; }
        td { padding: 15px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; vertical-align: middle; }
        tr:hover td { background-color: #f8fbff; }

        .badge-tp { background: #dbeafe; padding: 4px 10px; border-radius: 6px; color: #1e40af; font-weight: 700; font-size: 0.75rem; }

        /* --- RESPONSIVE MOBILE --- */
        @media (max-width: 992px) {
            .navbar { padding: 0 20px; }
            .menu-toggle { display: block; }
            .nav-links {
                position: fixed; top: 0; right: -100%; width: 280px; height: 100vh;
                background: var(--primary-dark); flex-direction: column; padding: 100px 20px;
                box-shadow: -10px 0 30px rgba(0,0,0,0.2); gap: 10px;
            }
            .nav-links.active { right: 0; }
            .nav-links a { width: 100%; padding: 12px; font-size: 1rem; border-bottom: 1px solid rgba(255,255,255,0.1); }
            .logout-btn { margin: 20px 0 0 0; }
            
            .header-flex { flex-direction: column; align-items: stretch; }
            .btn-export { width: 100%; justify-content: center; }
            .form-group { width: 100%; }
            .btn-search, .btn-reset { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="brand">
        <i class="fas fa-university"></i> KSP CU SEMARONG
    </div>
    <div class="menu-toggle" id="mobile-toggle">
        <i class="fas fa-bars"></i>
    </div>
    <div class="nav-links" id="nav-content">
        <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
        <a href="transaksi_bayar.php"><i class="fas fa-hand-holding-usd"></i> Transaksi</a>
        <a href="riwayat_pembayaran.php" class="active"><i class="fas fa-history"></i> Riwayat</a>
        <a href="daftar_data.php"><i class="fas fa-list"></i> Daftar Data</a>
        <?php if($role_user == 'admin'): ?>
            <a href="users.php"><i class="fas fa-users-cog"></i> Users</a>
        <?php endif; ?>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar</a>
    </div>
</nav>

<div class="main-content">
    <div class="header-flex">
        <div>
            <h1>Riwayat Pembayaran</h1>
            <p style="color: #64748b; font-size: 0.9rem; margin-top: 5px;">
                Cabang: <strong><?= $kode_tp_user ?></strong> | 
                Status: <span class="badge-tp"><?= strtoupper($role_user) ?></span>
            </p>
        </div>
        <a href="export_excel.php?search_nama=<?= urlencode($search_nama) ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_selesai=<?= $tgl_selesai ?>" class="btn-export">
            <i class="fas fa-file-excel"></i> EXPORT EXCEL
        </a>
    </div>

    <div class="search-card">
        <form method="GET" class="search-form">
            <div class="form-group">
                <label>Nama Anggota</label>
                <input type="text" name="search_nama" placeholder="Cari nama..." value="<?= htmlspecialchars($search_nama) ?>">
            </div>
            <div class="form-group">
                <label>Dari Tanggal</label>
                <input type="date" name="tgl_mulai" value="<?= htmlspecialchars($tgl_mulai) ?>">
            </div>
            <div class="form-group">
                <label>Sampai Tanggal</label>
                <input type="date" name="tgl_selesai" value="<?= htmlspecialchars($tgl_selesai) ?>">
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap; width: 100%;">
                <button type="submit" class="btn-search"><i class="fas fa-search"></i> CARI</button>
                <?php if($search_nama || $tgl_mulai || $tgl_selesai): ?>
                    <a href="riwayat_pembayaran.php" class="btn-reset">RESET</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-container">
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th width="50" style="text-align: center;">No</th>
                        <th>Tanggal Bayar</th>
                        <th>NBA</th>
                        <th>Nama Anggota</th>
                        <th>Cabang</th>
                        <th style="text-align: right;">Jumlah Bayar</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($riwayat)): ?>
                        <?php $no = 1; foreach($riwayat as $row): ?>
                        <tr>
                            <td align="center" style="font-weight: 700; color: #94a3b8;"><?= $no++ ?></td>
                            <td><strong><?= date('d/m/Y', strtotime($row['tgl_bayar'])) ?></strong></td>
                            <td><code style="color: #e67e22; font-weight: 700; font-size: 0.9rem;"><?= $row['no_agt'] ?></code></td>
                            <td><strong style="color: var(--primary-dark);"><?= strtoupper($row['nama']) ?></strong></td>
                            <td><span class="badge-tp"><?= $row['kode_cabang'] ?></span></td>
                            <td align="right" style="color: #059669; font-weight: 800;">
                                Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?>
                            </td>
                            <td><i style="color: #64748b; font-size: 0.85rem;"><?= htmlspecialchars($row['keterangan']) ?: '-' ?></i></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align:center; padding: 60px;">
                                <i class="fas fa-folder-open fa-3x" style="display:block; margin-bottom:15px; color: #cbd5e1;"></i>
                                <p style="color: #94a3b8;">Tidak ditemukan data riwayat pembayaran.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    // Logika Hamburger Menu
    const mobileToggle = document.getElementById('mobile-toggle');
    const navContent = document.getElementById('nav-content');

    mobileToggle.addEventListener('click', () => {
        navContent.classList.toggle('active');
        const icon = mobileToggle.querySelector('i');
        icon.classList.toggle('fa-bars');
        icon.classList.toggle('fa-times');
    });

    // Menutup menu jika klik di luar
    document.addEventListener('click', (e) => {
        if (!mobileToggle.contains(e.target) && !navContent.contains(e.target)) {
            navContent.classList.remove('active');
            mobileToggle.querySelector('i').classList.add('fa-bars');
            mobileToggle.querySelector('i').classList.remove('fa-times');
        }
    });
</script>

</body>
</html>