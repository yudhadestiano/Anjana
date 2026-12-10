<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJadwalPelajaranTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'pengajaran_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'hari'          => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'comment' => '1=Senin..5=Jumat'],
            'jam_mulai'     => ['type' => 'TIME'],
            'jam_selesai'   => ['type' => 'TIME'],
            'ruangan'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'catatan'       => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['pengajaran_id', 'hari', 'jam_mulai'], false, false, 'idx_jadwal_pengajaran_hari');
        $this->forge->addKey(['hari', 'jam_mulai'], false, false, 'idx_jadwal_hari_jam');
        $this->forge->addForeignKey('pengajaran_id', 'pengajaran', 'id', 'CASCADE', 'CASCADE', 'fk_jadwal_pengajaran');
        $this->forge->createTable('jadwal_pelajaran', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('jadwal_pelajaran', true);
    }
}
