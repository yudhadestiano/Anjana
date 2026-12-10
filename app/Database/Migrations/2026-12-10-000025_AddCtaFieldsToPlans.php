<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCtaFieldsToPlans extends Migration
{
    public function up()
    {
        $fields = [];

        if (! $this->db->fieldExists('cta_label', 'plans')) {
            $fields['cta_label'] = [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
                'after'      => 'badge_label',
            ];
        }

        if (! $this->db->fieldExists('cta_url', 'plans')) {
            $fields['cta_url'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'badge_label',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('plans', $fields);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('cta_label', 'plans')) {
            $this->forge->dropColumn('plans', 'cta_label');
        }
        if ($this->db->fieldExists('cta_url', 'plans')) {
            $this->forge->dropColumn('plans', 'cta_url');
        }
    }
}
