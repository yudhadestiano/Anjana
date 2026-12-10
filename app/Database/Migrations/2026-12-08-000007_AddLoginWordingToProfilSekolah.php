<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLoginWordingToProfilSekolah extends Migration
{
    public function up()
    {
        $fields = [
            'login_judul_hero' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
                'after'      => 'logo',
            ],
            'login_deskripsi_hero' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'login_judul_hero',
            ],
            'login_footer' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
                'after'      => 'login_deskripsi_hero',
            ],
            'login_judul_form' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
                'after'      => 'login_footer',
            ],
            'login_subjudul_form' => [
                'type'       => 'VARCHAR',
                'constraint' => 220,
                'null'       => true,
                'after'      => 'login_judul_form',
            ],
            'login_teks_tombol' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
                'after'      => 'login_subjudul_form',
            ],
            'login_catatan_bantuan' => [
                'type'       => 'VARCHAR',
                'constraint' => 220,
                'null'       => true,
                'after'      => 'login_teks_tombol',
            ],
        ];

        $this->forge->addColumn('profil_sekolah', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('profil_sekolah', [
            'login_judul_hero',
            'login_deskripsi_hero',
            'login_footer',
            'login_judul_form',
            'login_subjudul_form',
            'login_teks_tombol',
            'login_catatan_bantuan',
        ]);
    }
}
