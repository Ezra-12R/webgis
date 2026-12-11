-- Database: db_webgis_gereja
-- Sistem Informasi Geografis Pemetaan Lokasi Gereja Katolik di Kota Kupang

CREATE DATABASE IF NOT EXISTS `db_webgis_gereja` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_webgis_gereja`;

-- --------------------------------------------------------
-- Struktur tabel untuk `tb_admin`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tb_admin`;
CREATE TABLE `tb_admin` (
  `id_admin` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun default: username = admin | password = admin123
INSERT INTO `tb_admin` (`username`, `password`, `nama_lengkap`) VALUES
('admin', '240be518fabd2724ddb6f04eeb1da5967448d7e831c08c8fa822809f74c720a9', 'Administrator WebGIS Kupang');

-- --------------------------------------------------------
-- Struktur tabel untuk `tb_gereja`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `tb_gereja`;
CREATE TABLE `tb_gereja` (
  `id_gereja` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_gereja` VARCHAR(120) NOT NULL,
  `kategori` ENUM('Katedral', 'Paroki', 'Kapela') NOT NULL DEFAULT 'Paroki',
  `kecamatan` ENUM('Alak', 'Maulafa', 'Oebobo', 'Kota Raja', 'Kota Lama', 'Kelapa Lima') NOT NULL,
  `alamat` TEXT NOT NULL,
  `jadwal_misa` TEXT NOT NULL,
  `kontak` VARCHAR(50) DEFAULT '-',
  `latitude` DECIMAL(10, 7) NOT NULL,
  `longitude` DECIMAL(10, 7) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_gereja`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
