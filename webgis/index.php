<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>WebGIS Jaringan Jalan</title>

    <link rel="stylesheet"
    href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
        }

        header {
            background: #123456;
            color: white;
            padding: 20px 30px;
        }

        header h2 {
            font-size: 22px;
        }

        header p {
            margin-top: 5px;
            color: #cbd5e1;
        }

        .container {
            padding: 20px;
        }

        .stats {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            flex: 1;
            min-width: 180px;
            box-shadow: 0 2px 8px #00000010;
        }

        .card h3 {
            color: #64748b;
            font-size: 14px;
        }

        .card h1 {
            margin-top: 10px;
            color: #123456;
        }

        .content {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 20px;
        }

        #map {
            height: 550px;
            border-radius: 10px;
            z-index: 1;
        }

        .panel {
            background: white;
            padding: 20px;
            border-radius: 10px;
        }

        .panel h3 {
            margin-bottom: 15px;
        }

        .panel input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .info {
            color: #475569;
            line-height: 2;
            font-size: 14px;
        }

        .table-container {
            margin-top: 20px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #123456;
            color: white;
        }

        tr:hover {
            background: #f1f5f9;
        }

        @media(max-width: 800px) {
            .content {
                grid-template-columns: 1fr;
            }

            #map {
                height: 400px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>WEBGIS JARINGAN JALAN</h2>
    <p>Sistem Informasi Geografis Pemetaan Jaringan Jalan</p>
</header>

<div class="container">

    <div class="stats">

        <div class="card">
            <h3>Total Data Jalan</h3>
            <h1 id="totalJalan">0</h1>
        </div>

        <div class="card">
            <h3>Status Database</h3>
            <h1 style="font-size:20px;color:green">
                Terhubung
            </h1>
        </div>

        <div class="card">
            <h3>Jenis Peta</h3>
            <h1 style="font-size:20px">OpenStreetMap</h1>
        </div>

    </div>

    <div class="content">

        <div id="map"></div>

        <div class="panel">

            <h3>Informasi Jalan</h3>

            <input type="text"
            id="search"
            placeholder="Cari nama jalan...">

            <div class="info" id="informasi">
                Klik salah satu garis jalan pada peta
                untuk melihat informasi.
            </div>

        </div>

    </div>

    <div class="table-container">

        <h3>Data Jaringan Jalan</h3>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Jalan</th>
                    <th>Kode</th>
                    <th>Keterangan</th>
                </tr>
            </thead>

            <tbody id="tabelJalan">
                <tr>
                    <td colspan="4">Memuat data...</td>
                </tr>
            </tbody>

        </table>

    </div>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const map = L.map('map').setView([-10.17, 123.62], 13);

L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

let semuaJalan = [];
let layerJalan;

fetch('data_jalan.php')
.then(response => {
    if (!response.ok) {
        throw new Error("Gagal mengambil data jalan");
    }
    return response.json();
})
.then(data => {

    if (data.error) {
        throw new Error(data.error);
    }

    semuaJalan = data.features;

    document.getElementById('totalJalan').textContent =
        semuaJalan.length.toLocaleString('id-ID');

    tampilkanJalan(semuaJalan);

})
.catch(error => {
    console.error(error);

    document.getElementById('totalJalan').textContent = "Error";

    document.getElementById('tabelJalan').innerHTML =
        `<tr><td colspan="4">${error.message}</td></tr>`;
});

function tampilkanJalan(data) {

    if (layerJalan) {
        map.removeLayer(layerJalan);
    }

    layerJalan = L.geoJSON(data, {

        style: {
            color: '#e63946',
            weight: 3,
            opacity: 0.85
        },

        onEachFeature: function(feature, layer) {

            let p = feature.properties;

            layer.bindPopup(`
                <b>Nama Jalan:</b> ${p.nama || '-'}<br>
                <b>Kode:</b> ${p.kode || '-'}<br>
                <b>Keterangan:</b> ${p.keterangan || '-'}
            `);

            layer.on('click', function() {

                document.getElementById('informasi').innerHTML = `
                    <b>Nama Jalan:</b> ${p.nama || '-'}<br>
                    <b>Kode:</b> ${p.kode || '-'}<br>
                    <b>Keterangan:</b> ${p.keterangan || '-'}<br>
                    <b>ID:</b> ${p.id}
                `;

            });

        }

    }).addTo(map);

    if (data.length > 0) {
        let bounds = layerJalan.getBounds();

        if (bounds.isValid()) {
            map.fitBounds(bounds, {padding: [20, 20]});
        }
    }

    buatTabel(data);
}

function buatTabel(data) {

    let html = '';

    data.forEach((item, index) => {

        let p = item.properties;

        html += `
            <tr>
                <td>${index + 1}</td>
                <td>${p.nama || '-'}</td>
                <td>${p.kode || '-'}</td>
                <td>${p.keterangan || '-'}</td>
            </tr>
        `;

    });

    document.getElementById('tabelJalan').innerHTML =
        html || '<tr><td colspan="4">Data tidak ditemukan</td></tr>';
}

document.getElementById('search').addEventListener('input', function() {

    let keyword = this.value.toLowerCase();

    let hasil = semuaJalan.filter(item => {

        let nama = item.properties.nama || '';

        return nama.toLowerCase().includes(keyword);

    });

    tampilkanJalan(hasil);

});

</script>

</body>
</html>