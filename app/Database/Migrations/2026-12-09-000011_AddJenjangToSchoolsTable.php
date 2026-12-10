<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddJenjangToSchoolsTable extends Migration
{
    public function up()
    {
        $field = [
            'jenjang' => [
                'type'       => 'ENUM',
                'constraint' => ['TK', 'SD', 'SMP', 'SMA', 'SMK', 'Lainnya'],
                'default'    => 'SMA',
                'after'      => 'nama_sekolah',
            ],
        ];

        $this->forge->addColumn('schools', $field);
        $this->forge->addColumn('profil_sekolah', $field);
    }

    public function down()
    {
        $this->forge->dropColumn('profil_sekolah', 'jenjang');
        $this->forge->dropColumn('schools', 'jenjang');
    }
}
