<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/koneksi.php';

// Fungsi Haversine Formula untuk menghitung jarak (dalam Kilometer) antara 2 titik koordinat
function hitungHaversine($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Radius bumi dalam km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}

$kecamatan = isset($_GET['kecamatan']) ? trim($_GET['kecamatan']) : '';
$kategori  = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$keyword   = isset($_GET['q']) ? trim($_GET['q']) : '';
$userLat   = isset($_GET['lat']) && is_numeric($_GET['lat']) ? floatval($_GET['lat']) : null;
$userLng   = isset($_GET['lng']) && is_numeric($_GET['lng']) ? floatval($_GET['lng']) : null;

$sql = "SELECT g.id_gereja, g.nama_gereja, g.kategori, g.kecamatan, g.alamat, g.jadwal_misa, g.kontak, g.latitude, g.longitude, g.foto,
               COALESCE(k.warna, '#1d4ed8') AS warna_kategori
        FROM tb_gereja g
        LEFT JOIN tb_kategori k ON g.kategori = k.nama_kategori
        WHERE 1=1";
$params = [];
$types  = "";

if ($kecamatan !== '') {
    $sql .= " AND g.kecamatan = ?";
    $params[] = $kecamatan;
    $types .= "s";
}

if ($kategori !== '') {
    $sql .= " AND g.kategori = ?";
    $params[] = $kategori;
    $types .= "s";
}

if ($keyword !== '') {
    $sql .= " AND (g.nama_gereja LIKE ? OR g.alamat LIKE ? OR g.jadwal_misa LIKE ?)";
    $like = "%" . $keyword . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

$sql .= " ORDER BY COALESCE(k.urutan, 99) ASC, g.nama_gereja ASC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['id_gereja'] = (int) $row['id_gereja'];
    $row['latitude']  = (float) $row['latitude'];
    $row['longitude'] = (float) $row['longitude'];
    $row['foto_url']  = !empty($row['foto']) && file_exists(__DIR__ . '/../uploads/' . $row['foto'])
        ? 'uploads/' . $row['foto']
        : 'assets/img/gereja-default.svg';

    if ($userLat !== null && $userLng !== null) {
        $jarak = hitungHaversine($userLat, $userLng, $row['latitude'], $row['longitude']);
        $row['jarak_km'] = round($jarak, 2);
    } else {
        $row['jarak_km'] = null;
    }

    $data[] = $row;
}

// Ambil seluruh daftar kategori beserta warnanya untuk legenda peta dinamis
$categories = [];
$qKat = mysqli_query($conn, "SELECT nama_kategori, warna FROM tb_kategori ORDER BY urutan ASC, nama_kategori ASC");
if ($qKat) {
    while ($katRow = mysqli_fetch_assoc($qKat)) {
        $categories[] = $katRow;
    }
}

// Jika lokasi user aktif, urutkan berdasarkan jarak terdekat
if ($userLat !== null && $userLng !== null) {
    usort($data, function ($a, $b) {
        return $a['jarak_km'] <=> $b['jarak_km'];
    });
}

echo json_encode([
    'status'        => 'success',
    'total'         => count($data),
    'categories'    => $categories,
    'user_location' => ($userLat !== null && $userLng !== null) ? ['lat' => $userLat, 'lng' => $userLng] : null,
    'data'          => $data
], JSON_UNESCAPED_UNICODE);
?>