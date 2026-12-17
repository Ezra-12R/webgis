// Inisialisasi Peta berpusat di Kota Kupang
const map = L.map('map').setView([-10.1772, 123.6005], 13);

// Basemap Layers
const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const satelitLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    maxZoom: 19,
    attribution: 'Tiles &copy; Esri'
});

// Layer Groups
const markersLayer = L.layerGroup().addTo(map);
let kecamatanLayer = null;
let userMarker = null;
let routeLine = null;
let userCoords = null;
let currentData = [];

// Muat Layer Batas Kecamatan Kota Kupang (GeoJSON)
fetch('assets/geojson/kecamatan_kupang.geojson')
    .then(res => res.json())
    .then(geojsonData => {
        kecamatanLayer = L.geoJSON(geojsonData, {
            style: function (feature) {
                return {
                    color: feature.properties.warna || '#2563eb',
                    weight: 2,
                    opacity: 0.85,
                    fillColor: feature.properties.warna || '#3b82f6',
                    fillOpacity: 0.12
                };
            },
            onEachFeature: function (feature, layer) {
                const nama = feature.properties.kecamatan;
                const luas = feature.properties.luas_km2;
                layer.bindTooltip(`<strong>Kec. ${nama}</strong><br>Luas: ${luas} km²`, {
                    sticky: true
                });
            }
        }).addTo(map);

        // Kontrol Layer Basemap & Batas Wilayah
        L.control.layers(
            { "Peta Jalan (OSM)": osmLayer, "Citra Satelit (Esri)": satelitLayer },
            { "Batas Kecamatan": kecamatanLayer, "Titik": markersLayer },
            { position: 'topright' }
        ).addTo(map);
    })
    .catch(err => console.warn('GeoJSON kecamatan gagal dimuat:', err));

// Kontrol Legenda Dinamis di pojok kanan bawah
let legendDiv = null;
const legend = L.control({ position: 'bottomright' });
legend.onAdd = function () {
    legendDiv = L.DomUtil.create('div', 'map-legend');
    legendDiv.innerHTML = `<div class="fw-bold mb-1">Kategori Gereja</div><div class="text-muted">Memuat...</div>`;
    return legendDiv;
};
legend.addTo(map);

function updateLegend(categories) {
    if (!legendDiv || !categories || categories.length === 0) return;
    const rows = categories.map(cat =>
        `<div><span class="legend-dot" style="background:${cat.warna};"></span>${cat.nama_kategori}</div>`
    ).join('');
    legendDiv.innerHTML = `<div class="fw-bold mb-1">Kategori Gereja</div>${rows}`;
}

// Buat Custom Pin Marker dengan Warna Dinamis dari Database
function createChurchIcon(warna) {
    const pinColor = warna || '#1d4ed8';
    return L.divIcon({
        className: '',
        html: `<div class="custom-pin" style="background:${pinColor};">
                <svg viewBox="0 0 24 24"><path d="M10 2h4v6h6v4h-6v10h-4V12H4V8h6V2z"/></svg>
               </div>`,
        iconSize: [34, 34],
        iconAnchor: [17, 34],
        popupAnchor: [0, -32]
    });
}

// Ambil data dari API PHP
function loadGerejaData() {
    const kecamatan = document.getElementById('filterKecamatan').value;
    const kategori  = document.getElementById('filterKategori').value;
    const keyword   = document.getElementById('searchInput').value;

    const params = new URLSearchParams();
    if (kecamatan) params.append('kecamatan', kecamatan);
    if (kategori)  params.append('kategori', kategori);
    if (keyword)   params.append('q', keyword);
    if (userCoords) {
        params.append('lat', userCoords.lat);
        params.append('lng', userCoords.lng);
    }

    fetch(`api/gereja.php?${params.toString()}`)
        .then(res => res.json())
        .then(response => {
            currentData = response.data || [];
            if (response.categories) {
                updateLegend(response.categories);
            }
            renderMarkers(currentData);
            renderSidebarList(currentData);
            document.getElementById('totalCount').textContent = `${currentData.length} lokasi ditemukan`;
        })
        .catch(err => {
            console.error('Error memuat data:', err);
            document.getElementById('churchList').innerHTML =
                `<div class="alert alert-danger small">Gagal memuat data dari server. Pastikan database sudah diimpor.</div>`;
        });
}

