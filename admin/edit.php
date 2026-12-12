<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/koneksi.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$stmt = mysqli_prepare($conn, "SELECT * FROM tb_gereja WHERE id_gereja = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$gereja = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$gereja) {
    header("Location: index.php");
    exit;
}

// Ambil daftar kategori secara dinamis dari tb_kategori (dijalankan saat GET maupun POST)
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
if (!in_array($gereja['kategori'], $daftarKategori)) {
    $daftarKategori[] = $gereja['kategori'];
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
    $fotoName    = $gereja['foto'];

    if (!empty($_FILES['foto']['name'])) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $newFoto = 'gereja_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../uploads/' . $newFoto)) {
                if ($fotoName && file_exists(__DIR__ . '/../uploads/' . $fotoName)) {
                    unlink(__DIR__ . '/../uploads/' . $fotoName);
                }
                $fotoName = $newFoto;
            }
        } else {
            $error = "Format foto harus JPG, JPEG, PNG, atau WEBP.";
        }
    }

    if (!$error) {
        $upd = mysqli_prepare($conn, "UPDATE tb_gereja SET nama_gereja=?, kategori=?, kecamatan=?, alamat=?, jadwal_misa=?, kontak=?, latitude=?, longitude=?, foto=? WHERE id_gereja=?");
        mysqli_stmt_bind_param($upd, "ssssssddsi", $nama_gereja, $kategori, $kecamatan, $alamat, $jadwal_misa, $kontak, $latitude, $longitude, $fotoName, $id);
        if (mysqli_stmt_execute($upd)) {
            header("Location: index.php?msg=" . urlencode("Data gereja berhasil diperbarui!"));
            exit;
        } else {
            $error = "Gagal memperbarui data: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Gereja - Admin WebGIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>

<body class="bg-light">

    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Edit Data Gereja</h5>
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
                                <input type="text" name="nama_gereja" class="form-control" value="<?= e($gereja['nama_gereja']) ?>" required>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Kategori *</label>
                                    <select name="kategori" class="form-select" required>
                                        <?php foreach ($daftarKategori as $kat): ?>
                                            <option value="<?= e($kat) ?>" <?= $gereja['kategori'] === $kat ? 'selected' : '' ?>>
                                                <?= e($kat) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Kecamatan *</label>
                                    <select name="kecamatan" class="form-select" required>
                                        <?php foreach (['Alak', 'Maulafa', 'Oebobo', 'Kota Raja', 'Kota Lama', 'Kelapa Lima'] as $kec): ?>
                                            <option value="<?= $kec ?>" <?= $gereja['kecamatan'] === $kec ? 'selected' : '' ?>><?= $kec ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alamat Lengkap *</label>
                                <textarea name="alamat" class="form-control" rows="2" required><?= e($gereja['alamat']) ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Jadwal Misa *</label>
                                <textarea name="jadwal_misa" class="form-control" rows="3" required><?= e($gereja['jadwal_misa']) ?></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Kontak Sekretariat</label>
                                <input type="text" name="kontak" class="form-control" value="<?= e($gereja['kontak']) ?>">
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Latitude *</label>
                                    <input type="text" name="latitude" id="latInput" class="form-control font-monospace" value="<?= e($gereja['latitude']) ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Longitude *</label>
                                    <input type="text" name="longitude" id="lngInput" class="form-control font-monospace" value="<?= e($gereja['longitude']) ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Ganti Foto (Biarkan kosong jika tidak diganti)</label>
                                <input type="file" name="foto" class="form-control" accept="image/*">
                            </div>
                            <button type="submit" class="btn btn-warning w-100 fw-semibold">Update Data Gereja</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white fw-semibold small">
                        Klik pada peta atau geser pin untuk mengubah koordinat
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
        const initLat = <?= floatval($gereja['latitude']) ?>;
        const initLng = <?= floatval($gereja['longitude']) ?>;
        const map = L.map('pickerMap').setView([initLat, initLng], 15);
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