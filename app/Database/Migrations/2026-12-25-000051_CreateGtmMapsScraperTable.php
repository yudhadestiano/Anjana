<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGtmMapsScraperTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('gtm_maps_leads')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'source_provider' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'google_places',
                ],
                'place_id' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 160,
                    'null'       => true,
                ],
                'search_query' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                    'default'    => '',
                ],
                'nama_sekolah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                ],
                'jenjang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'SMA',
                ],
                'status_sekolah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'Swasta',
                ],
                'kota' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'default'    => '',
                ],
                'alamat' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'telepon_raw' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'default'    => '',
                ],
                'telepon_norm' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => '',
                ],
                'phone_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'none',
                ],
                'website' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                ],
                'maps_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 300,
                    'null'       => true,
                ],
                'rating' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '3,2',
                    'null'       => true,
                ],
                'review_count' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
                'skor' => [
                    'type'       => 'INT',
                    'constraint' => 5,
                    'default'    => 0,
                ],
                'prioritas' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 16,
                    'default'    => 'LOW',
                ],
                'score_breakdown' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'crm_lead_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'prospect_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'auto_saved' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'created_by_gtm_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('place_id');
            $this->forge->addKey('telepon_norm');
            $this->forge->addKey('crm_lead_id');
            $this->forge->addKey(['skor', 'created_at']);
            $this->forge->createTable('gtm_maps_leads', true);
        }

        if ($this->db->tableExists('platform_settings')) {
            $now = date('Y-m-d H:i:s');
            $defaultRules = json_encode([
                'weight_swasta'          => 20,
                'weight_negeri'          => 5,
                'weight_jenjang_utama'   => 15,
                'weight_jenjang_lain'    => 10,
                'weight_mobile_wa'       => 25,
                'weight_landline'        => 15,
                'weight_website'         => 10,
                'weight_rating_high'     => 10,
                'rating_threshold'       => 4.0,
                'weight_reviews_high'    => 10,
                'reviews_threshold'      => 20,
                'weight_keyword_bonus'   => 10,
                'target_keywords'        => 'islam,terpadu,kristen,katolik,boarding,internasional,yayasan,smk,unggulan',
                'threshold_high'         => 75,
                'threshold_medium'       => 50,
                'min_score_auto_save'    => 50,
                'require_phone_autosave' => 1,
                'mobile_only_autosave'   => 0,
                'autosave_to_crm'        => 1,
                'autosave_to_prospect'   => 1,
            ], JSON_UNESCAPED_UNICODE);

            $defaults = [
                'gtm_maps_provider'        => 'google_places',
                'gtm_maps_google_api_key'  => '',
                'gtm_maps_serper_api_key'  => '',
                'gtm_maps_scoring_rules'   => (string) $defaultRules,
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
    }

    public function down()
    {
        if ($this->db->tableExists('gtm_maps_leads')) {
            $this->forge->dropTable('gtm_maps_leads', true);
        }

        if ($this->db->tableExists('platform_settings')) {
            $this->db->table('platform_settings')
                ->like('setting_key', 'gtm_maps_', 'after')
                ->delete();
        }
    }
}
