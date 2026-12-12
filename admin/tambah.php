<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

// Ambil daftar kategori secara dinamis dari tabel tb_kategori
$daftarKategori = [];
$qKategori = mysqli_query($conn, "SELECT nama_kategori FROM tb_kategori ORDER BY urutan ASC, nama_kategori ASC");
if ($qKategori) {
    while ($k = mysqli_fetch_assoc($qKategori)) {
        $daftarKategori[] = $k['nama_kategori'];
    }
}
if (empty($daftarKategori)) {
    $daftarKategori = ['Katedral', 'Paroki', 'Kapela'];
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_gereja = trim($_POST['nama_gereja']);
    $kategori    = trim($_POST['kategori']);
    $kecamatan   = $_POST['kecamatan'];
    $alamat      = trim($_POST['alamat']);
    $jadwal_misa = trim($_POST['jadwal_misa']);
    $kontak      = trim($_POST['kontak']);
    $latitude    = floatval($_POST['latitude']);
    $longitude   = floatval($_POST['longitude']);
    $fotoName    = null;

    if (!empty($_FILES['foto']['name'])) {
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
                            <input type="text" name="nama_gereja" class="form-control" placeholder="Contoh: Paroki St. Yoseph Pekerja Penfui" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Kategori *</label>
                                <select name="kategori" class="form-select" required>
                                    <?php foreach ($daftarKategori as $kat): ?>
                                        <option value="<?= e($kat) ?>" <?= $kat === 'Paroki' ? 'selected' : '' ?>>
                                            <?= e($kat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Kecamatan *</label>
                                <select name="kecamatan" class="form-select" required>
                                    <option value="Alak">Alak</option>
                                    <option value="Maulafa">Maulafa</option>
                                    <option value="Oebobo">Oebobo</option>
                                    <option value="Kota Raja">Kota Raja</option>
                                    <option value="Kota Lama">Kota Lama</option>
                                    <option value="Kelapa Lima">Kelapa Lima</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat Lengkap *</label>
                            <textarea name="alamat" class="form-control" rows="2" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jadwal Misa *</label>
                            <textarea name="jadwal_misa" class="form-control" rows="3" placeholder="Harian: 06.00 WITA&#10;Sabtu Sore: 17.30 WITA&#10;Minggu: 06.30, 08.30, 17.30 WITA" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kontak Sekretariat</label>
                            <input type="text" name="kontak" class="form-control" placeholder="0812-xxxx-xxxx">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Latitude *</label>
                                <input type="text" name="latitude" id="latInput" class="form-control font-monospace" value="-10.1772000" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Longitude *</label>
                                <input type="text" name="longitude" id="lngInput" class="form-control font-monospace" value="123.6005000" required>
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
    const initLat = -10.1772000;
    const initLng = 123.6005000;
    const map = L.map('pickerMap').setView([initLat, initLng], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const marker = L.marker([initLat, initLng], { draggable: true }).addTo(map);

    function updateCoords(lat, lng) {
        document.getElementById('latInput').value = lat.toFixed(7);
        document.getElementById('lngInput').value = lng.toFixed(7);
    }

    marker.on('dragend', function (e) {
        const pos = e.target.getLatLng();
        updateCoords(pos.lat, pos.lng);
    });

    map.on('click', function (e) {
        marker.setLatLng(e.latlng);
        updateCoords(e.latlng.lat, e.latlng.lng);
    });
</script>
</body>
</html>