-- Fase 7: Kolom Wording Halaman Login Dinamis pada profil_sekolah
ALTER TABLE `profil_sekolah`
    ADD COLUMN `login_judul_hero` VARCHAR(120) NULL AFTER `logo`,
    ADD COLUMN `login_deskripsi_hero` TEXT NULL AFTER `login_judul_hero`,
    ADD COLUMN `login_footer` VARCHAR(150) NULL AFTER `login_deskripsi_hero`,
    ADD COLUMN `login_judul_form` VARCHAR(100) NULL AFTER `login_footer`,
    ADD COLUMN `login_subjudul_form` VARCHAR(220) NULL AFTER `login_judul_form`,
    ADD COLUMN `login_teks_tombol` VARCHAR(50) NULL AFTER `login_subjudul_form`,
    ADD COLUMN `login_catatan_bantuan` VARCHAR(220) NULL AFTER `login_teks_tombol`;
