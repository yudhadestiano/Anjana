<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductTourAndSchoolThemeColor extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('users') && ! $this->db->fieldExists('has_completed_tour', 'users')) {
            $this->forge->addColumn('users', [
                'has_completed_tour' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'null'       => false,
                    'after'      => 'is_active',
                ],
            ]);
        }

        if ($this->db->tableExists('schools') && ! $this->db->fieldExists('warna_tema', 'schools')) {
            $this->forge->addColumn('schools', [
                'warna_tema' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 7,
                    'default'    => '#19377D',
                    'null'       => true,
                    'after'      => 'cap_sekolah',
                ],
            ]);
        }

        if ($this->db->tableExists('profil_sekolah') && ! $this->db->fieldExists('warna_tema', 'profil_sekolah')) {
            $this->forge->addColumn('profil_sekolah', [
                'warna_tema' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 7,
                    'default'    => '#19377D',
                    'null'       => true,
                    'after'      => 'cap_sekolah',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('users') && $this->db->fieldExists('has_completed_tour', 'users')) {
            $this->forge->dropColumn('users', 'has_completed_tour');
        }
        if ($this->db->tableExists('schools') && $this->db->fieldExists('warna_tema', 'schools')) {
            $this->forge->dropColumn('schools', 'warna_tema');
        }
        if ($this->db->tableExists('profil_sekolah') && $this->db->fieldExists('warna_tema', 'profil_sekolah')) {
            $this->forge->dropColumn('profil_sekolah', 'warna_tema');
        }
    }
}
