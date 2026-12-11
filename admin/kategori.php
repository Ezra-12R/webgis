<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

$error = '';
$success = isset($_GET['msg']) ? $_GET['msg'] : '';

// Tambah Kategori Baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'tambah') {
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
            $error = "Kategori '$nama_kategori' sudah ada.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO tb_kategori (nama_kategori, warna, urutan) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssi", $nama_kategori, $warna, $urutan);
            if (mysqli_stmt_execute($stmt)) {
                header("Location: kategori.php?msg=" . urlencode("Kategori '$nama_kategori' berhasil ditambahkan!"));
                exit;
            } else {
                $error = "Gagal menambahkan kategori: " . mysqli_error($conn);
            }
        }
    }
}

// Edit Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'edit') {
    $id_kategori   = intval($_POST['id_kategori']);
    $nama_lama     = trim($_POST['nama_lama'] ?? '');
    $nama_kategori = trim($_POST['nama_kategori'] ?? '');
    $warna         = trim($_POST['warna'] ?? '#1d4ed8');
    $urutan        = intval($_POST['urutan'] ?? 10);

    if ($nama_kategori === '') {
        $error = "Nama kategori wajib diisi.";
    } else {
        $upd = mysqli_prepare($conn, "UPDATE tb_kategori SET nama_kategori = ?, warna = ?, urutan = ? WHERE id_kategori = ?");
        mysqli_stmt_bind_param($upd, "ssii", $nama_kategori, $warna, $urutan, $id_kategori);
        if (mysqli_stmt_execute($upd)) {
            if ($nama_lama !== '' && $nama_lama !== $nama_kategori) {
                $sync = mysqli_prepare($conn, "UPDATE tb_gereja SET kategori = ? WHERE kategori = ?");
                mysqli_stmt_bind_param($sync, "ss", $nama_kategori, $nama_lama);
                mysqli_stmt_execute($sync);
            }
            header("Location: kategori.php?msg=" . urlencode("Data kategori berhasil diperbarui!"));
            exit;
        } else {
            $error = "Gagal memperbarui kategori: " . mysqli_error($conn);
        }
    }
}

// Hapus Kategori
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    $qKat = mysqli_prepare($conn, "SELECT nama_kategori FROM tb_kategori WHERE id_kategori = ?");
    mysqli_stmt_bind_param($qKat, "i", $id_hapus);
    mysqli_stmt_execute($qKat);
    $katRow = mysqli_fetch_assoc(mysqli_stmt_get_result($qKat));

    if ($katRow) {
        $namaKat = $katRow['nama_kategori'];
        $qCekGereja = mysqli_prepare($conn, "SELECT COUNT(*) AS jml FROM tb_gereja WHERE kategori = ?");
        mysqli_stmt_bind_param($qCekGereja, "s", $namaKat);
        mysqli_stmt_execute($qCekGereja);
        $dipakai = mysqli_fetch_assoc(mysqli_stmt_get_result($qCekGereja))['jml'];

        if ($dipakai > 0) {
            $error = "Kategori '$namaKat' tidak dapat dihapus karena masih dipakai oleh $dipakai data gereja.";
        } else {
            $del = mysqli_prepare($conn, "DELETE FROM tb_kategori WHERE id_kategori = ?");
            mysqli_stmt_bind_param($del, "i", $id_hapus);
            mysqli_stmt_execute($del);
            header("Location: kategori.php?msg=" . urlencode("Kategori '$namaKat' berhasil dihapus."));
            exit;
        }
    }
}

$sqlList = "SELECT k.*, (SELECT COUNT(*) FROM tb_gereja g WHERE g.kategori = k.nama_kategori) AS jumlah_gereja
            FROM tb_kategori k
            ORDER BY k.urutan ASC, k.nama_kategori ASC";
$listKategori = mysqli_query($conn, $sqlList);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kategori Gereja - Admin WebGIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">Dashboard WebGIS Gereja</a>
            <div class="d-flex align-items-center gap-2">
                <a href="index.php" class="btn btn-sm btn-outline-light">&larr; Data Gereja</a>
                <a href="logout.php" class="btn btn-sm btn-danger">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show small" role="alert">
                <?= e($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show small" role="alert">
                <?= e($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Data Kategori Gereja Katolik</h6>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="index.php" class="btn btn-outline-secondary btn-sm fw-semibold">
                        &larr; Kembali ke Data Gereja
                    </a>
                    <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahKat">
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
                            <th width="60">No</th>
                            <th>Nama Kategori</th>
                            <th width="150">Warna Pin & Badge</th>
                            <th width="110">Urutan</th>
                            <th width="140">Jumlah Gereja</th>
                            <th width="130">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1;
                        while ($row = mysqli_fetch_assoc($listKategori)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?= e($row['warna']) ?>; font-size: 0.82rem;">
                                        <?= e($row['nama_kategori']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="d-inline-block rounded-circle border me-1" style="width:14px; height:14px; background:<?= e($row['warna']) ?>; vertical-align:middle;"></span>
                                    <code class="text-muted"><?= e($row['warna']) ?></code>
                                </td>
                                <td><?= (int) $row['urutan'] ?></td>
                                <td><span class="fw-semibold"><?= (int) $row['jumlah_gereja'] ?></span> lokasi</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editKatModal<?= $row['id_kategori'] ?>"
                                        title="Edit">
                                        <i class="bi bi-pencil-square"></i>
                                    </button>
                                    <?php if ((int) $row['jumlah_gereja'] === 0): ?>
                                        <a href="kategori.php?hapus=<?= $row['id_kategori'] ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Yakin ingin menghapus kategori ini?')"
                                            title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-secondary" disabled title="Masih digunakan data gereja">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Modal Edit Kategori -->
                            <div class="modal fade" id="editKatModal<?= $row['id_kategori'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <div class="modal-header">
                                                <h6 class="modal-title fw-bold">Edit Data Kategori</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="aksi" value="edit">
                                                <input type="hidden" name="id_kategori" value="<?= $row['id_kategori'] ?>">
                                                <input type="hidden" name="nama_lama" value="<?= e($row['nama_kategori']) ?>">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Nama Kategori *</label>
                                                    <input type="text" name="nama_kategori" class="form-control" value="<?= e($row['nama_kategori']) ?>" required>
                                                </div>
                                                <div class="row g-2">
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Warna Pin & Badge</label>
                                                        <input type="color" name="warna" class="form-control form-control-color w-100" value="<?= e($row['warna']) ?>">
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Urutan Tampil</label>
                                                        <input type="number" name="urutan" class="form-control" value="<?= (int) $row['urutan'] ?>" min="1" max="99">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-warning btn-sm fw-semibold">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Kategori -->
    <div class="modal fade" id="modalTambahKat" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST">
                    <div class="modal-header bg-success text-white">
                        <h6 class="modal-title fw-bold"><i class="bi bi-tag-fill me-1"></i> Tambah Kategori Baru</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="aksi" value="tambah">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Kategori *</label>
                            <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Kuasi Paroki / Stasi / Kapel Biara" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Warna Pin & Badge</label>
                                <input type="color" name="warna" class="form-control form-control-color w-100" value="#7c3aed">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Urutan Tampil</label>
                                <input type="number" name="urutan" class="form-control" value="4" min="1" max="99">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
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