<?php
session_start();
include 'koneksi.php';

// --- 1. LOGIKA LOGOUT ---
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_destroy();
    header("Location: index.php");
    exit();
}

// --- 2. LOGIKA PROSES LOGIN ---
$error = ""; 
if (isset($_POST['login'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $pass_md5 = md5($pass); 

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$user]);
    $result = $stmt->fetch();

    if ($result && $pass_md5 == $result['password']) {
        $_SESSION['user_id']  = $result['id'];
        $_SESSION['username'] = $result['username'];
        $_SESSION['role']     = $result['role'];
        $_SESSION['kode_tp']  = $result['kode_tp'];
        
        header("Location: index.php");
        exit();
    } else {
        $error = "Username atau Password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aplikasi Charge Off | KSP CU SEMARONG</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-bg: #f8fafc;
            --menu-blue: #1e3c72;
            --accent-gold: #c5a059;
            --white-glass: rgba(255, 255, 255, 0.9);
            --danger: #e74c3c;
        }

        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; margin: 0; padding: 0; }
        body { background: #f1f5f9; min-height: 100vh; color: #2d3436; }

        /* --- STYLE LOGIN MEWAH & CERAH --- */
        .login-page {
            background: radial-gradient(circle at top right, #ffffff, #e2e8f0);
            height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .login-page::before {
            content: '';
            position: absolute;
            width: 600px; height: 600px;
            background: linear-gradient(135deg, rgba(30, 60, 114, 0.05) 0%, rgba(212, 175, 55, 0.05) 100%);
            border-radius: 50%;
            top: -150px; right: -150px;
            z-index: 0;
        }

        .login-card { 
            background: var(--white-glass);
            backdrop-filter: blur(20px);
            padding: 50px 40px; 
            border-radius: 30px; 
            width: 95%; 
            max-width: 420px; 
            text-align: center; 
            border: 1px solid rgba(255, 255, 255, 1);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 10;
        }

        .login-card h2 {
            color: #1e293b;
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 5px;
        }

        .login-card .subtitle {
            font-size: 0.75rem; 
            color: #64748b; 
            margin-bottom: 35px; 
            letter-spacing: 2px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
            text-align: left;
        }

        .input-group i:not(.password-toggle) {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
        }

        /* --- STYLE BARU UNTUK IKON MATA --- */
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #94a3b8;
            transition: color 0.3s;
            z-index: 20;
        }
        .password-toggle:hover {
            color: var(--accent-gold);
        }

        .login-card input {
            width: 100%; 
            padding: 15px 45px 15px 45px; 
            border-radius: 15px;
            border: 2px solid #f1f5f9; 
            background: #f8fafc; 
            color: #1e293b;
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }

        .login-card input:focus {
            outline: none;
            border-color: var(--accent-gold);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.1);
        }

        .btn-login {
            width: 100%; 
            padding: 16px; 
            background: #1e293b; 
            border: none; 
            border-radius: 15px; 
            font-weight: 700; 
            cursor: pointer; 
            color: white;
            font-size: 0.9rem;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            box-shadow: 0 10px 15px -3px rgba(30, 41, 59, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            background: #334155;
            box-shadow: 0 20px 25px -5px rgba(30, 41, 59, 0.2);
        }

        /* --- NAVBAR --- */
        .navbar { 
            background: var(--menu-blue); color: white; 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 0 30px; height: 70px; position: fixed; top: 0; width: 100%; z-index: 1000;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
        }
        .brand { font-weight: 700; font-size: 1.1rem; color:yellow; }
        .nav-links { display: flex; align-items: center; }
        .nav-links a { 
            color: #ffffff; text-decoration: none; margin-left: 20px; 
            font-weight: 600; font-size: 0.85rem; transition: 0.3s;
            opacity: 0.9;
        }
        .nav-links a:hover { opacity: 1; color: var(--accent-gold); }
        .menu-toggle { display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        /* --- DASHBOARD --- */
        .main-content { padding: 100px 30px 50px; }
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); position: relative; }
        .card::before { content: ''; position: absolute; left: 0; top: 0; height: 100%; width: 5px; background: var(--menu-blue); border-radius: 20px 0 0 20px; }

        @media (max-width: 850px) {
            .menu-toggle { display: block; }
            .nav-links {
                position: absolute; top: 70px; right: -100%; width: 260px; height: 100vh;
                background: var(--menu-blue); flex-direction: column; align-items: flex-start;
                padding: 30px; transition: 0.4s ease; box-shadow: -5px 0 15px rgba(0,0,0,0.2);
            }
            .nav-links.active { right: 0; }
            .nav-links a { margin: 15px 0; font-size: 1rem; width: 100%; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px; }
        }
    </style>
</head>
<body>

<?php if (!isset($_SESSION['user_id'])): ?>
    <div class="login-page">
        <div class="login-card">
            <div style="width: 70px; height: 70px; background: #1e293b; margin: 0 auto 20px; border-radius: 20px; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 20px rgba(0,0,0,0.1);">
                <i class="fas fa-users" style="color: var(--accent-gold); font-size: 2rem;"></i>
            </div>

            <h2>KSP CU SEMARONG</h2>
            <p class="subtitle">Sistem Penampung Charge Off</p>
            
            <?php if ($error != ""): ?>
                <div style="background: #fff5f5; color: #c0392b; padding: 12px; border-radius: 12px; margin-bottom: 20px; font-size: 0.85rem; border: 1px solid #fed7d7;">
                    <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="Username" required>
                </div>
                
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" placeholder="Password" required>
                    <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                </div>

                <button type="submit" name="login" class="btn-login">
                    MASUK SEKARANG <i class="fas fa-arrow-right" style="margin-left: 8px;"></i>
                </button>
            </form>
            
            <p style="margin-top: 30px; font-size: 0.75rem; color: #94a3b8;">
                &copy; 2026 KSP CU Semarong | By JK
            </p>
        </div>
    </div>

<?php else: ?>
    <?php
    $kode_tp_user = $_SESSION['kode_tp'];
    $role_user = $_SESSION['role'];

    if ($role_user == 'admin') {
        $stmt = $pdo->query("SELECT SUM(saldo_akhir) as total_co, COUNT(*) as total_data FROM pinjaman");
    } else {
        $stmt = $pdo->prepare("SELECT SUM(saldo_akhir) as total_co, COUNT(*) as total_data FROM pinjaman WHERE kode_cabang = ?");
        $stmt->execute([$kode_tp_user]);
    }
    $summary = $stmt->fetch();
    ?>

    <nav class="navbar">
        <div class="brand">
            [ APLIKASI SISTEM PENAMPUNG CHARGE OFF KSP CU SEMARONG ]
        </div>

        <div class="menu-toggle" id="mobile-toggle">
            <i class="fas fa-bars"></i>
        </div>

        <div class="nav-links" id="nav-content">
            <a href="index"><i class="fas fa-home"></i> &nbsp; Beranda</a>
            <a href="transaksi_bayar"><i class="fas fa-hand-holding-usd"></i>&nbsp; Transaksi</a>
            <a href="riwayat_pembayaran"><i class="fas fa-history"></i>&nbsp; Riwayat</a>
            <a href="daftar_data"><i class="fas fa-list"></i>&nbsp; Daftar Data</a>
            <?php if($role_user == 'admin'): ?>
                <a href="users"><i class="fas fa-user-shield"></i>&nbsp; Users</a>
            <?php endif; ?>
            <a href="?action=logout" style="color: #ff9f9f;"><i class="fas fa-sign-out-alt"></i> Keluar</a>
        </div>
    </nav>

    <div class="main-content">
        <div style="margin-bottom: 30px;">
            <h2 style="color: #1e293b;">Selamat Datang ...</h2>
            <p>Halo, <strong><?= $_SESSION['username'] ?></strong> (<?= $role_user ?>)</p>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <p style="color: #64748b; font-size: 0.8rem; font-weight: 700; text-transform: uppercase;">Saldo Charge Off</p>
                <h2 style="font-size: 2rem; color: var(--menu-blue);">Rp <?= number_format($summary['total_co'] ?? 0, 0, ',', '.') ?></h2>
            </div>
            <div class="card">
                <p style="color: #64748b; font-size: 0.8rem; font-weight: 700; text-transform: uppercase;">Total Rekening</p>
                <h2 style="font-size: 2rem; color: var(--menu-blue);"><?= number_format($summary['total_data'] ?? 0, 0, ',', '.') ?> Akun</h2>
            </div>
        </div>
    </div>
<?php endif; ?>

    <script>
        // Logika Toggle Menu Mobile
        const mobileToggle = document.getElementById('mobile-toggle');
        const navContent = document.getElementById('nav-content');

        if(mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                navContent.classList.toggle('active');
                const icon = mobileToggle.querySelector('i');
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-times');
            });
        }

        // Logika Toggle Lihat Password
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#password');

        if(togglePassword) {
            togglePassword.addEventListener('click', function () {
                // Ubah tipe input
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Ubah ikon mata
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
        }
    </script>
</body>
</html>