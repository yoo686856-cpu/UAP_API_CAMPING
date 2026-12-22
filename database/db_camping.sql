CREATE DATABASE IF NOT EXISTS db_camping
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_camping;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_penyewaan;
DROP TABLE IF EXISTS penyewaan;
DROP TABLE IF EXISTS penyewa;
DROP TABLE IF EXISTS alat;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alat (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_alat VARCHAR(150) NOT NULL,
  jenis VARCHAR(100) NOT NULL,
  stok INT UNSIGNED NOT NULL DEFAULT 0,
  kapasitas VARCHAR(100) NULL,
  keterangan TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_alat_nama (nama_alat),
  KEY idx_alat_jenis (jenis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penyewa (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama VARCHAR(150) NOT NULL,
  nomor_hp VARCHAR(25) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penyewa_nomor_hp (nomor_hp),
  KEY idx_penyewa_nama (nama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penyewaan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_transaksi VARCHAR(50) NOT NULL,
  penyewa_id INT UNSIGNED NOT NULL,
  tanggal_ambil DATE NOT NULL,
  tanggal_kembali DATE NOT NULL,
  status ENUM('Dipesan','Diambil','Kembali','Batal') NOT NULL DEFAULT 'Dipesan',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_penyewaan_kode (kode_transaksi),
  KEY idx_penyewaan_status_dates (status, tanggal_ambil, tanggal_kembali),
  KEY idx_penyewaan_penyewa (penyewa_id),
  CONSTRAINT fk_penyewaan_penyewa FOREIGN KEY (penyewa_id)
    REFERENCES penyewa(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detail_penyewaan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  penyewaan_id INT UNSIGNED NOT NULL,
  alat_id INT UNSIGNED NOT NULL,
  jumlah INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_detail_penyewaan (penyewaan_id),
  KEY idx_detail_alat (alat_id),
  CONSTRAINT fk_detail_penyewaan FOREIGN KEY (penyewaan_id)
    REFERENCES penyewaan(id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_alat FOREIGN KEY (alat_id)
    REFERENCES alat(id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_detail_jumlah CHECK (jumlah > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username, password) VALUES
('petugas', '$2y$10$qaybZ5WCEd3qx4TdauNlhOWzdJJVuQoMZu9yIThQ4E7qFMliSFtbK');

INSERT INTO alat (nama_alat, jenis, stok, kapasitas, keterangan) VALUES
('Tenda', 'shelter', 5, '4 orang', 'Tenda dome untuk empat orang'),
('Tas Carrier', 'tas', 8, '60 liter', 'Tas carrier untuk perjalanan multi-hari'),
('Kompor Camping', 'memasak', 6, NULL, 'Kompor portable untuk memasak'),
('Sleeping Bag', 'perlengkapan tidur', 10, NULL, 'Sleeping bag untuk cuaca sedang'),
('Matras', 'perlengkapan tidur', 10, NULL, 'Matras lipat ringan'),
('Tenda 2 Orang', 'shelter', 3, '2 orang', 'Tenda ringan untuk dua orang');

INSERT INTO penyewa (nama, nomor_hp) VALUES
('Budi Santoso', '081234567890'),
('Siti Nurhaliza', '081298765432'),
('Andi Pratama', '082112223333');

INSERT INTO penyewaan (kode_transaksi, penyewa_id, tanggal_ambil, tanggal_kembali, status) VALUES
('TRX-DEMO-001', 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Dipesan'),
('TRX-DEMO-002', 2, DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Diambil'),
('TRX-DEMO-003', 3, DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Kembali'),
('TRX-DEMO-004', 1, DATE_ADD(CURDATE(), INTERVAL 8 DAY), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Batal');

INSERT INTO detail_penyewaan (penyewaan_id, alat_id, jumlah) VALUES
(1, 1, 1),
(1, 4, 2),
(2, 2, 2),
(3, 3, 1),
(4, 1, 2);
