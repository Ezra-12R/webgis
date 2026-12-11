<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

// Cek apakah tabel tb_kategori sudah tersedia
$hasKategoriTable = false;
$cekTabel = mysqli_query($conn, "SHOW TABLES LIKE 'tb_kategori'");
if ($cekTabel && mysqli_num_rows($cekTabel) > 0) {
    $hasKategoriTable = true;
}

// Ambil daftar kategori dari database
$daftarKategori = [];
if ($hasKategoriTable) {
    $qKat = mysqli_query($conn, "SELECT nama_kategori FROM tb_kategori ORDER BY urutan ASC, nama_kategori ASC");
    while ($rowKat = mysqli_fetch_assoc($qKat)) {
        $daftarKategori[] = $rowKat['nama_kategori'];
    }
} else {
    $daftarKategori = ['Paroki', 'Katedral', 'Kapela'];
    $qDistinct = mysqli_query($conn, "SELECT DISTINCT kategori FROM tb_gereja WHERE kategori != ''");
    if ($qDistinct) {
        while ($rowDist = mysqli_fetch_assoc($qDistinct)) {
            if (!in_array($rowDist['kategori'], $daftarKategori)) {
                $daftarKategori[] = $rowDist['kategori'];
            }
        }
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_gereja    = trim($_POST['nama_gereja']);
    $kategoriPilihan = trim($_POST['kategori']);
    $kategoriBaru   = trim($_POST['kategori_baru'] ?? '');
    $warnaKategori  = trim($_POST['warna_kategori'] ?? '#7c3aed');
    $kecamatan      = $_POST['kecamatan'];
    $alamat         = trim($_POST['alamat']);
    $jadwal_misa    = trim($_POST['jadwal_misa']);
    $kontak         = trim($_POST['kontak']);
    $latitude       = floatval($_POST['latitude']);
    $longitude      = floatval($_POST['longitude']);
    $fotoName       = null;

    // Tentukan kategori akhir (dari dropdown atau input kategori baru)
    if ($kategoriPilihan === '__baru__') {
        if ($kategoriBaru === '') {
            $error = "Nama kategori baru wajib diisi.";
        } else {
            $kategori = $kategoriBaru;
        }
    } else {
        $kategori = $kategoriPilihan;
    }

    if (!$error && !empty($_FILES['foto']['name'])) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $fotoName = 'gereja_' . time() . '_' . rand(100, 999) . '.' . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../uploads/' . $fotoName);
        } else {
            $error = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
        }
    }

    if (!$error) {
        // Simpan kategori baru ke tb_kategori jika belum ada
        if ($hasKategoriTable && !in_array($kategori, $daftarKategori)) {
            $stmtKat = mysqli_prepare($conn, "INSERT IGNORE INTO tb_kategori (nama_kategori, warna, urutan) VALUES (?, ?, 10)");
            mysqli_stmt_bind_param($stmtKat, "ss", $kategori, $warnaKategori);
            mysqli_stmt_execute($stmtKat);
        }

        $stmt = mysqli_prepare($conn, "INSERT INTO tb_gereja (nama_gereja, kategori, kecamatan, alamat, jadwal_misa, kontak, latitude, longitude, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssssdds", $nama_gereja, $kategori, $kecamatan, $alamat, $jadwal_misa, $kontak, $latitude, $longitude, $fotoName);
        if (mysqli_stmt_execute($stmt)) {
            header("Location: index.php?msg=" . urlencode("Data gereja berhasil ditambahkan!"));
            exit;
        } else {
            $error = "Gagal menyimpan data: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Gereja - Admin WebGIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>

<body class="bg-light">

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Tambah Lokasi Gereja Baru</h5>
            <a href="index.php" class="btn btn-sm btn-secondary">&larr; Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger small"><?= e($error) ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Nama Gereja *</label>
                                <input type="text" name="nama_gereja" class="form-control"
                                    value="<?= e($_POST['nama_gereja'] ?? '') ?>"
                                    placeholder="Contoh: Paroki St. Yoseph Pekerja Penfui" required>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Kategori *</label>
                                    <select name="kategori" id="selectKategori" class="form-select" required>
                                        <?php foreach ($daftarKategori as $kat): ?>
                                            <option value="<?= e($kat) ?>"
                                                <?= (($_POST['kategori'] ?? 'Paroki') === $kat) ? 'selected' : '' ?>>
                                                <?= e($kat) ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <option value="__baru__" <?= (($_POST['kategori'] ?? '') === '__baru__') ? 'selected' : '' ?>>
                                            + Tambah Kategori Baru...
                                        </option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Kecamatan *</label>
                                    <select name="kecamatan" class="form-select" required>
                                        <?php foreach (['Alak', 'Maulafa', 'Oebobo', 'Kota Raja', 'Kota Lama', 'Kelapa Lima'] as $kec): ?>
                                            <option value="<?= $kec ?>" <?= (($_POST['kecamatan'] ?? '') === $kec) ? 'selected' : '' ?>>
                                                <?= $kec ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Input Kategori Baru (Muncul otomatis saat "+ Tambah Kategori Baru..." dipilih) -->
                            <div id="boxKategoriBaru" class="p-3 mb-3 rounded border bg-white <?= (($_POST['kategori'] ?? '') === '__baru__') ? '' : 'd-none' ?>">
                                <div class="row g-2 align-items-end">
                                    <div class="col-8">
                                        <label class="form-label small fw-semibold text-primary mb-1">Nama Kategori Baru *</label>
                                        <input type="text" name="kategori_baru" id="inputKategoriBaru" class="form-control form-control-sm"
                                            value="<?= e($_POST['kategori_baru'] ?? '') ?>"
                                            placeholder="Contoh: Kuasi Paroki / Stasi / Kapel Biara">
                                    </div>
                                    <div class="col-4">
                                        <label class="form-label small fw-semibold text-primary mb-1">Warna Pin</label>
                                        <input type="color" name="warna_kategori" class="form-control form-control-sm form-control-color w-100"
                                            value="<?= e($_POST['warna_kategori'] ?? '#7c3aed') ?>" title="Pilih warna marker di peta">
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alamat Lengkap *</label>
                                <textarea name="alamat" class="form-control" rows="2" required><?= e($_POST['alamat'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jadwal Misa *</label>
                                <textarea name="jadwal_misa" class="form-control" rows="3"
                                    placeholder="Harian: 06.00 WITA&#10;Sabtu Sore: 17.30 WITA&#10;Minggu: 06.30, 08.30, 17.30 WITA" required><?= e($_POST['jadwal_misa'] ?? '') ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kontak Sekretariat</label>
                                <input type="text" name="kontak" class="form-control"
                                    value="<?= e($_POST['kontak'] ?? '') ?>" placeholder="0812-xxxx-xxxx">
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Latitude *</label>
                                    <input type="text" name="latitude" id="latInput" class="form-control font-monospace"
                                        value="<?= e($_POST['latitude'] ?? '-10.1772000') ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Longitude *</label>
                                    <input type="text" name="longitude" id="lngInput" class="form-control font-monospace"
                                        value="<?= e($_POST['longitude'] ?? '123.6005000') ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Foto Gereja (Opsional)</label>
                                <input type="file" name="foto" class="form-control" accept="image/*">
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-semibold">Simpan Data Gereja</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold small">
                        Klik pada peta atau geser pin untuk menentukan koordinat otomatis
                    </div>
                    <div class="card-body p-0">
                        <div id="pickerMap" style="height: 500px; width: 100%;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Toggle input kategori baru
        const selectKategori = document.getElementById('selectKategori');
        const boxKategoriBaru = document.getElementById('boxKategoriBaru');
        const inputKategoriBaru = document.getElementById('inputKategoriBaru');

        function toggleKategoriBaru() {
            if (selectKategori.value === '__baru__') {
                boxKategoriBaru.classList.remove('d-none');
                inputKategoriBaru.setAttribute('required', 'required');
                inputKategoriBaru.focus();
            } else {
                boxKategoriBaru.classList.add('d-none');
                inputKategoriBaru.removeAttribute('required');
            }
        }
        selectKategori.addEventListener('change', toggleKategoriBaru);
        toggleKategoriBaru();

        // Peta Picker Koordinat
        const initLat = parseFloat(document.getElementById('latInput').value) || -10.1772000;
        const initLng = parseFloat(document.getElementById('lngInput').value) || 123.6005000;
        const map = L.map('pickerMap').setView([initLat, initLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const marker = L.marker([initLat, initLng], {
            draggable: true
        }).addTo(map);

        function updateCoords(lat, lng) {
            document.getElementById('latInput').value = lat.toFixed(7);
            document.getElementById('lngInput').value = lng.toFixed(7);
        }

        marker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            updateCoords(pos.lat, pos.lng);
        });

        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            updateCoords(e.latlng.lat, e.latlng.lng);
        });
    </script>
</body>

</html>