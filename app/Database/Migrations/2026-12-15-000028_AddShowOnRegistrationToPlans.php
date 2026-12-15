<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddShowOnRegistrationToPlans extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('plans') && ! $this->db->fieldExists('show_on_registration', 'plans')) {
            $this->forge->addColumn('plans', [
                'show_on_registration' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                    'after'      => 'is_public',
                ],
            ]);

            // Paket yang nonaktif atau paket Demo awal disembunyikan dari form registrasi (tetap bisa dicentang di /platform/plans)
            $this->db->query(
                "UPDATE `plans` SET `show_on_registration` = 0 WHERE `is_active` = 0 OR LOWER(`name`) LIKE '%demo%' OR LOWER(`code`) = 'demo'"
            );
        }
    }

    public function down()
    {
        if ($this->db->tableExists('plans') && $this->db->fieldExists('show_on_registration', 'plans')) {
            $this->forge->dropColumn('plans', 'show_on_registration');
        }
    }
}
