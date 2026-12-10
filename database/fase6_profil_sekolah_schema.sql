-- Fase 6: Master Data Profil Sekolah
CREATE TABLE IF NOT EXISTS `profil_sekolah` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `nama_sekolah` VARCHAR(150) NOT NULL,
    `alamat_sekolah` TEXT NULL,
    `no_telp` VARCHAR(30) NULL,
    `email_sekolah` VARCHAR(120) NULL,
    `logo` VARCHAR(255) NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
