-- Database POS TOKOBARANG
CREATE DATABASE IF NOT EXISTS pos_toko CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pos_toko;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS detail_transaksi, transaksi, barang, kategori, pelanggan, `user`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `user` (
  id_user INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','kasir','pemilik') NOT NULL,
  nm_lengkap VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori INT AUTO_INCREMENT PRIMARY KEY,
  nm_kategori VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE barang (
  id_barang INT AUTO_INCREMENT PRIMARY KEY,
  kode_barcode VARCHAR(30) NOT NULL UNIQUE,
  nm_barang VARCHAR(100) NOT NULL,
  id_kategori INT NOT NULL,
  harga_beli DECIMAL(10,2) NOT NULL DEFAULT 0,
  harga_jual DECIMAL(10,2) NOT NULL,
  stok INT NOT NULL DEFAULT 0,
  FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
  id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
  nm_pelanggan VARCHAR(100) NOT NULL,
  no_telepon VARCHAR(15) NOT NULL,
  alamat VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE transaksi (
  id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
  no_transaksi VARCHAR(20) NOT NULL UNIQUE,
  tanggal_waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_user INT NOT NULL,
  id_pelanggan INT NULL,
  total_belanja DECIMAL(12,2) NOT NULL,
  metode_pembayaran ENUM('tunai','qris') NOT NULL,
  jumlah_bayar DECIMAL(12,2) NOT NULL,
  kembalian DECIMAL(12,2) NOT NULL DEFAULT 0,
  status_pembayaran ENUM('sukses','gagal') NOT NULL,
  INDEX (tanggal_waktu),
  FOREIGN KEY (id_user) REFERENCES `user`(id_user),
  FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detail_transaksi (
  id_detail INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi INT NOT NULL,
  id_barang INT NOT NULL,
  qty INT NOT NULL,
  harga_beli DECIMAL(10,2) NOT NULL,
  harga_jual DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON DELETE CASCADE,
  FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Akun awal: admin / admin123, kasir / kasir123, pemilik / pemilik123
INSERT INTO `user` (username, password, role, nm_lengkap) VALUES
('admin',  '$2y$10$Tzn63TWDe48g0jErkBqhLu5imCyRdXU/Aj6fFuXKUEyRbGWzdq77S',  'admin',  'Hanif Nurfajri'),
('kasir',  '$2y$10$eRIkvexDR9IihnGGo.Chrey7f.rW3TqhM6tsUhJbKwhkN7lg5JU7y',  'kasir',  'Siti Kasir'),
('pemilik','$2y$10$EUx21RspnwfiP8FuhHsLbeWDO53mWLkGVu9Fdn/z381IuD9jOrhjG','pemilik','Bapak Pemilik');

INSERT INTO kategori (nm_kategori) VALUES ('Makanan'),('Minuman'),('Kebutuhan Rumah'),('Perawatan Diri'),('Bumbu Dapur');

INSERT INTO barang (kode_barcode, nm_barang, id_kategori, harga_beli, harga_jual, stok) VALUES
('8999999000011','Indomie Goreng',1,2800,3500,120),
('8999999000028','Roti Tawar Sari',1,13000,15000,18),
('8999999000035','Biskuit Roma Kelapa',1,8000,10000,6),
('8999999000042','Aqua 600ml',2,2800,4000,60),
('8999999000059','Teh Botol Sosro',2,3500,5000,9),
('8999999000066','Kopi Kapal Api Sachet',2,1200,2000,80),
('8999999000073','Sabun Cuci Piring Sunlight',3,9000,12000,25),
('8999999000080','Deterjen Rinso 800g',3,17000,21000,14),
('8999999000097','Sabun Mandi Lifebuoy',4,3000,4500,4),
('8999999000103','Pasta Gigi Pepsodent',4,9000,12000,22),
('8999999000110','Kecap Bango 275ml',5,13000,15000,30),
('8999999000127','Minyak Goreng Bimoli 1L',5,17500,20000,3),
('8999999000134','Gula Pasir 1kg',5,15000,17000,40);

INSERT INTO pelanggan (nm_pelanggan, no_telepon, alamat) VALUES
('Budi Santoso','081234567801','Kabala 11, Kabupaten Tegal'),
('Siti Aminah','081234567802','Jl. Merpati 5, Tegal'),
('Ahmad Fauzi','081234567803','Jl. Pemuda 21, Slawi');

-- Contoh transaksi 7 hari terakhir agar dashboard terisi
INSERT INTO transaksi (no_transaksi, tanggal_waktu, id_user, id_pelanggan, total_belanja, metode_pembayaran, jumlah_bayar, kembalian, status_pembayaran) VALUES
('TB-DEMO-001', DATE_SUB(NOW(), INTERVAL 6 DAY), 2, 1, 70000, 'tunai', 70000, 0, 'sukses'),
('TB-DEMO-002', DATE_SUB(NOW(), INTERVAL 5 DAY), 2, NULL, 45000, 'qris', 45000, 0, 'sukses'),
('TB-DEMO-003', DATE_SUB(NOW(), INTERVAL 4 DAY), 2, 2, 106000, 'tunai', 110000, 4000, 'sukses'),
('TB-DEMO-004', DATE_SUB(NOW(), INTERVAL 3 DAY), 2, NULL, 62000, 'qris', 62000, 0, 'sukses'),
('TB-DEMO-005', DATE_SUB(NOW(), INTERVAL 2 DAY), 2, 3, 142500, 'tunai', 150000, 7500, 'sukses'),
('TB-DEMO-006', DATE_SUB(NOW(), INTERVAL 1 DAY), 2, NULL, 87000, 'qris', 87000, 0, 'sukses'),
('TB-DEMO-007', NOW(), 2, 1, 55000, 'tunai', 60000, 5000, 'sukses');

INSERT INTO detail_transaksi (id_transaksi, id_barang, qty, harga_beli, harga_jual, subtotal) VALUES
(1,1,10,2800,3500,35000),(1,11,1,13000,15000,15000),(1,4,5,2800,4000,20000),
(2,2,3,13000,15000,45000),
(3,12,2,17500,20000,40000),(3,8,2,17000,21000,42000),(3,7,1,9000,12000,12000),(3,10,1,9000,12000,12000),
(4,13,2,15000,17000,34000),(4,3,2,8000,10000,20000),(4,6,4,1200,2000,8000),
(5,12,3,17500,20000,60000),(5,11,2,13000,15000,30000),(5,1,5,2800,3500,17500),(5,4,5,2800,4000,20000),(5,5,3,3500,5000,15000)
,(6,8,2,17000,21000,42000),(6,13,2,15000,17000,34000),(6,9,2,3000,4500,9000),(6,6,1,1200,2000,2000),
(7,1,10,2800,3500,35000),(7,4,5,2800,4000,20000);
