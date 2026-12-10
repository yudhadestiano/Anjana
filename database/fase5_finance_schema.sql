-- Fase 5: Role Finance, Penggajian Guru, serta OPEX & CAPEX Sekolah
USE `sekolah_db`;

ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('admin', 'guru', 'siswa', 'finance') NOT NULL;

CREATE TABLE IF NOT EXISTS `penggajian_guru` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_slip` VARCHAR(40) NOT NULL,
  `guru_id` INT UNSIGNED NOT NULL,
  `bulan` TINYINT UNSIGNED NOT NULL,
  `tahun` SMALLINT UNSIGNED NOT NULL,
  `nama_bank_snapshot` VARCHAR(60) NULL DEFAULT NULL,
  `no_rekening_snapshot` VARCHAR(40) NULL DEFAULT NULL,
  `gaji_pokok` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `tunjangan` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `potongan` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `total_dibayar` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `tanggal_bayar` DATE NOT NULL,
  `metode_bayar` ENUM('transfer', 'tunai') NOT NULL DEFAULT 'transfer',
  `status` ENUM('dibayar', 'batal') NOT NULL DEFAULT 'dibayar',
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `dibuat_oleh_user_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gaji_kode_slip` (`kode_slip`),
  KEY `idx_gaji_guru_periode` (`guru_id`, `bulan`, `tahun`),
  CONSTRAINT `fk_gaji_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_gaji_user` FOREIGN KEY (`dibuat_oleh_user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengeluaran_sekolah` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pengeluaran` VARCHAR(40) NOT NULL,
  `tahun_ajaran_id` INT UNSIGNED NULL DEFAULT NULL,
  `kategori` ENUM('opex', 'capex') NOT NULL,
  `sub_kategori` VARCHAR(80) NOT NULL,
  `judul` VARCHAR(150) NOT NULL,
  `nominal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `tanggal_transaksi` DATE NOT NULL,
  `vendor` VARCHAR(120) NULL DEFAULT NULL,
  `metode_bayar` ENUM('tunai', 'transfer', 'qris') NOT NULL DEFAULT 'transfer',
  `keterangan` TEXT NULL DEFAULT NULL,
  `dibuat_oleh_user_id` INT UNSIGNED NOT NULL,
  `status` ENUM('valid', 'batal') NOT NULL DEFAULT 'valid',
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengeluaran_kode` (`kode_pengeluaran`),
  KEY `idx_pengeluaran_kat_tgl` (`kategori`, `tanggal_transaksi`),
  CONSTRAINT `fk_pengeluaran_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pengeluaran_user` FOREIGN KEY (`dibuat_oleh_user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