// Render Pin Marker di Peta
function renderMarkers(data) {
    markersLayer.clearLayers();
    if (routeLine) {
        map.removeLayer(routeLine);
        routeLine = null;
    }

    data.forEach(item => {
        const badgeColor = item.warna_kategori || '#1d4ed8';
        const marker = L.marker([item.latitude, item.longitude], {
            icon: createChurchIcon(badgeColor)
        });

        const jarakInfo = item.jarak_km !== null
            ? `<div class="text-success fw-semibold small mb-1"><i class="bi bi-cursor-fill"></i> Jarak: ${item.jarak_km} km dari posisi Anda</div>`
            : '';

        const popupHtml = `
            <div style="min-width:230px; max-width:270px;">
                <span class="badge text-white mb-1" style="background-color:${badgeColor};">${item.kategori}</span>
                <h6 class="fw-bold mb-1">${item.nama_gereja}</h6>
                <div class="text-muted small mb-1">Kec. ${item.kecamatan}</div>
                ${jarakInfo}
                <div class="small bg-light p-2 rounded mb-2" style="white-space:pre-line;"><strong>Jadwal Misa:</strong><br>${item.jadwal_misa}</div>
                <div class="d-flex gap-1">
                    <button class="btn btn-sm btn-primary w-100" onclick="openDetailModal(${item.id_gereja})">Detail & Foto</button>
                    <a href="https://www.google.com/maps/dir/?api=1&destination=${item.latitude},${item.longitude}" target="_blank" class="btn btn-sm btn-outline-success">Rute</a>
                </div>
            </div>
        `;

        marker.bindPopup(popupHtml);
        marker.on('click', () => {
            highlightCard(item.id_gereja);
            drawLineToUser(item);
        });

        item._marker = marker;
        markersLayer.addLayer(marker);
    });
}

// Render Daftar Kartu di Sidebar
function renderSidebarList(data) {
    const container = document.getElementById('churchList');
    if (data.length === 0) {
        container.innerHTML = `<div class="text-center text-muted py-4 small">Tidak ada gereja yang sesuai dengan filter pencarian.</div>`;
        return;
    }

    container.innerHTML = data.map(item => {
        const badgeColor = item.warna_kategori || '#1d4ed8';
        const jarakBadge = item.jarak_km !== null
            ? `<span class="badge bg-success-subtle text-success border border-success-subtle">${item.jarak_km} km</span>`
            : '';

        return `
            <div class="church-card" id="card-${item.id_gereja}" onclick="focusGereja(${item.id_gereja})">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="badge text-white" style="background-color:${badgeColor};">${item.kategori}</span>
                    ${jarakBadge}
                </div>
                <div class="fw-bold text-dark mb-1">${item.nama_gereja}</div>
                <div class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> Kec. ${item.kecamatan} &bull; ${item.alamat}</div>
                <div class="d-flex justify-content-between align-items-center">
                    <button class="btn btn-sm btn-outline-primary py-0 px-2" onclick="event.stopPropagation(); openDetailModal(${item.id_gereja})">
                        Jadwal Misa
                    </button>
                    <a href="https://www.google.com/maps/dir/?api=1&destination=${item.latitude},${item.longitude}" target="_blank" onclick="event.stopPropagation()" class="small text-decoration-none fw-semibold">
                        Buka Maps &rarr;
                    </a>
                </div>
            </div>
        `;
    }).join('');
}

function focusGereja(id) {
    const item = currentData.find(g => g.id_gereja === id);
    if (!item) return;

    highlightCard(id);
    map.setView([item.latitude, item.longitude], 16);
    if (item._marker) {
        item._marker.openPopup();
    }
    drawLineToUser(item);
}

