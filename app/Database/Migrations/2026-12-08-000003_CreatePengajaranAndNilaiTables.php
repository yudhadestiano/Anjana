<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePengajaranAndNilaiTables extends Migration
{
    public function up()
    {
        // 1. Tabel pengajaran (penugasan guru mapel per kelas & tahun ajaran)
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tahun_ajaran_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kelas_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'mapel_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'guru_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tahun_ajaran_id', 'kelas_id', 'mapel_id'], 'uq_pengajaran_ta_kelas_mapel');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_pengajaran_ta');
        $this->forge->addForeignKey('kelas_id', 'kelas', 'id', 'CASCADE', 'RESTRICT', 'fk_pengajaran_kelas');
        $this->forge->addForeignKey('mapel_id', 'mata_pelajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_pengajaran_mapel');
        $this->forge->addForeignKey('guru_id', 'guru', 'id', 'CASCADE', 'RESTRICT', 'fk_pengajaran_guru');
        $this->forge->createTable('pengajaran', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        // 2. Tabel nilai_siswa
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tahun_ajaran_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'kelas_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'mapel_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'siswa_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'guru_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'nilai_tugas'     => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'nilai_uts'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'nilai_uas'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'nilai_akhir'     => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
            'predikat'        => ['type' => 'VARCHAR', 'constraint' => 2, 'null' => true],
            'catatan'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['siswa_id', 'mapel_id', 'tahun_ajaran_id'], 'uq_nilai_siswa_mapel_ta');
        $this->forge->addForeignKey('tahun_ajaran_id', 'tahun_ajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_nilai_ta');
        $this->forge->addForeignKey('kelas_id', 'kelas', 'id', 'CASCADE', 'RESTRICT', 'fk_nilai_kelas');
        $this->forge->addForeignKey('mapel_id', 'mata_pelajaran', 'id', 'CASCADE', 'RESTRICT', 'fk_nilai_mapel');
        $this->forge->addForeignKey('siswa_id', 'siswa', 'id', 'CASCADE', 'RESTRICT', 'fk_nilai_siswa');
        $this->forge->addForeignKey('guru_id', 'guru', 'id', 'CASCADE', 'SET NULL', 'fk_nilai_guru');
        $this->forge->createTable('nilai_siswa', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down()
    {
        $this->forge->dropTable('nilai_siswa', true);
        $this->forge->dropTable('pengajaran', true);
    }
}
