<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

// 1. Pastikan tabel tb_kategori tersedia & kolom kategori di tb_gereja menerima kategori baru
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

$colInfo = mysqli_fetch_assoc(mysqli_query($conn, "SHOW COLUMNS FROM tb_gereja LIKE 'kategori'"));
if ($colInfo && stripos($colInfo['Type'], 'enum') !== false) {
    mysqli_query($conn, "ALTER TABLE `tb_gereja` MODIFY `kategori` VARCHAR(100) NOT NULL DEFAULT 'Paroki'");
}

$error = '';

// 2. Proses Tambah Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_kategori') {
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

// 3. Proses Edit Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'edit_kategori') {
    $id_kategori   = intval($_POST['id_kategori'] ?? 0);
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
            header("Location: index.php?msg=" . urlencode("Data kategori berhasil diperbarui!"));
            exit;
        } else {
            $error = "Gagal memperbarui kategori: " . mysqli_error($conn);
        }
    }
}

// 4. Proses Hapus Kategori
if (isset($_GET['hapus_kategori'])) {
    $id_hapus = intval($_GET['hapus_kategori']);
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
            $error = "Kategori '$namaKat' tidak dapat dihapus karena masih digunakan oleh $dipakai data gereja.";
        } else {
            $del = mysqli_prepare($conn, "DELETE FROM tb_kategori WHERE id_kategori = ?");
            mysqli_stmt_bind_param($del, "i", $id_hapus);
            mysqli_stmt_execute($del);
            header("Location: index.php?msg=" . urlencode("Kategori '$namaKat' berhasil dihapus."));
            exit;
        }
    }
}

// 5. Ambil Statistik & Data Kategori
$statTotal = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM tb_gereja"))['jml'];

