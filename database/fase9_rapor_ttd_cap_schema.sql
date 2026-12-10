-- Fase 9: Master KKM Mata Pelajaran, TTD Digital Guru & Cap Sekolah PNG
ALTER TABLE `mata_pelajaran`
    ADD COLUMN `kkm` TINYINT(3) UNSIGNED NOT NULL DEFAULT 75 AFTER `nama_mapel`;

ALTER TABLE `guru`
    ADD COLUMN `ttd_digital` VARCHAR(255) NULL AFTER `cv_file`;

ALTER TABLE `profil_sekolah`
    ADD COLUMN `cap_sekolah` VARCHAR(255) NULL AFTER `logo`;
