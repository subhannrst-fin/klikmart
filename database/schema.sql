-- Skema database KlikMart (POS & inventori toko ritel)

CREATE DATABASE IF NOT EXISTS `db_klikmart`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_klikmart`;

-- 1. Tabel users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel produk (Barang Ritel UMKM)
CREATE TABLE IF NOT EXISTS `produk` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_produk` VARCHAR(30) NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `kategori` VARCHAR(60) NOT NULL DEFAULT 'Sembako',
  `satuan` VARCHAR(30) NOT NULL DEFAULT 'pcs',
  `harga_beli` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `harga_jual` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `stok` INT NOT NULL DEFAULT 0,
  `stok_minimum` INT NOT NULL DEFAULT 5,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produk_kode` (`kode_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel transaksi
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `metode_pembayaran` ENUM('Tunai', 'QRIS', 'Debit') NOT NULL DEFAULT 'Tunai',
  `uang_diterima` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
  `kembalian` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
  `total_harga` DECIMAL(14, 2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transaksi_kode` (`kode_transaksi`),
  KEY `idx_transaksi_user` (`user_id`),
  KEY `idx_transaksi_tanggal` (`tanggal`),
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel detail_transaksi
CREATE TABLE IF NOT EXISTS `detail_transaksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaksi_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `jumlah` INT NOT NULL,
  `harga_satuan` DECIMAL(12, 2) NOT NULL,
  `subtotal` DECIMAL(14, 2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_detail_transaksi` (`transaksi_id`),
  KEY `idx_detail_produk` (`produk_id`),
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel log_stok (Audit Trail Pergerakan Stok)
CREATE TABLE IF NOT EXISTS `log_stok` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `produk_id` INT UNSIGNED NULL,
  `kode_produk` VARCHAR(30) NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `tipe` ENUM('PENJUALAN', 'RESTOCK', 'STOK_AWAL', 'PENYESUAIAN') NOT NULL,
  `perubahan` INT NOT NULL,
  `stok_akhir` INT NOT NULL DEFAULT 0,
  `keterangan` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_produk` (`produk_id`),
  KEY `idx_log_user` (`user_id`),
  KEY `idx_log_created` (`created_at`),
  CONSTRAINT `fk_log_produk` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Users (admin / admin123, kasir / kasir123)
INSERT INTO `users` (`nama`, `username`, `password_hash`, `role`) VALUES
('Pemilik Toko (Admin)', 'admin', '$2y$12$GjyxVtGfXVEE8jQl3l8zWO2PWfgjaRBpwNgERPAUPC2gqIuO1On4y', 'admin'),
('Kasir Ritel', 'kasir', '$2y$12$n3MdZgpj69z5bSNogJnPJObgRrYJjwMHxwQh7mIJxB0JHO4pLcXyu', 'kasir')
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);

-- Seed Produk Toko Ritel UMKM
INSERT INTO `produk` (`kode_produk`, `nama_produk`, `kategori`, `satuan`, `harga_beli`, `harga_jual`, `stok`, `stok_minimum`) VALUES
('RTL-001', 'Beras Premium 5kg', 'Sembako', 'karung', 64000.00, 73000.00, 20, 6),
('RTL-002', 'Minyak Goreng 2L', 'Sembako', 'pouch', 31500.00, 37000.00, 5, 8),
('RTL-003', 'Gula Pasir 1kg', 'Sembako', 'pack', 15000.00, 17500.00, 28, 10),
('RTL-004', 'Kopi Kapal Api 165g', 'Minuman Kemasan', 'pack', 12000.00, 15000.00, 15, 5),
('RTL-005', 'Teh Botol Sosro 450ml', 'Minuman Kemasan', 'botol', 4500.00, 6000.00, 36, 12),
('RTL-006', 'Indomie Goreng', 'Makanan Instan', 'pcs', 2700.00, 3500.00, 4, 10),
('RTL-007', 'Sabun Mandi Lifebuoy 100g', 'Kebutuhan Rumah', 'pcs', 4000.00, 5500.00, 22, 6),
('RTL-008', 'Deterjen Rinso 770g', 'Kebutuhan Rumah', 'pack', 18500.00, 22000.00, 10, 5),
('RTL-009', 'Twizz Royal Crush', 'Kebutuhan Pribadi', 'bks', 20000.00, 30000.00, 8, 5),
('RTL-010', 'Twizz Yellow Crush', 'Kebutuhan Pribadi', 'bks', 20100.00, 30000.00, 10, 5)
ON DUPLICATE KEY UPDATE `nama_produk` = VALUES(`nama_produk`);