$qStats = mysqli_query($conn, "
    SELECT k.id_kategori, k.nama_kategori, k.warna, k.urutan, COUNT(g.id_gereja) AS jml
    FROM tb_kategori k
    LEFT JOIN tb_gereja g ON g.kategori = k.nama_kategori
    GROUP BY k.id_kategori, k.nama_kategori, k.warna, k.urutan
    ORDER BY k.urutan ASC, k.nama_kategori ASC
");
$kategoriStats = [];
$warnaMap = [];
while ($st = mysqli_fetch_assoc($qStats)) {
    $kategoriStats[] = $st;
    $warnaMap[$st['nama_kategori']] = $st['warna'];
}

// 6. Query Pencarian & Filter Data Gereja
$filterQ         = trim($_GET['q'] ?? '');
$filterKategori  = trim($_GET['kategori'] ?? '');
$filterKecamatan = trim($_GET['kecamatan'] ?? '');

$sqlGereja = "SELECT * FROM tb_gereja WHERE 1=1";
$params = [];
$types  = "";

if ($filterQ !== '') {
    $sqlGereja .= " AND (nama_gereja LIKE ? OR alamat LIKE ? OR kategori LIKE ? OR kecamatan LIKE ?)";
    $likeQ = "%" . $filterQ . "%";
    $params[] = $likeQ;
    $params[] = $likeQ;
    $params[] = $likeQ;
    $params[] = $likeQ;
    $types .= "ssss";
}

if ($filterKategori !== '') {
    $sqlGereja .= " AND kategori = ?";
    $params[] = $filterKategori;
    $types .= "s";
}

if ($filterKecamatan !== '') {
    $sqlGereja .= " AND kecamatan = ?";
    $params[] = $filterKecamatan;
    $types .= "s";
}

$sqlGereja .= " ORDER BY id_gereja DESC";
$stmtGereja = mysqli_prepare($conn, $sqlGereja);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmtGereja, $types, ...$params);
}
mysqli_stmt_execute($stmtGereja);
$result = mysqli_stmt_get_result($stmtGereja);
$jumlahTampil = mysqli_num_rows($result);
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

        <!-- Tabel Data Lokasi Gereja -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">Data Lokasi Gereja Katolik di Kota Kupang</h6>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-outline-dark btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalLihatKategori">
                        <i class="bi bi-tags"></i> Lihat Data Kategori (<?= count($kategoriStats) ?>)
                    </button>
                    <button type="button" class="btn btn-success btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTambahKategori">
                        <i class="bi bi-plus-lg"></i> Tambah Kategori
                    </button>
                    <a href="tambah.php" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-plus-lg"></i> Tambah Gereja
                    </a>
                </div>
            </div>

            <!-- Bar Pencarian & Filter Data Gereja -->
            <div class="card-body bg-light border-bottom py-2">
                <form method="GET" id="formCariGereja" class="row g-2 align-items-center">
                    <div class="col-md-5">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                            <input type="text"
                                name="q"
                                id="searchGereja"
                                class="form-control"
                                value="<?= e($filterQ) ?>"
                                placeholder="Cari nama gereja, alamat, atau koordinat...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <select name="kategori" id="filterKategoriAdmin" class="form-select form-select-sm">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($kategoriStats as $ks): ?>
                                <option value="<?= e($ks['nama_kategori']) ?>" <?= $filterKategori === $ks['nama_kategori'] ? 'selected' : '' ?>>
                                    <?= e($ks['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <select name="kecamatan" id="filterKecamatanAdmin" class="form-select form-select-sm">
                            <option value="">Semua Kecamatan</option>
                            <?php foreach (['Alak', 'Maulafa', 'Oebobo', 'Kota Raja', 'Kota Lama', 'Kelapa Lima'] as $kec): ?>
                                <option value="<?= $kec ?>" <?= $filterKecamatan === $kec ? 'selected' : '' ?>>
                                    Kec. <?= $kec ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex justify-content-md-end align-items-center gap-2">
                        <button type="button" id="btnResetCari" class="btn btn-sm btn-outline-secondary w-100" title="Reset Pencarian">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </button>
                    </div>
                </form>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <small class="text-muted" id="infoJumlahData">
                        Menampilkan <strong><?= $jumlahTampil ?></strong> dari <strong><?= $statTotal ?></strong> data gereja
                    </small>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small" id="tabelDataGereja">
                    <thead class="table-light">
                        <tr>
                            <th width="50">No</th>
                            <th>Nama Gereja</th>
                            <th>Kategori</th>
                            <th>Kecamatan</th>
                            <th>Koordinat (Lat, Lng)</th>
                            <th width="140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($jumlahTampil === 0): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <?php if ($filterQ !== '' || $filterKategori !== '' || $filterKecamatan !== ''): ?>
                                        Tidak ada data gereja yang cocok dengan kata kunci pencarian.
                                    <?php else: ?>
                                        Belum ada data lokasi gereja di database. Klik <strong>+ Tambah Gereja</strong> untuk menambahkan data.
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1;
                            while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="row-gereja"
                                    data-kategori="<?= e(strtolower($row['kategori'])) ?>"
                                    data-kecamatan="<?= e(strtolower($row['kecamatan'])) ?>">
                                    <td class="col-no"><?= $no++ ?></td>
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
                            <tr id="emptySearchRow" class="d-none">
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-search me-1"></i> Tidak ada data gereja yang sesuai dengan pencarian Anda.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Lihat Data Kategori + Pencarian -->
    <div class="modal fade" id="modalLihatKategori" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold"><i class="bi bi-tags-fill me-1"></i> Data Kategori Gereja Katolik</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <!-- Bar Pencarian Data Kategori -->
                <div class="bg-light border-bottom px-3 py-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-8 col-sm-9">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text"
                                    id="searchKategoriModal"
                                    class="form-control"
                                    placeholder="Cari nama kategori atau kode warna...">
                            </div>
                        </div>
                        <div class="col-4 col-sm-3">
                            <button type="button" id="btnResetCariKategori" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="bi bi-arrow-counterclockwise"></i> Reset
                            </button>
                        </div>
                    </div>
                    <div class="mt-1">
                        <small class="text-muted" id="infoJumlahKategori">
                            Menampilkan <strong><?= count($kategoriStats) ?></strong> dari <strong><?= count($kategoriStats) ?></strong> kategori
                        </small>
                    </div>
                </div>

                <div class="modal-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small" id="tabelDataKategori">
                            <thead class="table-light">
                                <tr>
                                    <th width="50">No</th>
                                    <th>Nama Kategori</th>
                                    <th width="140">Warna Pin</th>
                                    <th width="90">Urutan</th>
                                    <th width="120">Jumlah Titik</th>
                                    <th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $noKat = 1;
                                foreach ($kategoriStats as $ks): ?>
                                    <tr class="row-kategori"
                                        data-nama="<?= e(strtolower($ks['nama_kategori'])) ?>"
                                        data-warna="<?= e(strtolower($ks['warna'])) ?>">
                                        <td class="col-no-kat"><?= $noKat++ ?></td>
                                        <td>
                                            <span class="badge" style="background-color: <?= e($ks['warna']) ?>; font-size: 0.82rem;">
                                                <?= e($ks['nama_kategori']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="d-inline-block rounded-circle border me-1" style="width:14px; height:14px; background:<?= e($ks['warna']) ?>; vertical-align:middle;"></span>
                                            <code class="text-muted"><?= e($ks['warna']) ?></code>
                                        </td>
                                        <td><?= (int) $ks['urutan'] ?></td>
                                        <td><strong><?= (int) $ks['jml'] ?></strong> lokasi</td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-warning"
                                                onclick="bukaEditKategori(<?= (int) $ks['id_kategori'] ?>, <?= htmlspecialchars(json_encode($ks['nama_kategori']), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($ks['warna']), ENT_QUOTES, 'UTF-8') ?>, <?= (int) $ks['urutan'] ?>)"
                                                title="Edit Kategori">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <?php if ((int) $ks['jml'] === 0): ?>
                                                <a href="index.php?hapus_kategori=<?= (int) $ks['id_kategori'] ?>"
                                                    class="btn btn-sm btn-danger"
                                                    onclick="return confirm('Yakin ingin menghapus kategori ini?')"
                                                    title="Hapus Kategori">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-secondary" disabled title="Masih digunakan data gereja">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="emptySearchKategoriRow" class="d-none">
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="bi bi-search me-1"></i> Kategori tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-success btn-sm fw-semibold" onclick="bukaTambahDariLihat()">
                        <i class="bi bi-plus-lg"></i> Tambah Kategori
                    </button>
                </div>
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
                            <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Taman Doa / Kuasi Paroki / Stasi" required>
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
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">Simpan Kategori</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kategori -->
    <div class="modal fade" id="modalEditKategori" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form method="POST">
                    <div class="modal-header bg-warning">
                        <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Data Kategori</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="aksi" value="edit_kategori">
                        <input type="hidden" name="id_kategori" id="editKatId">
                        <input type="hidden" name="nama_lama" id="editKatNamaLama">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Kategori *</label>
                            <input type="text" name="nama_kategori" id="editKatNama" class="form-control" required>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Warna Pin & Badge</label>
                                <input type="color" name="warna" id="editKatWarna" class="form-control form-control-color w-100">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Urutan Tampil</label>
                                <input type="number" name="urutan" id="editKatUrutan" class="form-control" min="1" max="99">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function bukaTambahDariLihat() {
            const lihatModal = bootstrap.Modal.getInstance(document.getElementById('modalLihatKategori'));
            if (lihatModal) lihatModal.hide();
            new bootstrap.Modal(document.getElementById('modalTambahKategori')).show();
        }

        function bukaEditKategori(id, nama, warna, urutan) {
            const lihatModal = bootstrap.Modal.getInstance(document.getElementById('modalLihatKategori'));
            if (lihatModal) lihatModal.hide();

            document.getElementById('editKatId').value = id;
            document.getElementById('editKatNamaLama').value = nama;
            document.getElementById('editKatNama').value = nama;
            document.getElementById('editKatWarna').value = warna;
            document.getElementById('editKatUrutan').value = urutan;

            new bootstrap.Modal(document.getElementById('modalEditKategori')).show();
        }

        // 1. Pencarian & Filter Instan pada Tabel Data Gereja
        const searchInput = document.getElementById('searchGereja');
        const filterKatSelect = document.getElementById('filterKategoriAdmin');
        const filterKecSelect = document.getElementById('filterKecamatanAdmin');
        const btnResetCari = document.getElementById('btnResetCari');
        const rowsGereja = document.querySelectorAll('#tabelDataGereja tbody tr.row-gereja');
        const emptySearchRow = document.getElementById('emptySearchRow');
        const infoJumlahData = document.getElementById('infoJumlahData');
        const totalSemuaData = <?= (int) $statTotal ?>;

        function filterTabelGereja() {
            if (rowsGereja.length === 0) return;

            const keyword = searchInput.value.toLowerCase().trim();
            const katVal = filterKatSelect.value.toLowerCase().trim();
            const kecVal = filterKecSelect.value.toLowerCase().trim();

            let visibleCount = 0;

            rowsGereja.forEach((row) => {
                const textContent = row.textContent.toLowerCase();
                const rowKat = row.getAttribute('data-kategori') || '';
                const rowKec = row.getAttribute('data-kecamatan') || '';

                const matchKeyword = keyword === '' || textContent.includes(keyword);
                const matchKategori = katVal === '' || rowKat === katVal;
                const matchKec = kecVal === '' || rowKec === kecVal;

                if (matchKeyword && matchKategori && matchKec) {
                    row.classList.remove('d-none');
                    visibleCount++;
                    const noCell = row.querySelector('.col-no');
                    if (noCell) noCell.textContent = visibleCount;
                } else {
                    row.classList.add('d-none');
                }
            });

            if (emptySearchRow) {
                emptySearchRow.classList.toggle('d-none', visibleCount > 0);
            }

            if (infoJumlahData) {
                infoJumlahData.innerHTML = `Menampilkan <strong>${visibleCount}</strong> dari <strong>${totalSemuaData}</strong> data gereja`;
            }
        }

        if (searchInput) searchInput.addEventListener('input', filterTabelGereja);
        if (filterKatSelect) filterKatSelect.addEventListener('change', filterTabelGereja);
        if (filterKecSelect) filterKecSelect.addEventListener('change', filterTabelGereja);
        if (btnResetCari) {
            btnResetCari.addEventListener('click', () => {
                if (window.location.search.includes('q=') || window.location.search.includes('kategori=') || window.location.search.includes('kecamatan=')) {
                    window.location.href = 'index.php';
                    return;
                }
                searchInput.value = '';
                filterKatSelect.value = '';
                filterKecSelect.value = '';
                filterTabelGereja();
            });
        }

        // 2. Pencarian Instan pada Data Kategori (Modal Lihat Data Kategori)
        const searchKatInput = document.getElementById('searchKategoriModal');
        const btnResetCariKat = document.getElementById('btnResetCariKategori');
        const rowsKategori = document.querySelectorAll('#tabelDataKategori tbody tr.row-kategori');
        const emptySearchKatRow = document.getElementById('emptySearchKategoriRow');
        const infoJumlahKategori = document.getElementById('infoJumlahKategori');
        const totalSemuaKategori = <?= count($kategoriStats) ?>;

        function filterTabelKategori() {
            const keyword = searchKatInput.value.toLowerCase().trim();
            let visibleKatCount = 0;

            rowsKategori.forEach((row) => {
                const namaKat = row.getAttribute('data-nama') || '';
                const warnaKat = row.getAttribute('data-warna') || '';
                const cocok = keyword === '' || namaKat.includes(keyword) || warnaKat.includes(keyword);

                if (cocok) {
                    row.classList.remove('d-none');
                    visibleKatCount++;
                    const noCell = row.querySelector('.col-no-kat');
                    if (noCell) noCell.textContent = visibleKatCount;
                } else {
                    row.classList.add('d-none');
                }
            });

            if (emptySearchKatRow) {
                emptySearchKatRow.classList.toggle('d-none', visibleKatCount > 0);
            }

            if (infoJumlahKategori) {
                infoJumlahKategori.innerHTML = `Menampilkan <strong>${visibleKatCount}</strong> dari <strong>${totalSemuaKategori}</strong> kategori`;
            }
        }

        if (searchKatInput) {
            searchKatInput.addEventListener('input', filterTabelKategori);
        }
        if (btnResetCariKat) {
            btnResetCariKat.addEventListener('click', () => {
                searchKatInput.value = '';
                filterTabelKategori();
            });
        }

        // Bersihkan pencarian kategori saat modal ditutup
        const modalLihatKatEl = document.getElementById('modalLihatKategori');
        if (modalLihatKatEl) {
            modalLihatKatEl.addEventListener('hidden.bs.modal', () => {
                if (searchKatInput) {
                    searchKatInput.value = '';
                    filterTabelKategori();
                }
            });
        }
    </script>
</body>

</html>