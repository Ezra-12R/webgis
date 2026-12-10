
<?php
require_once __DIR__ . '/config/koneksi.php';

header('Content-Type: application/json; charset=utf-8');

$query = "SELECT
            OGC_FID,
            namobj,
            ST_AsGeoJSON(SHAPE) AS geometry
          FROM jalan
          WHERE SHAPE IS NOT NULL";

$result = mysqli_query($conn, $query);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        'error' => mysqli_error($conn)
    ]);
    exit;
}

$features = [];

while ($row = mysqli_fetch_assoc($result)) {

    $geometry = json_decode($row['geometry'], true);

    if (!$geometry) {
        continue;
    }

    $features[] = [
        'type' => 'Feature',
        'geometry' => $geometry,
        'properties' => [
            'id' => $row['OGC_FID'],
            'nama' => $row['namobj'] ?? 'Tidak diketahui'
        ]
    ];
}

echo json_encode([
    'type' => 'FeatureCollection',
    'features' => $features
], JSON_INVALID_UTF8_SUBSTITUTE);
