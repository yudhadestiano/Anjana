<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddStudentLeaveAndDisciplineTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('presensi_siswa_izin')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 10,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'tahun_ajaran_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'siswa_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'submitted_by_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'submitted_role' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'wali_murid',
                ],
                'jenis' => [
                    'type'       => 'ENUM',
                    'constraint' => ['izin', 'sakit'],
                    'default'    => 'izin',
                ],
                'tanggal_mulai' => [
                    'type' => 'DATE',
                ],
                'tanggal_selesai' => [
                    'type' => 'DATE',
                ],
                'alasan' => [
                    'type' => 'TEXT',
                ],
                'lampiran_path' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'lampiran_nama_asli' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'null'       => true,
                ],
                'status' => [
                    'type'       => 'ENUM',
                    'constraint' => ['pending', 'approved', 'rejected'],
                    'default'    => 'pending',
                ],
                'reviewed_by_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'reviewed_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'catatan_reviewer' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'status', 'id']);
            $this->forge->addKey(['school_id', 'siswa_id']);
            $this->forge->createTable('presensi_siswa_izin', true);
        }

        if (! $this->db->tableExists('kesiswaan_kategori')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 10,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'jenis' => [
                    'type'       => 'ENUM',
                    'constraint' => ['pelanggaran', 'prestasi'],
                    'default'    => 'pelanggaran',
                ],
                'nama_kategori' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 140,
                ],
                'poin' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'default'    => 5,
                ],
                'is_aktif' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'jenis', 'is_aktif']);
            $this->forge->createTable('kesiswaan_kategori', true);
        }

        if (! $this->db->tableExists('kesiswaan_catatan')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 10,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'tahun_ajaran_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'siswa_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'kategori_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'jenis' => [
                    'type'       => 'ENUM',
                    'constraint' => ['pelanggaran', 'prestasi'],
                    'default'    => 'pelanggaran',
                ],
                'judul' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 160,
                ],
                'poin' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'default'    => 5,
                ],
                'tanggal' => [
                    'type' => 'DATE',
                ],
                'keterangan' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'tindak_lanjut' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'dicatat_oleh_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'dicatat_oleh_nama' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['school_id', 'siswa_id', 'jenis']);
            $this->forge->addKey(['school_id', 'tanggal']);
            $this->forge->createTable('kesiswaan_catatan', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('kesiswaan_catatan', true);
        $this->forge->dropTable('kesiswaan_kategori', true);
        $this->forge->dropTable('presensi_siswa_izin', true);
    }
}
