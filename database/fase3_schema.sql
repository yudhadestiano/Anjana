-- Fase 3: Penugasan Guru Mapel (pengajaran) & Data Nilai Siswa (nilai_siswa)
USE `sekolah_db`;

CREATE TABLE IF NOT EXISTS `pengajaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `kelas_id` INT UNSIGNED NOT NULL,
  `mapel_id` INT UNSIGNED NOT NULL,
  `guru_id` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengajaran_ta_kelas_mapel` (`tahun_ajaran_id`, `kelas_id`, `mapel_id`),
  CONSTRAINT `fk_pengajaran_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengajaran_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengajaran_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mata_pelajaran` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pengajaran_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `kelas_id` INT UNSIGNED NOT NULL,
  `mapel_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `guru_id` INT UNSIGNED NULL DEFAULT NULL,
  `nilai_tugas` DECIMAL(5, 2) NULL DEFAULT NULL,
  `nilai_uts` DECIMAL(5, 2) NULL DEFAULT NULL,
  `nilai_uas` DECIMAL(5, 2) NULL DEFAULT NULL,
  `nilai_akhir` DECIMAL(5, 2) NULL DEFAULT NULL,
  `predikat` VARCHAR(2) NULL DEFAULT NULL,
  `catatan` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` DATETIME NULL DEFAULT NULL,
  `updated_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nilai_siswa_mapel_ta` (`siswa_id`, `mapel_id`, `tahun_ajaran_id`),
  CONSTRAINT `fk_nilai_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mata_pelajaran` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_nilai_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
