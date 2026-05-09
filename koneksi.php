<?php
// Konfigurasi Database
$host = 'localhost';
$db   = 'db_charge_off'; // GANTI dengan nama database Anda
$user = 'root';              // Default XAMPP
$pass = '';                  // Default XAMPP (kosong)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    // Variabel $pdo yang dipanggil di dashboard/index
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Jika koneksi gagal
    die("Koneksi Database Gagal: " . $e->getMessage());
}
?>