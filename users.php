<?php
session_start();
include 'koneksi.php';

// Proteksi: Hanya Admin yang bisa masuk halaman ini
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak! Hanya Admin yang diizinkan.'); window.location='index.php';</script>";
    exit();
}

// 1. PROSES TAMBAH USER
if (isset($_POST['tambah_user'])) {
    $username = $_POST['username'];
    $password = md5($_POST['password']); 
    $kode_tp  = $_POST['kode_tp'];
    $role     = $_POST['role'];

    $sql = "INSERT INTO users (username, password, kode_tp, role) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $password, $kode_tp, $role]);
    echo "<script>alert('User berhasil ditambahkan!'); window.location='users.php';</script>";
}

// 2. PROSES EDIT USER
if (isset($_POST['edit_user'])) {
    $id = $_POST['id'];
    $username = $_POST['username'];
    $password = $_POST['password'];
    $kode_tp  = $_POST['kode_tp'];
    $role     = $_POST['role'];

    if (!empty($password)) {
        $password_hash = md5($password);
        $sql = "UPDATE users SET username=?, password=?, kode_tp=?, role=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username, $password_hash, $kode_tp, $role, $id]);
    } else {
        $sql = "UPDATE users SET username=?, kode_tp=?, role=? WHERE id=?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$username, $kode_tp, $role, $id]);
    }
    echo "<script>alert('Data user berhasil diperbarui!'); window.location='users.php';</script>";
}

// 3. PROSES HAPUS USER
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    echo "<script>alert('User dihapus!'); window.location='users.php';</script>";
}

