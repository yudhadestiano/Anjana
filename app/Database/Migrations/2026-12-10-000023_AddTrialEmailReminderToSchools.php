<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTrialEmailReminderToSchools extends Migration
{
    public function up()
    {
        $fields = [];

        if (! $this->db->fieldExists('trial_ends_at', 'schools')) {
            $fields['trial_ends_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'current_period_end',
            ];
        }

        if (! $this->db->fieldExists('email_reminder_stage', 'schools')) {
            $fields['email_reminder_stage'] = [
                'type'       => 'ENUM',
                'constraint' => ['none', 'welcome', 'day_7', 'h_minus_3', 'h_minus_1', 'expired'],
                'default'    => 'none',
                'after'      => 'trial_ends_at',
            ];
        }

        if (! $this->db->fieldExists('last_reminder_sent_at', 'schools')) {
            $fields['last_reminder_sent_at'] = [
                'type'  => 'DATETIME',
                'null'  => true,
                'after' => 'email_reminder_stage',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn('schools', $fields);
        }

        // Pastikan trial_ends_at tersinkron dari current_period_end untuk tenant trial eksisting
        $this->db->query(
            "UPDATE `schools`
             SET `trial_ends_at` = `current_period_end`
             WHERE `subscription_status` = 'trial'
               AND `trial_ends_at` IS NULL
               AND `current_period_end` IS NOT NULL"
        );
    }

    public function down()
    {
        $dropCols = [];
        foreach (['last_reminder_sent_at', 'email_reminder_stage', 'trial_ends_at'] as $col) {
            if ($this->db->fieldExists($col, 'schools')) {
                $dropCols[] = $col;
            }
        }

        if ($dropCols !== []) {
            $this->forge->dropColumn('schools', $dropCols);
        }
    }
}
