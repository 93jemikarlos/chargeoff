<?php
// 1. Memulai session
session_start();

// 2. Sertakan Koneksi
include 'koneksi.php'; // Pastikan file ini menggunakan $pdo

// 3. Proteksi Halaman & Data Login
if (!isset($_SESSION['kode_tp'])) {
    // Data dummy untuk testing (Ganti/Hapus saat production)
    $kode_tp_login = "032006099"; 
    $nama_tp_login = "KANTOR PUSAT";
} else {
    $kode_tp_login = $_SESSION['kode_tp'];
    $nama_tp_login = $_SESSION['nama_tp'];
}

// 4. LOGIKA SIMPAN (Jalankan hanya jika form di-submit)
$notifikasi = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_simpan'])) {
    try {
        $kode_cabang = $_POST['kode_cabang'];
        $no_spp      = $_POST['no_spp'];
        $no_sk       = $_POST['no_sk'];
        $tgl_sk      = $_POST['tgl_sk'];
        $no_agt      = $_POST['no_agt'];
        $nama        = strtoupper($_POST['nama']);
        $kode_opr    = $_POST['kode_opr'];
        $saldo_co    = $_POST['saldo_co'];
        $saldo_akhir = $saldo_co; 

        $sql = "INSERT INTO pinjaman (
                    kode_cabang, no_spp, no_sk, tgl_sk, no_agt, 
                    nama, kode_opr, saldo_co, saldo_akhir, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $kode_cabang, $no_spp, $no_sk, $tgl_sk, 
            $no_agt, $nama, $kode_opr, $saldo_co, $saldo_akhir
        ]);

        // Redirect jika sukses
        header("Location: daftar_data.php?status=sukses");
        exit();

    } catch (PDOException $e) {
        $notifikasi = "<div style='padding:15px; background:#fee2e2; color:#b91c1c; border-radius:10px; margin-bottom:20px;'>
                        <strong>Gagal Simpan:</strong> " . $e->getMessage() . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data | KSP CU Semarong</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-dark: #1e3c72;
            --primary: #2563eb;
            --accent: #f39c12;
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
        .nav-links a:hover { color: white; background: rgba(255,255,255,0.15); }
        .logout-btn { background: var(--danger) !important; color: white !important; }

        .main-content { padding: 110px 20px 40px; display: flex; flex-direction: column; align-items: center; min-height: 100vh; }
        
        .form-container { 
            background: white; padding: 40px; border-radius: 20px; width: 100%; 
            max-width: 800px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border: 1px solid #e2e8f0;
            position: relative; overflow: hidden;
        }
        .form-container::before { content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 5px; background: var(--accent); }
        
        .form-header { margin-bottom: 30px; border-bottom: 1px solid #f1f5f9; padding-bottom: 20px; }
        .form-header h2 { color: var(--primary-dark); font-weight: 800; font-size: 1.5rem; display: flex; align-items: center; gap: 12px; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .full-width { grid-column: span 2; }
        
        label { display: block; margin-bottom: 8px; font-weight: 700; font-size: 0.75rem; color: #475569; text-transform: uppercase; }
        input, select { 
            width: 100%; padding: 12px 15px; border: 1px solid #e2e8f0; border-radius: 10px; outline: none; 
            font-size: 0.95rem; transition: 0.3s; background: #f8fafc;
        }
        input:focus { border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1); }
        
        .input-readonly { background: #e2e8f0 !important; cursor: not-allowed; color: #475569; font-weight: 600; }
        .input-rupiah { background: #fffbeb !important; font-weight: 800; color: #b45309; border: 1px solid #fde68a !important; font-size: 1.1rem; }
        
        .btn-submit { 
            background: var(--primary-dark); color: white; padding: 18px; border: none; border-radius: 12px; 
            cursor: pointer; width: 100%; font-weight: 800; margin-top: 30px; transition: 0.3s;
            text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-submit:hover { background: #1a3061; transform: translateY(-2px); box-shadow: 0 10px 15px rgba(30, 60, 114, 0.3); }

        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .full-width { grid-column: span 1; } }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="brand"><i class="fas fa-university"></i> KSP CU SEMARONG</div>
    <div class="nav-links">
        <a href="index.php">Beranda</a>
        <a href="daftar_data.php">Daftar Data</a>
        <a href="logout.php" class="logout-btn">Keluar</a>
    </div>
</nav>

<div class="main-content">
    <div class="form-container">
        <?php echo $notifikasi; ?>
        
        <div class="form-header">
            <h2><i class="fas fa-plus-circle" style="color: var(--accent);"></i> Tambah Pinjaman CO</h2>
            <p>Unit Aktif: <strong><?php echo $nama_tp_login; ?></strong></p>
        </div>

        <form action="" method="POST" id="loanForm">
            <div class="form-grid">
                <!-- Data Unit (Readonly) -->
                <div class="form-group full-width">
                    <label>Unit/Kantor Cabang</label>
                    <input type="text" class="input-readonly" value="<?php echo $kode_tp_login . ' - ' . $nama_tp_login; ?>" readonly>
                    <input type="hidden" name="kode_cabang" value="<?php echo $kode_tp_login; ?>">
                </div>

                <div class="form-group">
                    <label>No. SPP (15 Digit)</label>
                    <input type="text" name="no_spp" id="no_spp" maxlength="15" required placeholder="<?php echo $kode_tp_login; ?>...">
                </div>
                
                <div class="form-group">
                    <label>No. SK</label>
                    <input type="text" name="no_sk" required>
                </div>

                <div class="form-group">
                    <label>Tanggal SK</label>
                    <input type="date" name="tgl_sk" required>
                </div>

                <div class="form-group">
                    <label>No. Anggota (BA) (15 Digit)</label>
                    <input type="text" name="no_agt" id="no_agt" maxlength="15" required>
                </div>

                <div class="form-group full-width">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" style="text-transform: uppercase;" required>
                </div>

                <div class="form-group">
                    <label>Kode OPR</label>
                    <input type="text" name="kode_opr" required>
                </div>

                <div class="form-group">
                    <label>Saldo Charge Off (Rp)</label>
                    <input type="text" id="rupiah_mask" class="input-rupiah" placeholder="0" required>
                    <input type="hidden" name="saldo_co" id="saldo_asli">
                </div>
            </div>
            
            <!-- Tambahkan name="proses_simpan" agar PHP mengenali request submit -->
            <button type="submit" name="proses_simpan" class="btn-submit">
                <i class="fas fa-save"></i> Simpan ke Database
            </button>
        </form>
    </div>
</div>

<script>
    const kodeCabangLogin = "<?php echo $kode_tp_login; ?>";
    const rupiahMask = document.getElementById('rupiah_mask');
    const saldoAsli = document.getElementById('saldo_asli');

    // Format Rupiah saat mengetik
    rupiahMask.addEventListener('keyup', function() {
        let val = this.value.replace(/[^0-9]/g, '');
        this.value = formatRupiah(val);
        saldoAsli.value = val;
    });

    function formatRupiah(angka) {
        if (!angka) return "";
        return new Intl.NumberFormat('id-ID').format(angka);
    }

    // Validasi No SPP dan No BA
    document.getElementById('loanForm').addEventListener('submit', function(e) {
        const spp = document.getElementById('no_spp').value;
        const agt = document.getElementById('no_agt').value;
        let msg = "";

        if (spp.length !== 15) msg += "- No SPP harus 15 digit\n";
        if (agt.length !== 15) msg += "- No Anggota harus 15 digit\n";
        if (!spp.startsWith(kodeCabangLogin)) msg += "- No SPP harus diawali kode unit ("+kodeCabangLogin+")\n";

        if (msg !== "") {
            e.preventDefault();
            alert("⚠️ Validasi Gagal:\n" + msg);
        }
    });
</script>

</body>
</html>