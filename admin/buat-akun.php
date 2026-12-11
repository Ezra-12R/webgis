
<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if ($nama === '' || $username === '' || $password === '') {
        $error = "Semua kolom wajib diisi!";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter!";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok!";
    } else {

        $cek = mysqli_prepare(
            $conn,
            "SELECT id_admin FROM tb_admin WHERE username = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);

        if (mysqli_stmt_num_rows($cek) > 0) {
            $error = "Username sudah digunakan!";
        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
             "INSERT INTO tb_admin
(nama_lengkap, username, password, role)
VALUES (?, ?, ?, 'user')"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $nama,
                $username,
                $hash
            );

            if (mysqli_stmt_execute($stmt)) {
                $success = "Akun berhasil dibuat! Silakan login.";
            } else {
                $error = "Gagal membuat akun!";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Buat Akun Admin - WebGIS Gereja</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    background: #f6f8fb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: Arial, sans-serif;
    padding: 20px;
}

.register-card {
    width: 100%;
    max-width: 485px;
    background: #ffffff;
    padding: 32px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}

.logo-icon {
    width: 55px;
    height: 55px;
    border-radius: 14px;
    background: #eaf2ff;
    color: #1671ed;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 27px;
    margin: 0 auto 15px;
}

.title {
    color: #1671ed;
    font-size: 24px;
    font-weight: bold;
    text-align: center;
}

.subtitle {
    text-align: center;
    color: #777;
    font-size: 14px;
    margin-bottom: 28px;
}

.form-label {
    font-size: 14px;
    font-weight: 600;
    color: #333;
}

.form-control {
    height: 46px;
    border-radius: 8px;
    border: 1px solid #dedede;
    padding: 10px 14px;
}

.form-control:focus {
    border-color: #1671ed;
    box-shadow: 0 0 0 3px rgba(22,113,237,0.15);
}

.btn-register {
    height: 47px;
    background: #1671ed;
    color: white;
    width: 100%;
    border: none;
    border-radius: 8px;
    font-weight: bold;
    font-size: 15px;
    transition: 0.2s;
}

.btn-register:hover {
    background: #075ac5;
    color: white;
}

.back-link {
    color: #1671ed;
    text-decoration: none;
    font-size: 14px;
}

.back-link:hover {
    text-decoration: underline;
}
</style>
</head>

<body>

<div class="register-card">

    <div class="logo-icon">
        <i class="bi bi-person-plus-fill"></i>
        👤
    </div>

    <h3 class="title">Buat Akun Admin</h3>

    <p class="subtitle">
        WebGIS Gereja<br>
        Kota Kupang • Keuskupan Agung Kupang
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger small">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success small">
            <?= htmlspecialchars($success) ?>
            <br>
            <a href="login.php">Masuk ke halaman login</a>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label">Nama Lengkap</label>
            <input
                type="text"
                name="nama_lengkap"
                class="form-control"
                placeholder="Masukkan nama lengkap"
                required>
        </div>

        <div class="mb-3">
            <label class="form-label">Username</label>
            <input
                type="text"
                name="username"
                class="form-control"
                placeholder="Buat username"
                required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Minimal 8 karakter"
                minlength="8"
                required>
        </div>

        <div class="mb-4">
            <label class="form-label">Konfirmasi Password</label>
            <input
                type="password"
                name="konfirmasi"
                class="form-control"
                placeholder="Masukkan ulang password"
                required>
        </div>

        <button type="submit" class="btn-register">
            Buat Akun Sekarang
        </button>

    </form>

    <div class="text-center mt-4 pt-3 border-top">
        <a href="login.php" class="back-link">
            ← Kembali ke Halaman Login
        </a>
    </div>

</div>

</body>
</html>
