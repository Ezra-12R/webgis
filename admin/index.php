<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

$statTotal    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM tb_gereja"))['jml'];
$statKatedral = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM tb_gereja WHERE kategori='Katedral'"))['jml'];
$statParoki   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM tb_gereja WHERE kategori='Paroki'"))['jml'];
$statKapela   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM tb_gereja WHERE kategori='Kapela'"))['jml'];

$result = mysqli_query($conn, "SELECT * FROM tb_gereja ORDER BY id_gereja DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - WebGIS Gereja Kupang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Dashboard WebGIS Gereja</a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-light small d-none d-md-inline">Halo, <?= e($_SESSION['admin_nama']) ?></span>
            <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-info">Lihat Peta</a>
            <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <?php if (isset($_GET['msg'])): ?>
        <div class="alert alert-success alert-dismissible fade show small" role="alert">
            <?= e($_GET['msg']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Total Lokasi</div>
                    <h3 class="fw-bold mb-0"><?= $statTotal ?></h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-danger border-4">
                <div class="card-body">
                    <div class="text-muted small">Katedral</div>
                    <h3 class="fw-bold text-danger mb-0"><?= $statKatedral ?></h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-primary border-4">
                <div class="card-body">
                    <div class="text-muted small">Gereja Paroki</div>
                    <h3 class="fw-bold text-primary mb-0"><?= $statParoki ?></h3>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm border-start border-success border-4">
                <div class="card-body">
                    <div class="text-muted small">Kapela / Stasi</div>
                    <h3 class="fw-bold text-success mb-0"><?= $statKapela ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0">Data Lokasi Gereja Katolik di Kota Kupang</h6>
            <a href="tambah.php" class="btn btn-primary btn-sm fw-semibold">
                <i class="bi bi-plus-lg"></i> Tambah Gereja
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>No</th>
                        <th>Nama Gereja</th>
                        <th>Kategori</th>
                        <th>Kecamatan</th>
                        <th>Koordinat (Lat, Lng)</th>
                        <th width="140">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <div class="fw-bold"><?= e($row['nama_gereja']) ?></div>
                            <div class="text-muted"><?= e($row['alamat']) ?></div>
                        </td>
                        <td>
                            <?php
                            $bg = 'bg-primary';
                            if ($row['kategori'] === 'Katedral') $bg = 'bg-danger';
                            if ($row['kategori'] === 'Kapela') $bg = 'bg-success';
                            ?>
                            <span class="badge <?= $bg ?>"><?= e($row['kategori']) ?></span>
                        </td>
                        <td><?= e($row['kecamatan']) ?></td>
                        <td class="font-monospace"><?= e($row['latitude']) ?>, <?= e($row['longitude']) ?></td>
                        <td>
                            <a href="edit.php?id=<?= $row['id_gereja'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <a href="hapus.php?id=<?= $row['id_gereja'] ?>" class="btn btn-sm btn-danger"
                               onclick="return confirm('Yakin ingin menghapus data gereja ini?')" title="Hapus">
                                <i class="bi bi-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
