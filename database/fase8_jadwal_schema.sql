-- Fase 8: Tabel Schedule / Jadwal Mengajar Guru & Pelajaran Siswa (Senin–Jumat)
CREATE TABLE IF NOT EXISTS `jadwal_pelajaran` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `pengajaran_id` INT(11) UNSIGNED NOT NULL,
    `hari` TINYINT(1) UNSIGNED NOT NULL COMMENT '1=Senin..5=Jumat',
    `jam_mulai` TIME NOT NULL,
    `jam_selesai` TIME NOT NULL,
    `ruangan` VARCHAR(60) NULL,
    `catatan` VARCHAR(200) NULL,
    `created_at` DATETIME NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_jadwal_pengajaran_hari` (`pengajaran_id`, `hari`, `jam_mulai`),
    KEY `idx_jadwal_hari_jam` (`hari`, `jam_mulai`),
    CONSTRAINT `fk_jadwal_pengajaran` FOREIGN KEY (`pengajaran_id`) REFERENCES `pengajaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