$users = $pdo->query("SELECT * FROM users ORDER BY role ASC, kode_tp ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Users | CU Semarong</title>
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

        /* --- NAVBAR RESPONSIF --- */
        .navbar { 
            background: var(--primary-dark); color: white; 
            display: flex; justify-content: space-between; align-items: center; 
            padding: 0 40px; height: 70px; position: fixed; top: 0; width: 100%; z-index: 1000; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1); 
        }
        .navbar .brand { font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
        
        .menu-toggle { display: none; font-size: 1.5rem; cursor: pointer; color: white; }

        .nav-links { display: flex; align-items: center; gap: 5px; height: 100%; transition: 0.3s ease; }
        .nav-links a { 
            color: #cbd5e1; text-decoration: none; padding: 8px 15px; 
            font-size: 0.85rem; font-weight: 600; border-radius: 6px; transition: 0.3s; 
        }
        .nav-links a:hover, .nav-links a.active { color: white; background: rgba(255,255,255,0.1); }
        .logout-btn { background: var(--danger) !important; color: white !important; margin-left: 10px; }

        /* --- LAYOUT --- */
        .main-content { padding: 100px 20px 40px; max-width: 1200px; margin: 0 auto; }
        .container-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 30px; }

        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        h3 { color: var(--primary-dark); margin-bottom: 20px; border-left: 4px solid var(--accent); padding-left: 10px; font-size: 1.1rem; }

        /* --- FORM --- */
        label { display: block; margin-top: 15px; font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        input, select { width: 100%; padding: 12px; margin-top: 5px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 0.9rem; outline: none; background: #fcfcfc; }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .btn-save { background: var(--primary-dark); color: white; border: none; padding: 14px; width: 100%; border-radius: 10px; margin-top: 25px; cursor: pointer; font-weight: 700; transition: 0.3s; }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(30, 60, 114, 0.2); }

        /* --- TABLE --- */
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 500px; }
        th { text-align: left; padding: 15px; background: #f8fafc; color: #64748b; font-size: 0.75rem; text-transform: uppercase; border-bottom: 2px solid #edf2f7; }
        td { padding: 15px; border-bottom: 1px solid #edf2f7; font-size: 0.9rem; }

        .badge { padding: 5px 10px; border-radius: 6px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
        .badge-admin { background: #dbeafe; color: #1e40af; }
        .badge-user { background: #dcfce7; color: #166534; }

        .btn-edit { background: var(--accent); color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; margin-right: 5px; }
        .btn-delete { background: var(--danger); color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; text-decoration: none; display: inline-block; }

        /* --- MODAL --- */
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); }
        .modal-content { background: white; margin: 5% auto; padding: 30px; width: 90%; max-width: 400px; border-radius: 20px; position: relative; }

        /* --- MEDIA QUERIES --- */
        @media (max-width: 992px) {
            .container-grid { grid-template-columns: 1fr; }
            .navbar { padding: 0 20px; }
            .menu-toggle { display: block; }
            .nav-links {
                position: fixed; top: 0; right: -100%; width: 280px; height: 100vh;
                background: var(--primary-dark); flex-direction: column; padding: 80px 20px;
                box-shadow: -5px 0 20px rgba(0,0,0,0.2);
            }
            .nav-links.active { right: 0; }
            .nav-links a { width: 100%; padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); border-radius: 0; }
            .logout-btn { margin: 20px 0 0 0; width: 100%; text-align: center; justify-content: center; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="brand"><i class="fas fa-university"></i> KSP CU SEMARONG</div>
    
    <div class="menu-toggle" id="mobile-toggle">
        <i class="fas fa-bars"></i>
    </div>

    <div class="nav-links" id="nav-content">
        <a href="index.php"><i class="fas fa-home"></i>Beranda</a>
        <a href="transaksi_bayar.php"><i class="fas fa-hand-holding-usd"></i> Transaksi</a>
        <a href="riwayat_pembayaran.php"><i class="fas fa-history"></i> Riwayat</a>
        <a href="daftar_data.php"><i class="fas fa-list"></i> Daftar Data</a>
        <a href="users.php" class="active"><i class="fas fa-users-cog"></i> Users</a>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Keluar</a>
    </div>
</nav>

<div class="main-content">
    <div class="container-grid">
        <div class="card">
            <h3><i class="fas fa-user-plus"></i> Tambah User</h3>
            <form method="POST">
                <label>Username</label>
                <input type="text" name="username" placeholder="Masukkan username" required>
                
                <label>Password</label>
                <input type="password" name="password" placeholder="********" required>
                
                <label>Role</label>
                <select name="role" required>
                    <option value="user">USER (Cabang/TP)</option>
                    <option value="admin">ADMIN (Pusat)</option>
                </select>
                
                <label>Kode TP</label>
                <input type="text" name="kode_tp" placeholder="Contoh: TP01" required>
                
                <button type="submit" name="tambah_user" class="btn-save">SIMPAN PENGGUNA</button>
            </form>
        </div>

        <div class="card">
            <h3><i class="fas fa-users"></i> Daftar Pengguna</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>TP</th>
                            <th>Role</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $u): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                            <td><span style="color: #64748b; font-weight: 600;"><?= htmlspecialchars($u['kode_tp']) ?></span></td>
                            <td>
                                <span class="badge <?= $u['role'] == 'admin' ? 'badge-admin' : 'badge-user' ?>">
                                    <?= htmlspecialchars($u['role']) ?>
                                </span>
                            </td>
                            <td align="center">
                                <button class="btn-edit" onclick='openEditModal(<?= json_encode($u) ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?hapus=<?= $u['id'] ?>" class="btn-delete" onclick="return confirm('Hapus user ini?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="editModal" class="modal">
    <div class="modal-content">
        <h3><i class="fas fa-user-edit"></i> Edit Data User</h3>
        <form method="POST">
            <input type="hidden" name="id" id="edit_id">
            
            <label>Username</label>
            <input type="text" name="username" id="edit_username" required>
            
            <label>Password Baru (Opsional)</label>
            <input type="password" name="password" placeholder="Kosongkan jika tidak ganti">
            
            <label>Role</label>
            <select name="role" id="edit_role" required>
                <option value="user">USER (Cabang)</option>
                <option value="admin">ADMIN (Pusat)</option>
            </select>

            <label>Kode TP</label>
            <input type="text" name="kode_tp" id="edit_kodetp" required>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" name="edit_user" class="btn-save" style="margin-top:0;">UPDATE</button>
                <button type="button" onclick="closeModal()" class="btn-save" style="margin-top:0; background:#94a3b8;">BATAL</button>
            </div>
        </form>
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

    // Logika Modal
    const modal = document.getElementById('editModal');

    function openEditModal(user) {
        document.getElementById('edit_id').value = user.id;
        document.getElementById('edit_username').value = user.username;
        document.getElementById('edit_role').value = user.role;
        document.getElementById('edit_kodetp').value = user.kode_tp;
        modal.style.display = "block";
    }

    function closeModal() {
        modal.style.display = "none";
    }

    window.onclick = function(event) {
        if (event.target == modal) closeModal();
    }
</script>

</body>
</html>