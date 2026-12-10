<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddKkmTtdGuruAndCapSekolah extends Migration
{
    public function up()
    {
        $this->forge->addColumn('mata_pelajaran', [
            'kkm' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 75,
                'after'      => 'nama_mapel',
            ],
        ]);

        $this->forge->addColumn('guru', [
            'ttd_digital' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'cv_file',
            ],
        ]);

        $this->forge->addColumn('profil_sekolah', [
            'cap_sekolah' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'logo',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('profil_sekolah', 'cap_sekolah');
        $this->forge->dropColumn('guru', 'ttd_digital');
        $this->forge->dropColumn('mata_pelajaran', 'kkm');
    }
}
