-- Fase 2: Biodata Lengkap & Foto Siswa + Modul Pembayaran (Uang Masuk & SPP Bulanan)
USE `sekolah_db`;

ALTER TABLE `siswa`
  ADD COLUMN `tempat_lahir` VARCHAR(80) NULL DEFAULT NULL AFTER `jenis_kelamin`,
  ADD COLUMN `tanggal_lahir` DATE NULL DEFAULT NULL AFTER `tempat_lahir`,
  ADD COLUMN `agama` VARCHAR(30) NULL DEFAULT NULL AFTER `tanggal_lahir`,
  ADD COLUMN `alamat` TEXT NULL DEFAULT NULL AFTER `agama`,
  ADD COLUMN `email_ortu` VARCHAR(120) NULL DEFAULT NULL AFTER `no_hp_ortu`,
  ADD COLUMN `foto` VARCHAR(255) NULL DEFAULT NULL AFTER `email_ortu`;

CREATE TABLE IF NOT EXISTS `tarif_pembayaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `jenis` ENUM('uang_masuk', 'spp') NOT NULL,
  `nama_tarif` VARCHAR(100) NOT NULL,
  `nominal` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_tarif_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tagihan_siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `siswa_id` INT UNSIGNED NOT NULL,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `tarif_id` INT UNSIGNED NULL DEFAULT NULL,
  `jenis` ENUM('uang_masuk', 'spp') NOT NULL,
  `bulan` TINYINT UNSIGNED NULL DEFAULT NULL,
  `tahun` SMALLINT UNSIGNED NULL DEFAULT NULL,
  `keterangan` VARCHAR(150) NOT NULL,
  `nominal_tagihan` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `total_terbayar` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `status_pembayaran` ENUM('belum_bayar', 'sebagian', 'lunas') NOT NULL DEFAULT 'belum_bayar',
  `jatuh_tempo` DATE NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tagihan_siswa_periode` (`siswa_id`, `tahun_ajaran_id`, `jenis`, `bulan`, `tahun`),
  CONSTRAINT `fk_tagihan_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tagihan_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tagihan_tarif` FOREIGN KEY (`tarif_id`) REFERENCES `tarif_pembayaran` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pembayaran_transaksi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi` VARCHAR(40) NOT NULL,
  `tagihan_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `tanggal_bayar` DATETIME NOT NULL,
  `jumlah_bayar` DECIMAL(12, 2) NOT NULL,
  `metode_bayar` ENUM('tunai', 'transfer', 'qris') NOT NULL,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `dibuat_oleh_user_id` INT UNSIGNED NOT NULL,
  `status` ENUM('valid', 'batal') NOT NULL DEFAULT 'valid',
  `created_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transaksi_kode` (`kode_transaksi`),
  CONSTRAINT `fk_trx_tagihan` FOREIGN KEY (`tagihan_id`) REFERENCES `tagihan_siswa` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_user` FOREIGN KEY (`dibuat_oleh_user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
