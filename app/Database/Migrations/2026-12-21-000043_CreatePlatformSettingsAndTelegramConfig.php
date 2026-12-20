<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePlatformSettingsAndTelegramConfig extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('platform_settings')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 10,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'setting_key' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                ],
                'setting_value' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('setting_key');
            $this->forge->createTable('platform_settings', true);
        }

        $now      = date('Y-m-d H:i:s');
        $defaults = [
            'telegram_enabled'            => '1',
            'telegram_bot_token'          => '',
            'telegram_chat_id'            => '',
            'telegram_notify_register'    => '1',
            'telegram_notify_verify'      => '1',
            'telegram_notify_demo_login'  => '1',
            'telegram_notify_trial_login' => '1',
            'telegram_last_status'        => '',
            'telegram_last_at'            => '',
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

    public function down()
    {
        if ($this->db->tableExists('platform_settings')) {
            $this->forge->dropTable('platform_settings', true);
        }
    }
}
