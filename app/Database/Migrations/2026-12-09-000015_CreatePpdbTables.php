<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePpdbTables extends Migration
{
    public function up()
    {
        $tableAttrs = ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'];

        // 1. Master Orang Tua / Wali terikat ke tenant sekolah (parents)
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'hubungan'   => ['type' => 'ENUM', 'constraint' => ['Ayah', 'Ibu', 'Wali'], 'default' => 'Ayah'],
            'no_hp'      => ['type' => 'VARCHAR', 'constraint' => 25],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'pekerjaan'  => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'alamat'     => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['school_id', 'no_hp'], false, false, 'idx_parents_school_hp');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'RESTRICT', 'fk_parents_school');
        $this->forge->createTable('parents', true, $tableAttrs);

        // Tambah relasi nullable parent_id ke tabel siswa
        if (! $this->db->fieldExists('parent_id', 'siswa')) {
            $this->forge->addColumn('siswa', [
                'parent_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'user_id',
                ],
            ]);
            $this->db->query('ALTER TABLE siswa ADD INDEX idx_siswa_parent (school_id, parent_id)');
            $this->db->query('ALTER TABLE siswa ADD CONSTRAINT fk_siswa_parent FOREIGN KEY (parent_id) REFERENCES parents(id) ON UPDATE CASCADE ON DELETE SET NULL');
        }

        // 2. Periode / Gelombang Pendaftaran PPDB per sekolah
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'tahun_ajaran_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'nama_periode'      => ['type' => 'VARCHAR', 'constraint' => 120],
            'jalur'             => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Reguler'],
            'tanggal_mulai'     => ['type' => 'DATE'],
            'tanggal_selesai'   => ['type' => 'DATE'],
            'kuota'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 100],
            'biaya_pendaftaran' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0.00],
            'is_aktif'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'keterangan'        => ['type' => 'TEXT', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['school_id', 'is_aktif'], false, false, 'idx_ppdb_periods_school');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'RESTRICT', 'fk_ppdb_period_school');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'SET NULL', 'fk_ppdb_period_ta');
        $this->forge->createTable('ppdb_periods', true, $tableAttrs);

        // 3. Data Pendaftar PPDB per sekolah
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'period_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kode_pendaftaran'   => ['type' => 'VARCHAR', 'constraint' => 40],
            'access_token'       => ['type' => 'VARCHAR', 'constraint' => 64],
            'nama_lengkap'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'nik'                => ['type' => 'VARCHAR', 'constraint' => 25, 'null' => true],
            'nisn'               => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'jenis_kelamin'      => ['type' => 'ENUM', 'constraint' => ['L', 'P']],
            'tempat_lahir'       => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'tanggal_lahir'      => ['type' => 'DATE'],
            'agama'              => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'asal_sekolah'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'alamat'             => ['type' => 'TEXT', 'null' => true],
            'nilai_rata_rapor'   => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'nama_ortu'          => ['type' => 'VARCHAR', 'constraint' => 120],
            'hubungan_ortu'      => ['type' => 'ENUM', 'constraint' => ['Ayah', 'Ibu', 'Wali'], 'default' => 'Ayah'],
            'no_hp_ortu'         => ['type' => 'VARCHAR', 'constraint' => 25],
            'email_ortu'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'pekerjaan_ortu'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'status'             => ['type' => 'ENUM', 'constraint' => ['draft', 'submitted', 'under_review', 'accepted', 'rejected', 're_registration'], 'default' => 'draft'],
            'catatan_panitia'    => ['type' => 'TEXT', 'null' => true],
            'submitted_at'       => ['type' => 'DATETIME', 'null' => true],
            'reviewed_at'        => ['type' => 'DATETIME', 'null' => true],
            'converted_siswa_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'converted_at'       => ['type' => 'DATETIME', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['school_id', 'kode_pendaftaran'], 'uq_ppdb_school_kode');
        $this->forge->addKey(['school_id', 'status'], false, false, 'idx_ppdb_app_status');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'RESTRICT', 'fk_ppdb_app_school');
        $this->forge->addForeignKey('period_id', 'ppdb_periods', 'id', 'CASCADE', 'RESTRICT', 'fk_ppdb_app_period');
        $this->forge->addForeignKey('converted_siswa_id', 'siswa', 'id', 'CASCADE', 'SET NULL', 'fk_ppdb_app_siswa');
        $this->forge->createTable('ppdb_applicants', true, $tableAttrs);

        // 4. Berkas / Dokumen Pendaftar PPDB
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'applicant_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'jenis_dokumen'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'nama_file_asli'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'file_path'           => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime_type'           => ['type' => 'VARCHAR', 'constraint' => 80],
            'file_size'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status_verifikasi'   => ['type' => 'ENUM', 'constraint' => ['pending', 'verified', 'rejected'], 'default' => 'pending'],
            'catatan_verifikasi'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'verified_by_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'verified_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['school_id', 'applicant_id'], false, false, 'idx_ppdb_doc_school_app');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'RESTRICT', 'fk_ppdb_doc_school');
        $this->forge->addForeignKey('applicant_id', 'ppdb_applicants', 'id', 'CASCADE', 'CASCADE', 'fk_ppdb_doc_app');
        $this->forge->addForeignKey('verified_by_user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_ppdb_doc_verifier');
        $this->forge->createTable('ppdb_documents', true, $tableAttrs);

        // 5. Log Riwayat Status Seleksi PPDB
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'school_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'applicant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'status_dari'   => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'status_ke'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'catatan'       => ['type' => 'TEXT', 'null' => true],
            'actor_type'    => ['type' => 'ENUM', 'constraint' => ['applicant', 'admin', 'system'], 'default' => 'system'],
            'actor_user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'actor_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['school_id', 'applicant_id'], false, false, 'idx_ppdb_log_school_app');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'RESTRICT', 'fk_ppdb_log_school');
        $this->forge->addForeignKey('applicant_id', 'ppdb_applicants', 'id', 'CASCADE', 'CASCADE', 'fk_ppdb_log_app');
        $this->forge->addForeignKey('actor_user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_ppdb_log_user');
        $this->forge->createTable('ppdb_status_logs', true, $tableAttrs);

        // Seed 1 periode PPDB awal untuk sekolah aktif yang belum memiliki periode PPDB
        $now     = date('Y-m-d H:i:s');
        $schools = $this->db->table('schools')->select('id, nama_sekolah')->get()->getResultArray();
        foreach ($schools as $sc) {
            $sid    = (int) $sc['id'];
            $exists = $this->db->table('ppdb_periods')->where('school_id', $sid)->countAllResults();
            if ($exists > 0) {
                continue;
            }
            $ta = $this->db->table('tahun_ajaran')
                ->where('school_id', $sid)
                ->where('is_aktif', 1)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            $this->db->table('ppdb_periods')->insert([
                'school_id'         => $sid,
                'tahun_ajaran_id'   => $ta ? (int) $ta['id'] : null,
                'nama_periode'      => 'PPDB Gelombang 1 (' . date('Y') . '/' . (date('Y') + 1) . ')',
                'jalur'             => 'Reguler',
                'tanggal_mulai'     => date('Y-01-01'),
                'tanggal_selesai'   => date('Y-12-31'),
                'kuota'             => 120,
                'biaya_pendaftaran' => 150000.00,
                'is_aktif'          => 1,
                'keterangan'        => 'Penerimaan Peserta Didik Baru Jalur Reguler ' . (string) ($sc['nama_sekolah'] ?? ''),
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('ppdb_status_logs', true);
        $this->forge->dropTable('ppdb_documents', true);
        $this->forge->dropTable('ppdb_applicants', true);
        $this->forge->dropTable('ppdb_periods', true);

        if ($this->db->fieldExists('parent_id', 'siswa')) {
            try {
                $this->db->query('ALTER TABLE siswa DROP FOREIGN KEY fk_siswa_parent');
            } catch (\Throwable $e) {
            }
            try {
                $this->db->query('ALTER TABLE siswa DROP INDEX idx_siswa_parent');
            } catch (\Throwable $e) {
            }
            $this->forge->dropColumn('siswa', 'parent_id');
        }

        $this->forge->dropTable('parents', true);
    }
}
