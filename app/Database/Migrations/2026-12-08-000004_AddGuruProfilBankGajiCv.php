<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddGuruProfilBankGajiCv extends Migration
{
    public function up()
    {
        $this->forge->addColumn('guru', [
            'alamat' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'no_hp',
            ],
            'foto' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'alamat',
            ],
            'nama_bank' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
                'null'       => true,
                'after'      => 'foto',
            ],
            'no_rekening' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'after'      => 'nama_bank',
            ],
            'gaji_pokok' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'null'       => true,
                'after'      => 'no_rekening',
            ],
            'pendidikan_terakhir' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'gaji_pokok',
            ],
            'ringkasan_cv' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'pendidikan_terakhir',
            ],
            'cv_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'ringkasan_cv',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('guru', [
            'alamat',
            'foto',
            'nama_bank',
            'no_rekening',
            'gaji_pokok',
            'pendidikan_terakhir',
            'ringkasan_cv',
            'cv_file',
        ]);
    }
}
