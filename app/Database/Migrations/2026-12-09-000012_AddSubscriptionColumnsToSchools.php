<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSubscriptionColumnsToSchools extends Migration
{
    public function up()
    {
        $fields = [
            'plan' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'default'    => 'trial',
                'after'      => 'paket_langganan',
            ],
            'subscription_status' => [
                'type'       => 'ENUM',
                'constraint' => ['trial', 'active', 'past_due', 'expired'],
                'default'    => 'trial',
                'after'      => 'plan',
            ],
            'current_period_end' => [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'subscription_status',
            ],
            'subscription_notes' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'current_period_end',
            ],
        ];

        $this->forge->addColumn('schools', $fields);

        // Sinkronisasi paket lama -> plan & backfill status langganan awal
        $this->db->query("UPDATE `schools` SET `plan` = COALESCE(NULLIF(`paket_langganan`, ''), 'trial')");
        $this->db->query("UPDATE `schools` SET `subscription_status` = 'active', `current_period_end` = DATE_ADD(NOW(), INTERVAL 365 DAY) WHERE `status` = 'aktif'");
        $this->db->query("UPDATE `schools` SET `subscription_status` = 'trial', `current_period_end` = DATE_ADD(NOW(), INTERVAL 14 DAY) WHERE `status` = 'trial'");
        $this->db->query("UPDATE `schools` SET `plan` = 'enterprise', `paket_langganan` = 'enterprise', `subscription_status` = 'active', `current_period_end` = '2027-12-31 23:59:59' WHERE `id` = 1");
    }

    public function down()
    {
        $this->forge->dropColumn('schools', [
            'subscription_notes',
            'current_period_end',
            'subscription_status',
            'plan',
        ]);
    }
}
