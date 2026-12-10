# Sistem Informasi Geografis Pemetaan Lokasi Gereja Katolik di Kota Kupang

Aplikasi WebGIS berbasis **PHP Native**, **MySQL**, **Leaflet.js**, dan **Bootstrap 5**.

## Fitur Utama
1. **Peta Interaktif Kota Kupang**: Menampilkan titik Katedral, Paroki, dan Kapela beserta layer batas 6 kecamatan (Alak, Maulafa, Oebobo, Kota Raja, Kota Lama, Kelapa Lima).
2. **Filter & Pencarian Real-time**: Filter berdasarkan kecamatan, kategori gereja, dan pencarian nama/jadwal misa.
3. **Pencarian Gereja Terdekat (Haversine Formula)**: Mendeteksi posisi GPS pengguna, menghitung jarak garis lurus ke seluruh gereja, dan mengurutkan dari lokasi terdekat.
4. **Navigasi Rute**: Terhubung langsung ke petunjuk arah Google Maps.
5. **Dashboard Admin (CRUD)**: Login admin, kelola data gereja, upload foto, serta pemilih koordinat peta interaktif (*click-to-pick*).

## Cara Instalasi di Server Lokal (WampServer / XAMPP)
1. Ekstrak folder `webgis-gereja-kupang` ke dalam direktori web root Anda:
   - WampServer: `D:\Wampserver\www\webgis-gereja-kupang` (atau `C:\wamp64\www\...`)
   - XAMPP: `C:\xampp\htdocs\webgis-gereja-kupang`
2. Pastikan service **Apache** dan **MySQL** sudah berjalan.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), klik tab **Import**, lalu pilih file:
   `database/db_webgis_gereja.sql` dan klik **Go/Import**.
4. Cek konfigurasi koneksi di `config/koneksi.php` (default `user = "root"`, `password = ""`).
5. Buka browser dan akses:
   - **Halaman Peta Utama:** `http://localhost/webgis-gereja-kupang/`
   - **Halaman Admin:** `http://localhost/webgis-gereja-kupang/admin/login.php`
     - Username: `admin`
     - Password: `admin123`

## Mengganti Batas Kecamatan dengan Data Shapefile (SHP) Asli dari QGIS
File `assets/geojson/kecamatan_kupang.geojson` saat ini berisi batas skematik 6 kecamatan Kota Kupang. Jika Anda memiliki shapefile resmi batas kecamatan Kota Kupang (dari Ina-Geoportal BIG):
1. Buka file `.shp` batas kecamatan Kota Kupang di **QGIS**.
2. Klik kanan layer -> **Export** -> **Save Features As...**
3. Pilih Format **GeoJSON**, CRS **EPSG:4326 - WGS 84**, dan pastikan memiliki atribut `kecamatan` serta `warna`.
4. Simpan dan timpa file `assets/geojson/kecamatan_kupang.geojson`.
