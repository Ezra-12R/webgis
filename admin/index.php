<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

// Pastikan tabel tb_kategori tersedia
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS `tb_kategori` (
      `id_kategori` INT(11) NOT NULL AUTO_INCREMENT,
      `nama_kategori` VARCHAR(100) NOT NULL UNIQUE,
      `warna` VARCHAR(20) NOT NULL DEFAULT '#1d4ed8',
      `urutan` INT(11) NOT NULL DEFAULT 10,
      PRIMARY KEY (`id_kategori`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

mysqli_query($conn, "
    INSERT IGNORE INTO `tb_kategori` (`nama_kategori`, `warna`, `urutan`) VALUES
    ('Katedral', '#b91c1c', 1),
    ('Paroki', '#1d4ed8', 2),
    ('Kapela', '#059669', 3)
");

$error = '';

// Proses Tambah Kategori dari Modal Dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah_kategori') {
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    $warna         = trim($_POST['warna'] ?? '#7c3aed');
    $urutan        = intval($_POST['urutan'] ?? 10);

    if ($nama_kategori === '') {
        $error = "Nama kategori wajib diisi.";
    } else {
        $cek = mysqli_prepare($conn, "SELECT id_kategori FROM tb_kategori WHERE nama_kategori = ?");
        mysqli_stmt_bind_param($cek, "s", $nama_kategori);
        mysqli_stmt_execute($cek);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($cek))) {
            $error = "Kategori '$nama_kategori' sudah terdaftar.";
        } else {
            $stmtKat = mysqli_prepare($conn, "INSERT INTO tb_kategori (nama_kategori, warna, urutan) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmtKat, "ssi", $nama_kategori, $warna, $urutan);
            if (mysqli_stmt_execute($stmtKat)) {
                header("Location: index.php?msg=" . urlencode("Kategori '$nama_kategori' berhasil ditambahkan!"));
                exit;
            } else {
                $error = "Gagal menyimpan kategori: " . mysqli_error($conn);
            }
        }
    }
}

$statTotal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM tb_gereja"))['jml'];

// Ambil statistik & warna tiap kategori secara dinamis
$qStats = mysqli_query($conn, "
    SELECT k.id_kategori, k.nama_kategori, k.warna, COUNT(g.id_gereja) AS jml
    FROM tb_kategori k
    LEFT JOIN tb_gereja g ON g.kategori = k.nama_kategori
    GROUP BY k.id_kategori, k.nama_kategori, k.warna
    ORDER BY k.urutan ASC, k.nama_kategori ASC
");
$kategoriStats = [];
$warnaMap = [];
while ($st = mysqli_fetch_assoc($qStats)) {
    $kategoriStats[] = $st;
    $warnaMap[$st['nama_kategori']] = $st['warna'];
}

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

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                <?= e($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Kartu Statistik Dinamis -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Lokasi</div>
                        <h3 class="fw-bold mb-0"><?= $statTotal ?></h3>
                    </div>
                </div>
            </div>
            <?php foreach ($kategoriStats as $ks): ?>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm" style="border-left: 4px solid <?= e($ks['warna']) ?> !important;">
                        <div class="card-body">
                            <div class="text-muted small"><?= e($ks['nama_kategori']) ?></div>
                            <h3 class="fw-bold mb-0" style="color: <?= e($ks['warna']) ?>;"><?= (int) $ks['jml'] ?></h3>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Tabel Data Gereja dengan Tombol Aksi Sejajar -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Data Lokasi Gereja Katolik di Kota Kupang</h6>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="kategori.php" class="btn btn-outline-dark btn-sm fw-semibold">
                        <i class="bi bi-tags"></i> Lihat Data Kategori (<?= count($kategoriStats) ?>)
                    </a>
                    <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
                        <i class="bi bi-plus-lg"></i> Tambah Kategori
                    </button>
                    <a href="tambah.php" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-plus-lg"></i> Tambah Gereja
                    </a>
                </div>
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
                        <?php $no = 1;
                        while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <div class="fw-bold"><?= e($row['nama_gereja']) ?></div>
                                    <div class="text-muted"><?= e($row['alamat']) ?></div>
                                </td>
                                <td>
                                    <?php $badgeColor = $warnaMap[$row['kategori']] ?? '#1d4ed8'; ?>
                                    <span class="badge" style="background-color: <?= e($badgeColor) ?>;"><?= e($row['kategori']) ?></span>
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

    <!-- Modal Tambah Kategori -->
    <div class="modal fade" id="modalTambahKategori" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST">
                    <div class="modal-header bg-success text-white">
                        <h6 class="modal-title fw-bold"><i class="bi bi-tag-fill me-1"></i> Tambah Kategori Baru</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="aksi" value="tambah_kategori">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Kategori *</label>
                            <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Kuasi Paroki / Stasi / Kapel Biara" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Warna Pin & Badge</label>
                                <input type="color" name="warna" class="form-control form-control-color w-100" value="#7c3aed" title="Pilih warna marker di peta">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Urutan Tampil</label>
                                <input type="number" name="urutan" class="form-control" value="<?= count($kategoriStats) + 1 ?>" min="1" max="99">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <a href="kategori.php" class="btn btn-outline-secondary btn-sm me-auto">Lihat Semua Kategori</a>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">Simpan Kategori</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>