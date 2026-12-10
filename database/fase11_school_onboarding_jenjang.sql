-- Fase 11 (Tahap 2 Multi-Tenant): Kolom Jenjang Pendidikan pada schools & profil_sekolah
ALTER TABLE `schools`
    ADD COLUMN `jenjang` ENUM('TK', 'SD', 'SMP', 'SMA', 'SMK', 'Lainnya') NOT NULL DEFAULT 'SMA' AFTER `nama_sekolah`;

ALTER TABLE `profil_sekolah`
    ADD COLUMN `jenjang` ENUM('TK', 'SD', 'SMP', 'SMA', 'SMK', 'Lainnya') NOT NULL DEFAULT 'SMA' AFTER `nama_sekolah`;
