<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTelegramAlertSettingsAndTracking extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('platform_settings')) {
            $now      = date('Y-m-d H:i:s');
            $defaults = [
                'telegram_notify_payment'   => '1',
                'telegram_notify_rescue'    => '1',
                'telegram_last_digest_date' => '',
            ];

            foreach ($defaults as $key => $value) {
                $exists = $this->db->table('platform_settings')
                    ->where('setting_key', $key)
                    ->countAllResults();

                if ($exists === 0) {
                    $this->db->table('platform_settings')->insert([
                        'setting_key'   => $key,
                        'setting_value' => $value,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }

        if ($this->db->tableExists('schools') && ! $this->db->fieldExists('rescue_notified_at', 'schools')) {
            $this->forge->addColumn('schools', [
                'rescue_notified_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'verification_token_expires_at',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('schools') && $this->db->fieldExists('rescue_notified_at', 'schools')) {
            $this->forge->dropColumn('schools', 'rescue_notified_at');
        }

        if ($this->db->tableExists('platform_settings')) {
            $this->db->table('platform_settings')
                ->whereIn('setting_key', ['telegram_notify_payment', 'telegram_notify_rescue', 'telegram_last_digest_date'])
                ->delete();
        }
    }
}
