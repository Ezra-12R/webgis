
<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Jika sudah login, arahkan sesuai jenis akun
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_admin, username, password, nama_lengkap, role
         FROM tb_admin
         WHERE username = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $res = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($res)) {

        $isValid = password_verify($password, $row['password'])
            || hash_equals(
                $row['password'],
                hash('sha256', $password)
            );

        if ($isValid) {

            session_regenerate_id(true);

            if ($row['role'] === 'admin') {

                $_SESSION['admin_id'] = $row['id_admin'];
                $_SESSION['admin_nama'] = $row['nama_lengkap'];

                header("Location: index.php");
                exit;

            } elseif ($row['role'] === 'user') {

                $_SESSION['user_id'] = $row['id_admin'];
                $_SESSION['user_nama'] = $row['nama_lengkap'];

                header("Location: ../index.php");
                exit;

            } else {
                $error = "Jenis akun tidak valid!";
            }

        } else {
            $error = "Username atau password salah!";
        }

    } else {
        $error = "Username atau password salah!";
    }

    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - WebGIS Gereja Kupang</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center justify-content-center"
      style="min-height: 100vh;">

<div class="card shadow-sm border-0"
     style="width: 100%; max-width: 400px;">

    <div class="card-body p-4">

        <div class="text-center mb-4">

            <h5 class="fw-bold text-primary mb-1">
                Login WebGIS Gereja
            </h5>

            <small class="text-muted">
                Kota Kupang &bull; Keuskupan Agung Kupang
            </small>

        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">

                <label class="form-label small fw-semibold">
                    Username
                </label>

                <input type="text"
                       name="username"
                       class="form-control"
                       placeholder="Masukkan username"
                       required
                       autofocus>

            </div>

            <div class="mb-3">

                <label class="form-label small fw-semibold">
                    Password
                </label>

                <input type="password"
                       name="password"
                       class="form-control"
                       placeholder="Masukkan password"
                       required>

            </div>

            <button type="submit"
                    class="btn btn-primary w-100 fw-semibold">
                Masuk
            </button>

        </form>

        <div class="text-center mt-3">

            <span class="text-muted small">
                Belum punya akun?
            </span>

            <a href="buat-akun.php"
               class="text-primary fw-semibold text-decoration-none small">
                Buat Akun
            </a>

        </div>

        <div class="text-center mt-3 pt-3 border-top">

            <a href="../index.php"
               class="small text-decoration-none">
                &larr; Kembali ke Peta Utama
            </a>

        </div>

    </div>
</div>

</body>
</html>
