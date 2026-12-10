-- Fase 10 (Tahap 1 Multi-Tenant SaaS): Tabel schools, Kolom school_id & Backfill ke Default School (id = 1)
-- Jalankan `php spark migrate` untuk migrasi otomatis, atau eksekusi skrip ini pada database yang sudah memiliki tabel Fase 1-9.

START TRANSACTION;

CREATE TABLE IF NOT EXISTS `schools` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(60) NOT NULL,
    `kode_sekolah` VARCHAR(30) NOT NULL,
    `nama_sekolah` VARCHAR(150) NOT NULL,
    `alamat_sekolah` TEXT NULL,
    `no_telp` VARCHAR(30) NULL,
    `email_sekolah` VARCHAR(120) NULL,
    `logo` VARCHAR(255) NULL,
    `cap_sekolah` VARCHAR(255) NULL,
    `login_judul_hero` VARCHAR(120) NULL,
    `login_deskripsi_hero` TEXT NULL,
    `login_footer` VARCHAR(150) NULL,
    `login_judul_form` VARCHAR(100) NULL,
    `login_subjudul_form` VARCHAR(220) NULL,
    `login_teks_tombol` VARCHAR(50) NULL,
    `login_catatan_bantuan` VARCHAR(220) NULL,
    `status` ENUM('aktif', 'suspended', 'trial') NOT NULL DEFAULT 'aktif',
    `paket_langganan` VARCHAR(40) NOT NULL DEFAULT 'standard',
    `created_at` DATETIME NULL,
    `updated_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_schools_slug` (`slug`),
    UNIQUE KEY `uq_schools_kode` (`kode_sekolah`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `schools` (
    `id`, `slug`, `kode_sekolah`, `nama_sekolah`, `alamat_sekolah`, `no_telp`, `email_sekolah`,
    `logo`, `cap_sekolah`, `login_judul_hero`, `login_deskripsi_hero`, `login_footer`,
    `login_judul_form`, `login_subjudul_form`, `login_teks_tombol`, `login_catatan_bantuan`,
    `status`, `paket_langganan`, `created_at`, `updated_at`
)
SELECT
    1, 'default', 'SCH-001', `nama_sekolah`, `alamat_sekolah`, `no_telp`, `email_sekolah`,
    `logo`, `cap_sekolah`, `login_judul_hero`, `login_deskripsi_hero`, `login_footer`,
    `login_judul_form`, `login_subjudul_form`, `login_teks_tombol`, `login_catatan_bantuan`,
    'aktif', 'enterprise', NOW(), COALESCE(`updated_at`, NOW())
FROM `profil_sekolah` WHERE `id` = 1;

ALTER TABLE `users` MODIFY COLUMN `role` ENUM('super_admin', 'admin', 'guru', 'siswa', 'finance') NOT NULL;

ALTER TABLE `users` ADD COLUMN `school_id` INT(11) UNSIGNED NULL AFTER `id`;
UPDATE `users` SET `school_id` = 1 WHERE `school_id` IS NULL;
ALTER TABLE `users` ADD INDEX `idx_users_school` (`school_id`), ADD CONSTRAINT `fk_users_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
ALTER TABLE `users` DROP INDEX `uq_users_username`, ADD UNIQUE INDEX `uq_users_school_username` (`school_id`, `username`);

-- Ulangi pola yang sama untuk seluruh tabel data operasional & akademik (NOT NULL, FK -> schools.id, unique komposit school_id):
-- tahun_ajaran, guru, kelas, mata_pelajaran, siswa, penempatan_kelas, tarif_pembayaran,
-- tagihan_siswa, pembayaran_transaksi, pengajaran, nilai_siswa, penggajian_guru, pengeluaran_sekolah, jadwal_pelajaran, profil_sekolah.
-- Lihat 2026-12-09-000010_AddMultiTenantSchoolsAndSchoolId.php untuk eksekusi penuh per tabel.

COMMIT;
