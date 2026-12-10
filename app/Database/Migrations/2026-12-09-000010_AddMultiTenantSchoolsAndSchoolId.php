<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMultiTenantSchoolsAndSchoolId extends Migration
{
    /** @var list<string> */
    private array $tenantTables = [
        'users',
        'tahun_ajaran',
        'guru',
        'kelas',
        'mata_pelajaran',
        'siswa',
        'penempatan_kelas',
        'tarif_pembayaran',
        'tagihan_siswa',
        'pembayaran_transaksi',
        'pengajaran',
        'nilai_siswa',
        'penggajian_guru',
        'pengeluaran_sekolah',
        'jadwal_pelajaran',
        'profil_sekolah',
    ];

    public function up()
    {
        // 1. Buat tabel induk tenant: schools
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'slug'                  => ['type' => 'VARCHAR', 'constraint' => 60],
            'kode_sekolah'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'nama_sekolah'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'alamat_sekolah'        => ['type' => 'TEXT', 'null' => true],
            'no_telp'               => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email_sekolah'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'logo'                  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'cap_sekolah'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'login_judul_hero'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'login_deskripsi_hero'  => ['type' => 'TEXT', 'null' => true],
            'login_footer'          => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'login_judul_form'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'login_subjudul_form'   => ['type' => 'VARCHAR', 'constraint' => 220, 'null' => true],
            'login_teks_tombol'     => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'login_catatan_bantuan' => ['type' => 'VARCHAR', 'constraint' => 220, 'null' => true],
            'status'                => ['type' => 'ENUM', 'constraint' => ['aktif', 'suspended', 'trial'], 'default' => 'aktif'],
            'paket_langganan'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'standard'],
            'created_at'            => ['type' => 'DATETIME', 'null' => true],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug', 'uq_schools_slug');
        $this->forge->addUniqueKey('kode_sekolah', 'uq_schools_kode');
        $this->forge->createTable('schools', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);

        // 2. Migrasi data profil_sekolah lama (jika ada) ke Default School id = 1
        $now    = date('Y-m-d H:i:s');
        $legacy = $this->db->table('profil_sekolah')->where('id', 1)->get()->getRowArray();

        if ($this->db->table('schools')->where('id', 1)->countAllResults() === 0) {
            $this->db->table('schools')->insert([
                'id'                    => 1,
                'slug'                  => 'default',
                'kode_sekolah'          => 'SCH-001',
                'nama_sekolah'          => $legacy['nama_sekolah'] ?? 'SMA Negeri Nusantara',
                'alamat_sekolah'        => $legacy['alamat_sekolah'] ?? null,
                'no_telp'               => $legacy['no_telp'] ?? null,
                'email_sekolah'         => $legacy['email_sekolah'] ?? null,
                'logo'                  => $legacy['logo'] ?? null,
                'cap_sekolah'           => $legacy['cap_sekolah'] ?? null,
                'login_judul_hero'      => $legacy['login_judul_hero'] ?? 'Halo, Selamat Datang!',
                'login_deskripsi_hero'  => $legacy['login_deskripsi_hero'] ?? null,
                'login_footer'          => $legacy['login_footer'] ?? null,
                'login_judul_form'      => $legacy['login_judul_form'] ?? null,
                'login_subjudul_form'   => $legacy['login_subjudul_form'] ?? null,
                'login_teks_tombol'     => $legacy['login_teks_tombol'] ?? null,
                'login_catatan_bantuan' => $legacy['login_catatan_bantuan'] ?? null,
                'status'                => 'aktif',
                'paket_langganan'       => 'enterprise',
                'created_at'            => $now,
                'updated_at'            => $legacy['updated_at'] ?? $now,
            ]);
        }

        // 3. Perluas ENUM users.role agar mendukung super_admin SaaS
        $this->db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('super_admin', 'admin', 'guru', 'siswa', 'finance') NOT NULL");

        // 4. Tambah kolom school_id (awalnya NULL), backfill ke Default School id = 1, lalu kunci NOT NULL + FK
        foreach ($this->tenantTables as $table) {
            $this->db->query("ALTER TABLE `{$table}` ADD COLUMN `school_id` INT(11) UNSIGNED NULL AFTER `id`");
            $this->db->query("UPDATE `{$table}` SET `school_id` = 1 WHERE `school_id` IS NULL");

            if ($table !== 'users') {
                $this->db->query("ALTER TABLE `{$table}` MODIFY COLUMN `school_id` INT(11) UNSIGNED NOT NULL");
            }

            $this->db->query("ALTER TABLE `{$table}` ADD INDEX `idx_{$table}_school` (`school_id`)");
            $this->db->query(
                "ALTER TABLE `{$table}` ADD CONSTRAINT `fk_{$table}_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE"
            );
        }

        // 5. Tambahkan index pendukung FK sebelum mengubah unique key menjadi komposit per school_id
        $this->db->query('ALTER TABLE `kelas` ADD INDEX `idx_kelas_ta` (`tahun_ajaran_id`)');
        $this->db->query('ALTER TABLE `penempatan_kelas` ADD INDEX `idx_penempatan_siswa` (`siswa_id`)');
        $this->db->query('ALTER TABLE `pengajaran` ADD INDEX `idx_pengajaran_ta` (`tahun_ajaran_id`)');
        $this->db->query('ALTER TABLE `nilai_siswa` ADD INDEX `idx_nilai_siswa` (`siswa_id`)');
        $this->db->query('ALTER TABLE `tagihan_siswa` ADD INDEX `idx_tagihan_siswa` (`siswa_id`)');

        // 6. Perbarui seluruh Unique Index agar terisolasi per school_id
        $uniqueUpdates = [
            ['users', 'uq_users_username', 'uq_users_school_username', '(`school_id`, `username`)'],
            ['tahun_ajaran', 'uq_tahun_ajaran_nama_semester', 'uq_ta_school_nama_semester', '(`school_id`, `nama`, `semester`)'],
            ['guru', 'uq_guru_nip', 'uq_guru_school_nip', '(`school_id`, `nip`)'],
            ['kelas', 'uq_kelas_ta_nama', 'uq_kelas_school_ta_nama', '(`school_id`, `tahun_ajaran_id`, `nama_kelas`)'],
            ['mata_pelajaran', 'uq_mapel_kode', 'uq_mapel_school_kode', '(`school_id`, `kode_mapel`)'],
            ['siswa', 'uq_siswa_nis', 'uq_siswa_school_nis', '(`school_id`, `nis`)'],
            ['siswa', 'uq_siswa_nisn', 'uq_siswa_school_nisn', '(`school_id`, `nisn`)'],
            ['penempatan_kelas', 'uq_penempatan_siswa_ta', 'uq_penempatan_school_siswa_ta', '(`school_id`, `siswa_id`, `tahun_ajaran_id`)'],
            ['pengajaran', 'uq_pengajaran_ta_kelas_mapel', 'uq_pengajaran_school_ta_kls_mpl', '(`school_id`, `tahun_ajaran_id`, `kelas_id`, `mapel_id`)'],
            ['nilai_siswa', 'uq_nilai_siswa_mapel_ta', 'uq_nilai_school_siswa_mpl_ta', '(`school_id`, `siswa_id`, `mapel_id`, `tahun_ajaran_id`)'],
            ['tagihan_siswa', 'uq_tagihan_siswa_periode', 'uq_tagihan_school_siswa_periode', '(`school_id`, `siswa_id`, `tahun_ajaran_id`, `jenis`, `bulan`, `tahun`)'],
            ['pembayaran_transaksi', 'uq_transaksi_kode', 'uq_trx_school_kode', '(`school_id`, `kode_transaksi`)'],
            ['penggajian_guru', 'uq_gaji_kode_slip', 'uq_gaji_school_kode_slip', '(`school_id`, `kode_slip`)'],
            ['pengeluaran_sekolah', 'uq_pengeluaran_kode', 'uq_pengeluaran_school_kode', '(`school_id`, `kode_pengeluaran`)'],
        ];

        foreach ($uniqueUpdates as [$table, $oldIdx, $newIdx, $cols]) {
            $this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$oldIdx}`, ADD UNIQUE INDEX `{$newIdx}` {$cols}");
        }

        // Index performa jadwal per school
        $this->db->query('ALTER TABLE `jadwal_pelajaran` ADD INDEX `idx_jadwal_school_hari_jam` (`school_id`, `hari`, `jam_mulai`)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `jadwal_pelajaran` DROP INDEX `idx_jadwal_school_hari_jam`');

        $uniqueReverts = [
            ['users', 'uq_users_school_username', 'uq_users_username', '(`username`)'],
            ['tahun_ajaran', 'uq_ta_school_nama_semester', 'uq_tahun_ajaran_nama_semester', '(`nama`, `semester`)'],
            ['guru', 'uq_guru_school_nip', 'uq_guru_nip', '(`nip`)'],
            ['kelas', 'uq_kelas_school_ta_nama', 'uq_kelas_ta_nama', '(`tahun_ajaran_id`, `nama_kelas`)'],
            ['mata_pelajaran', 'uq_mapel_school_kode', 'uq_mapel_kode', '(`kode_mapel`)'],
            ['siswa', 'uq_siswa_school_nis', 'uq_siswa_nis', '(`nis`)'],
            ['siswa', 'uq_siswa_school_nisn', 'uq_siswa_nisn', '(`nisn`)'],
            ['penempatan_kelas', 'uq_penempatan_school_siswa_ta', 'uq_penempatan_siswa_ta', '(`siswa_id`, `tahun_ajaran_id`)'],
            ['pengajaran', 'uq_pengajaran_school_ta_kls_mpl', 'uq_pengajaran_ta_kelas_mapel', '(`tahun_ajaran_id`, `kelas_id`, `mapel_id`)'],
            ['nilai_siswa', 'uq_nilai_school_siswa_mpl_ta', 'uq_nilai_siswa_mapel_ta', '(`siswa_id`, `mapel_id`, `tahun_ajaran_id`)'],
            ['tagihan_siswa', 'uq_tagihan_school_siswa_periode', 'uq_tagihan_siswa_periode', '(`siswa_id`, `tahun_ajaran_id`, `jenis`, `bulan`, `tahun`)'],
            ['pembayaran_transaksi', 'uq_trx_school_kode', 'uq_transaksi_kode', '(`kode_transaksi`)'],
            ['penggajian_guru', 'uq_gaji_school_kode_slip', 'uq_gaji_kode_slip', '(`kode_slip`)'],
            ['pengeluaran_sekolah', 'uq_pengeluaran_school_kode', 'uq_pengeluaran_kode', '(`kode_pengeluaran`)'],
        ];

        foreach ($uniqueReverts as [$table, $newIdx, $oldIdx, $cols]) {
            $this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$newIdx}`, ADD UNIQUE INDEX `{$oldIdx}` {$cols}");
        }

        $this->db->query('ALTER TABLE `kelas` DROP INDEX `idx_kelas_ta`');
        $this->db->query('ALTER TABLE `penempatan_kelas` DROP INDEX `idx_penempatan_siswa`');
        $this->db->query('ALTER TABLE `pengajaran` DROP INDEX `idx_pengajaran_ta`');
        $this->db->query('ALTER TABLE `nilai_siswa` DROP INDEX `idx_nilai_siswa`');
        $this->db->query('ALTER TABLE `tagihan_siswa` DROP INDEX `idx_tagihan_siswa`');

        foreach (array_reverse($this->tenantTables) as $table) {
            $this->db->query("ALTER TABLE `{$table}` DROP FOREIGN KEY `fk_{$table}_school`");
            $this->db->query("ALTER TABLE `{$table}` DROP INDEX `idx_{$table}_school`");
            $this->db->query("ALTER TABLE `{$table}` DROP COLUMN `school_id`");
        }

        $this->db->query("DELETE FROM `users` WHERE `role` = 'super_admin'");
        $this->db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'guru', 'siswa', 'finance') NOT NULL");

        $this->forge->dropTable('schools', true);
    }
}