function highlightCard(id) {
    document.querySelectorAll('.church-card').forEach(el => el.classList.remove('active'));
    const card = document.getElementById(`card-${id}`);
    if (card) {
        card.classList.add('active');
        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function drawLineToUser(item) {
    if (routeLine) {
        map.removeLayer(routeLine);
        routeLine = null;
    }
    if (userCoords) {
        routeLine = L.polyline([
            [userCoords.lat, userCoords.lng],
            [item.latitude, item.longitude]
        ], {
            color: '#16a34a',
            weight: 3,
            dashArray: '6, 8'
        }).addTo(map);
    }
}

// Buka Modal Detail Lengkap
function openDetailModal(id) {
    const item = currentData.find(g => g.id_gereja === id);
    if (!item) return;

    const badgeColor = item.warna_kategori || '#1d4ed8';
    document.getElementById('modalTitle').textContent = item.nama_gereja;
    const modalKatEl = document.getElementById('modalKategori');
    modalKatEl.textContent = item.kategori;
    modalKatEl.className = 'badge text-white mb-1 border border-white border-opacity-50';
    modalKatEl.style.backgroundColor = badgeColor;

    document.getElementById('modalKecamatan').textContent = `Kecamatan ${item.kecamatan}`;
    document.getElementById('modalFoto').src = item.foto_url;
    document.getElementById('modalAlamat').textContent = item.alamat;
    document.getElementById('modalJadwal').textContent = item.jadwal_misa;
    document.getElementById('modalKontak').textContent = item.kontak || '-';
    document.getElementById('modalKoordinat').textContent = `${item.latitude}, ${item.longitude}`;
    document.getElementById('modalMapsBtn').href = `https://www.google.com/maps/dir/?api=1&destination=${item.latitude},${item.longitude}`;

    const jarakEl = document.getElementById('modalJarak');
    if (item.jarak_km !== null) {
        jarakEl.textContent = `Jarak garis lurus dari lokasi Anda: ${item.jarak_km} km (Metode Haversine)`;
        jarakEl.classList.remove('d-none');
    } else {
        jarakEl.classList.add('d-none');
    }

    const modal = new bootstrap.Modal(document.getElementById('detailModal'));
    modal.show();
}

// Fitur GPS Lokasi Pengguna & Hitung Jarak Terdekat (Haversine)
document.getElementById('btnLokasiSaya').addEventListener('click', function () {
    const btn = this;
    if (!navigator.geolocation) {
        alert('Browser Anda tidak mendukung fitur Geolokasi / GPS.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Mencari GPS...';

    navigator.geolocation.getCurrentPosition(
        (pos) => {
            userCoords = {
                lat: pos.coords.latitude,
                lng: pos.coords.longitude
            };

            if (userMarker) map.removeLayer(userMarker);
            userMarker = L.circleMarker([userCoords.lat, userCoords.lng], {
                radius: 9,
                fillColor: '#16a34a',
                color: '#ffffff',
                weight: 3,
                fillOpacity: 1
            }).addTo(map).bindPopup('<strong>Posisi Anda Saat Ini</strong>').openPopup();

            map.setView([userCoords.lat, userCoords.lng], 14);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Urut Terdekat Aktif';
            btn.classList.replace('btn-outline-success', 'btn-success');

            loadGerejaData();
        },
        (err) => {
            alert('Gagal mendapatkan lokasi GPS. Pastikan izin lokasi browser diaktifkan.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-crosshair"></i> Cari Gereja Terdekat';
        },
        { enableHighAccuracy: true, timeout: 10000 }
    );
});

// Event Listener Filter & Pencarian
document.getElementById('filterKecamatan').addEventListener('change', loadGerejaData);
document.getElementById('filterKategori').addEventListener('change', loadGerejaData);

let searchTimer;
document.getElementById('searchInput').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadGerejaData, 300);
});

document.getElementById('btnReset').addEventListener('click', () => {
    document.getElementById('filterKecamatan').value = '';
    document.getElementById('filterKategori').value = '';
    document.getElementById('searchInput').value = '';
    userCoords = null;
    if (userMarker) {
        map.removeLayer(userMarker);
        userMarker = null;
    }
    const btn = document.getElementById('btnLokasiSaya');
    btn.innerHTML = '<i class="bi bi-crosshair"></i> Cari Gereja Terdekat';
    btn.classList.replace('btn-success', 'btn-outline-success');
    map.setView([-10.1772, 123.6005], 13);
    loadGerejaData();
});

// Load awal
loadGerejaData();