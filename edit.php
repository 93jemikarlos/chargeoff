<?php
session_start();
// Proteksi halaman: Hanya admin yang bisa edit (sesuai logika daftar_data.php)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include 'koneksi.php';

$id = isset($_GET['id']) ? $_GET['id'] : null;
if (!$id) {
    header("Location: daftar_data.php");
    exit();
}

// Ambil data lama
try {
    $stmt = $pdo->prepare("SELECT * FROM pinjaman WHERE id = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch();

    if (!$data) {
        die("Data tidak ditemukan.");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Proses Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $no_agt = $_POST['no_agt'];
    $no_spp = $_POST['no_spp'];
    $no_sk = $_POST['no_sk'];
    $saldo_akhir = $_POST['saldo_akhir'];
    $kode_cabang = $_POST['kode_cabang'];

    try {
        $sql = "UPDATE pinjaman SET 
                nama = ?, 
                no_agt = ?, 
                no_spp = ?, 
                no_sk = ?, 
                saldo_akhir = ?, 
                kode_cabang = ? 
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$nama, $no_agt, $no_spp, $no_sk, $saldo_akhir, $kode_cabang, $id]);

        header("Location: daftar_data.php?status=success");
        exit();
    } catch (Exception $e) {
        $error = "Gagal memperbarui data: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data | CU Semarong</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-dark: #1e3a8a;
            --primary: #2563eb;      
            --bg: #f1f5f9;
            --white: #ffffff;
            --text-main: #1e293b;
            --text-light: #64748b;
            --danger: #e11d48;
        }

        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
        body { background: var(--bg); color: var(--text-main); padding-bottom: 50px; }

        .navbar { 
            background: var(--primary-dark); 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 0 40px; 
            height: 70px; 
            margin-bottom: 30px;
        }
        .navbar .brand { color: white; font-size: 1.25rem; font-weight: 800; text-decoration: none; }

        .container { max-width: 600px; margin: 0 auto; padding: 0 20px; }
        .card { background: var(--white); padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); }
        
        h2 { margin-bottom: 20px; color: var(--primary-dark); display: flex; align-items: center; gap: 10px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 0.9rem; color: var(--text-light); }
        .form-control { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #cbd5e1; 
            border-radius: 8px; 
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        .form-control:focus { outline: none; border-color: var(--primary); }

        .btn-group { display: flex; gap: 10px; margin-top: 25px; }
        .btn { 
            flex: 1; 
            padding: 12px; 
            border-radius: 8px; 
            font-weight: 700; 
            cursor: pointer; 
            text-align: center; 
            text-decoration: none;
            border: none;
            transition: 0.3s;
        }
        .btn-save { background: var(--primary); color: white; }
        .btn-save:hover { background: var(--primary-dark); }
        .btn-cancel { background: #e2e8f0; color: var(--text-main); }
        .btn-cancel:hover { background: #cbd5e1; }

        .alert { background: #fee2e2; color: var(--danger); padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 0.85rem; }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand"><i class="fas fa-university"></i> CU SEMARONG</a>
</nav>

<div class="container">
    <div class="card">
        <h2><i class="fas fa-edit"></i> Edit Data Pinjaman</h2>
        
        <?php if(isset($error)): ?>
            <div class="alert"><?= $error ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <div class="form-group">
                <label>Kode Cabang (TP)</label>
                <input type="text" name="kode_cabang" class="form-control" value="<?= htmlspecialchars($data['kode_cabang']) ?>" required>
            </div>

            <div class="form-group">
                <label>Nama Anggota</label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama']) ?>" required>
            </div>

            <div class="form-group">
                <label>Nomor Anggota (NBA)</label>
                <input type="text" name="no_agt" class="form-control" value="<?= htmlspecialchars($data['no_agt']) ?>" required>
            </div>

            <div class="form-group">
                <label>Nomor SPP</label>
                <input type="text" name="no_spp" class="form-control" value="<?= htmlspecialchars($data['no_spp']) ?>" required>
            </div>

            <div class="form-group">
                <label>Nomor SK</label>
                <input type="text" name="no_sk" class="form-control" value="<?= htmlspecialchars($data['no_sk']) ?>" required>
            </div>

            <div class="form-group">
                <label>Saldo Awal CO (Rp)</label>
                <input type="number" name="saldo_akhir" class="form-control" value="<?= htmlspecialchars($data['saldo_akhir']) ?>" required>
            </div>

            <div class="btn-group">
                <a href="daftar_data.php" class="btn btn-cancel">Batal</a>
                <button type="submit" class="btn btn-save">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>