<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

// Status login
$isAdmin = isset($_SESSION['admin_id']);
$isUser  = isset($_SESSION['user_id']);

$namaLogin = '';

if ($isAdmin) {
    $namaLogin = $_SESSION['admin_nama'] ?? 'Administrator';
} elseif ($isUser) {
    $namaLogin = $_SESSION['user_nama'] ?? 'Pengguna';
}

$loggedIn = $isAdmin || $isUser;

// Tentukan halaman logout
$logoutUrl = $isAdmin
    ? 'admin/logout.php'
    : 'admin/user-logout.php';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>WebGIS Gereja Katolik Kota Kupang</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            margin: 0;
            padding: 0;
        }

        .navbar {
            min-height: 60px;
            position: relative;
            z-index: 1000;
        }

        .navbar-brand {
            font-size: 21px;
            font-weight: bold;
        }

        .profile-btn {
            background: white;
            color: #0d6efd;
            border: none;
            font-weight: 600;
        }

        .profile-btn:hover,
        .profile-btn:focus {
            background: #eaf2ff;
            color: #0d6efd;
        }

        .dropdown-menu {
            min-width: 200px;
            border: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        .dropdown-item {
            padding: 10px 15px;
        }
    </style>
</head>

<body>

    <!-- NAVBAR UTAMA -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">

        <div class="container-fluid px-3">

            <!-- Logo dan Judul -->
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <i class="bi bi-geo-alt-fill text-warning"></i>
                <span>WebGIS Gereja Katolik Kota Kupang</span>
            </a>

            <!-- Menu Sebelah Kanan -->
            <div class="d-flex align-items-center gap-2">

                <!-- Tentang -->
                <button type="button"
                    class="btn btn-sm btn-light text-primary fw-semibold"
                    data-bs-toggle="modal"
                    data-bs-target="#tentangModal">

                    <i class="bi bi-info-circle"></i>
                    Tentang
                </button>

                <?php if ($loggedIn): ?>

                    <!-- PROFIL PENGGUNA -->
                    <div class="dropdown">

                        <button
                            class="btn btn-sm profile-btn dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                            <i class="bi bi-person-circle me-1"></i>

                            <?= htmlspecialchars($namaLogin) ?>

                        </button>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <li>
                                <h6 class="dropdown-header">
                                    Akun Pengguna
                                </h6>
                            </li>

                            <li>
                                <span class="dropdown-item-text small text-muted">
                                    <?= $isAdmin ? 'Administrator' : 'Pengguna' ?>
                                </span>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <?php if ($isAdmin): ?>

                                <li>
                                    <a class="dropdown-item"
                                        href="admin/index.php">

                                        <i class="bi bi-speedometer2 me-2"></i>
                                        Dashboard Admin
                                    </a>
                                </li>

                            <?php endif; ?>

                            <li>
                                <a class="dropdown-item text-danger"
                                    href="<?= htmlspecialchars($logoutUrl) ?>"
                                    onclick="return confirm('Apakah Anda yakin ingin keluar?')">

                                    <i class="bi bi-box-arrow-right me-2"></i>
                                    Logout
                                </a>
                            </li>

                        </ul>

                    </div>

                <?php else: ?>

                    <!-- TOMBOL LOGIN -->
                    <a href="admin/login.php"
                        class="btn btn-sm btn-warning fw-semibold">

                        <i class="bi bi-shield-lock"></i>
                        Login
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </nav>


    <!-- AREA PETA DAN SIDEBAR -->
    <div class="map-wrapper">

        <!-- SIDEBAR -->
        <aside class="sidebar-panel">

            <div class="sidebar-header">

                <!-- Pencarian -->
                <div class="input-group input-group-sm mb-2">

                    <span class="input-group-text bg-white">
                        <i class="bi bi-search"></i>
                    </span>

                    <input
                        type="text"
                        id="searchInput"
                        class="form-control"
                        placeholder="Cari nama gereja, jalan, atau jadwal...">

                </div>

                <!-- Filter -->
                <div class="row g-2 mb-2">

                    <div class="col-6">

                        <select id="filterKecamatan" class="form-select form-select-sm">

                            <option value="">Semua Kecamatan</option>
                            <option value="Alak">Kec. Alak</option>
                            <option value="Maulafa">Kec. Maulafa</option>
                            <option value="Oebobo">Kec. Oebobo</option>
                            <option value="Kota Raja">Kec. Kota Raja</option>
                            <option value="Kota Lama">Kec. Kota Lama</option>
                            <option value="Kelapa Lima">Kec. Kelapa Lima</option>

                        </select>

                    </div>

                    <div class="col-6">

                        <select id="filterKategori" class="form-select form-select-sm">
                            <option value="">Semua Kategori</option>
                            <?php
                            $qKatFilter = mysqli_query($conn, "SELECT nama_kategori FROM tb_kategori ORDER BY urutan ASC, nama_kategori ASC");
                            if ($qKatFilter):
                                while ($kf = mysqli_fetch_assoc($qKatFilter)):
                            ?>
                                    <option value="<?= e($kf['nama_kategori']) ?>"><?= e($kf['nama_kategori']) ?></option>
                            <?php
                                endwhile;
                            endif;
                            ?>
                        </select>

                    </div>

                </div>

                <!-- Tombol Lokasi -->
                <div class="d-flex gap-2">

                    <button
                        id="btnLokasiSaya"
                        class="btn btn-sm btn-outline-success flex-grow-1 fw-semibold">

                        <i class="bi bi-crosshair"></i>
                        Cari Gereja Terdekat

                    </button>

                    <button
                        id="btnReset"
                        class="btn btn-sm btn-outline-secondary"
                        title="Reset Filter">

                        <i class="bi bi-arrow-counterclockwise"></i>

                    </button>

                </div>

                <!-- Informasi Jumlah Gereja -->
                <div class="d-flex justify-content-between align-items-center mt-2 pt-1 border-top">

                    <small class="text-muted fw-semibold" id="totalCount">
                        Memuat data...
                    </small>

                    <small class="text-muted">
                        Keuskupan Agung Kupang
                    </small>

                </div>

            </div>

            <!-- Daftar Gereja -->
            <div class="church-list" id="churchList">

                <div class="text-center py-4 text-muted small">
                    Memuat daftar gereja...
                </div>

            </div>

        </aside>

        <!-- PETA LEAFLET -->
        <main id="map"></main>

    </div>


    <!-- MODAL DETAIL GEREJA -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content border-0 shadow">

                <div class="modal-header bg-primary text-white">

                    <div>

                        <span id="modalKategori" class="badge bg-light text-dark mb-1">
                            Paroki
                        </span>

                        <h5 class="modal-title fw-bold mb-0" id="modalTitle">
                            Nama Gereja
                        </h5>

                    </div>

                    <button
                        type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <img
                        id="modalFoto"
                        src="assets/img/gereja-default.svg"
                        alt="Foto Gereja"
                        class="img-fluid rounded mb-3 w-100"
                        style="max-height:210px; object-fit:cover;">

                    <div
                        id="modalJarak"
                        class="alert alert-success py-2 px-3 small fw-semibold d-none">
                    </div>

                    <table class="table table-sm table-borderless mb-0">

                        <tr>
                            <th width="32%" class="text-muted">Wilayah</th>
                            <td id="modalKecamatan">-</td>
                        </tr>

                        <tr>
                            <th class="text-muted">Alamat</th>
                            <td id="modalAlamat">-</td>
                        </tr>

                        <tr>
                            <th class="text-muted">Jadwal Misa</th>
                            <td>
                                <div
                                    id="modalJadwal"
                                    class="bg-light p-2 rounded small"
                                    style="white-space:pre-line;">
                                    -
                                </div>
                            </td>
                        </tr>

                        <tr>
                            <th class="text-muted">Kontak</th>
                            <td id="modalKontak">-</td>
                        </tr>

                        <tr>
                            <th class="text-muted">Koordinat</th>
                            <td class="font-monospace small" id="modalKoordinat">
                                -
                            </td>
                        </tr>

                    </table>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary btn-sm"
                        data-bs-dismiss="modal">
                        Tutup
                    </button>

                    <a
                        id="modalMapsBtn"
                        href="#"
                        target="_blank"
                        class="btn btn-success btn-sm fw-semibold">

                        <i class="bi bi-sign-turn-right-fill"></i>
                        Petunjuk Arah (Google Maps)

                    </a>

                </div>

            </div>

        </div>

    </div>


    <!-- MODAL TENTANG -->
    <div class="modal fade" id="tentangModal" tabindex="-1" aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Tentang Sistem Informasi Geografis
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body small">

                    <p>
                        <strong>
                            Sistem Informasi Geografis Pemetaan Lokasi Gereja Katolik di Kota Kupang
                        </strong>
                        merupakan aplikasi WebGIS untuk memetakan sebaran Gereja Katedral,
                        Paroki, dan Kapela di 6 kecamatan wilayah Kota Kupang.
                    </p>

                    <ul class="mb-2">

                        <li>
                            <strong>Peta Interaktif:</strong>
                            Menggunakan Leaflet.js dan OpenStreetMap.
                        </li>

                        <li>
                            <strong>Pencarian Gereja Terdekat:</strong>
                            Menghitung jarak garis lurus dari titik GPS pengguna
                            menggunakan Haversine Formula.
                        </li>

                        <li>
                            <strong>Informasi Misa:</strong>
                            Menampilkan jadwal perayaan Ekaristi harian dan mingguan
                            serta navigasi rute Google Maps.
                        </li>

                    </ul>

                </div>

            </div>

        </div>

    </div>


    <!-- JAVASCRIPT -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script src="assets/js/map.js"></script>

</body>

</html>