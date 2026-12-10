-- Fase 4: Profil Lengkap, Foto, Data Bank, Gaji & CV Guru
USE `sekolah_db`;

ALTER TABLE `guru`
  ADD COLUMN `alamat` TEXT NULL DEFAULT NULL AFTER `no_hp`,
  ADD COLUMN `foto` VARCHAR(255) NULL DEFAULT NULL AFTER `alamat`,
  ADD COLUMN `nama_bank` VARCHAR(60) NULL DEFAULT NULL AFTER `foto`,
  ADD COLUMN `no_rekening` VARCHAR(40) NULL DEFAULT NULL AFTER `nama_bank`,
  ADD COLUMN `gaji_pokok` DECIMAL(12, 2) NULL DEFAULT NULL AFTER `no_rekening`,
  ADD COLUMN `pendidikan_terakhir` VARCHAR(100) NULL DEFAULT NULL AFTER `gaji_pokok`,
  ADD COLUMN `ringkasan_cv` TEXT NULL DEFAULT NULL AFTER `pendidikan_terakhir`,
  ADD COLUMN `cv_file` VARCHAR(255) NULL DEFAULT NULL AFTER `ringkasan_cv`;
