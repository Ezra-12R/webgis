<?php
// Konfigurasi Koneksi Database MySQL
$host     = "localhost";
$user     = "root";
$password = "16062006"; // Kosongkan jika default WampServer / XAMPP
$database = "db_webgis_gereja";

$conn = mysqli_connect($host, $user, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// Helper untuk mencegah XSS saat mencetak teks
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
?>
