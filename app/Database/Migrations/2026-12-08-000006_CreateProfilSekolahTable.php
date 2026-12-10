<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProfilSekolahTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'nama_sekolah'   => ['type' => 'VARCHAR', 'constraint' => 150],
            'alamat_sekolah' => ['type' => 'TEXT', 'null' => true],
            'no_telp'        => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email_sekolah'  => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'logo'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('profil_sekolah', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('profil_sekolah', true);
    }
}
