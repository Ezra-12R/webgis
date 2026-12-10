
<?php
header("Content-Type: application/json; charset=UTF-8");

<?php
require_once __DIR__ . '/config/koneksi.php';
?>

// Mengambil data jalan dari database
$sql = "
    SELECT
        OGR_FID,
        namobj,
        fcode,
        remark,
        ST_AsGeoJSON(SHAPE) AS geometry
    FROM jalan
    WHERE SHAPE IS NOT NULL
";

$result = mysqli_query($conn, $sql);

// Memeriksa kesalahan query
if (!$result) {
    http_response_code(500);

    echo json_encode([
        "error" => mysqli_error($conn)
    ]);

    exit;
}

// Menyiapkan array GeoJSON
$features = [];

while ($row = mysqli_fetch_assoc($result)) {

    // Mengubah geometri menjadi objek JSON
    $geometry = json_decode($row['geometry']);

    if (!$geometry) {
        continue;
    }

    // Membentuk Feature
    $features[] = [
        "type" => "Feature",

        "geometry" => $geometry,

        "properties" => [
            "id" => $row['OGR_FID'],
            "namaobj" => $row['namaobj'],
            "fcode" => $row['fcode'],
            "remark" => $row['remark']
        ]
    ];
}

// Membentuk FeatureCollection
$geojson = [
    "type" => "FeatureCollection",
    "features" => $features
];

// Mengirim data GeoJSON
echo json_encode($geojson);

mysqli_close($conn);
?>
