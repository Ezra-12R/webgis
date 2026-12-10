
// Membuat peta
const map = L.map('map').setView([-10.17, 123.60], 12);

// Layer OpenStreetMap
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap'
}).addTo(map);

// Mengambil data jalan dari PHP
fetch('data_jalan.php')
    .then(response => {
        if (!response.ok) {
            throw new Error('Gagal mengambil data jalan');
        }
        return response.json();
    })
    .then(data => {

        const jalanLayer = L.geoJSON(data, {

            style: {
                color: 'red',
                weight: 4,
                opacity: 0.8
            },

            onEachFeature: function(feature, layer) {
                layer.bindPopup(
                    '<b>Nama Jalan:</b> ' +
                    (feature.properties.nama || 'Tidak diketahui') +
                    '<br><b>ID:</b> ' +
                    feature.properties.id
                );
            }

        }).addTo(map);

        if (jalanLayer.getBounds().isValid()) {
            map.fitBounds(jalanLayer.getBounds());
        }

        console.log('Data jalan berhasil dimuat:', data);

    })
    .catch(error => {
        console.error(error);
        alert('Gagal menampilkan data jalan. Periksa koneksi database.');
    });
