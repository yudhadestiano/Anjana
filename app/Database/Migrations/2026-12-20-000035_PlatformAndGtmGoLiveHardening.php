<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class PlatformAndGtmGoLiveHardening extends Migration
{
    public function up()
    {
        // 1. Audit Trail Platform Owner Anjana
        if (! $this->db->tableExists('platform_audit_logs')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'BIGINT',
                    'constraint'     => 20,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'platform_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'actor_username' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 80,
                ],
                'action' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                ],
                'target_type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                ],
                'target_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'summary' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'details_json' => [
                    'type' => 'LONGTEXT',
                    'null' => true,
                ],
                'ip_address' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 45,
                    'null'       => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['target_type', 'target_id'], false, false, 'idx_plat_audit_target');
            $this->forge->addKey('created_at', false, false, 'idx_plat_audit_created');
            $this->forge->createTable('platform_audit_logs', true);
        }

        // 2. Kolom rejection_reason pada subscription_orders
        if ($this->db->tableExists('subscription_orders') && ! $this->db->fieldExists('rejection_reason', 'subscription_orders')) {
            $this->forge->addColumn('subscription_orders', [
                'rejection_reason' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'notes',
                ],
            ]);
        }

        // 3. Kolom is_archived pada plans
        if ($this->db->tableExists('plans') && ! $this->db->fieldExists('is_archived', 'plans')) {
            $this->forge->addColumn('plans', [
                'is_archived' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                    'after'      => 'show_on_registration',
                ],
            ]);
        }

        // 4. Relasi & Dedup GTM Leads <-> Prospek <-> Schools
        if ($this->db->tableExists('gtm_leads') && ! $this->db->fieldExists('school_id', 'gtm_leads')) {
            $this->forge->addColumn('gtm_leads', [
                'school_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'assigned_gtm_user_id',
                ],
            ]);
        }

        if ($this->db->tableExists('gtm_prospects')) {
            $addCols = [];
            if (! $this->db->fieldExists('npsn', 'gtm_prospects')) {
                $addCols['npsn'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'after'      => 'id',
                ];
            }
            if (! $this->db->fieldExists('school_id', 'gtm_prospects')) {
                $addCols['school_id'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'assigned_gtm_user_id',
                ];
            }
            if (! $this->db->fieldExists('gtm_lead_id', 'gtm_prospects')) {
                $addCols['gtm_lead_id'] = [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'school_id',
                ];
            }
            if ($addCols !== []) {
                $this->forge->addColumn('gtm_prospects', $addCols);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('platform_audit_logs', true);

        if ($this->db->tableExists('subscription_orders') && $this->db->fieldExists('rejection_reason', 'subscription_orders')) {
            $this->forge->dropColumn('subscription_orders', 'rejection_reason');
        }
        if ($this->db->tableExists('plans') && $this->db->fieldExists('is_archived', 'plans')) {
            $this->forge->dropColumn('plans', 'is_archived');
        }
        if ($this->db->tableExists('gtm_leads') && $this->db->fieldExists('school_id', 'gtm_leads')) {
            $this->forge->dropColumn('gtm_leads', 'school_id');
        }
        if ($this->db->tableExists('gtm_prospects')) {
            foreach (['gtm_lead_id', 'school_id', 'npsn'] as $col) {
                if ($this->db->fieldExists($col, 'gtm_prospects')) {
                    $this->forge->dropColumn('gtm_prospects', $col);
                }
            }
        }
    }
}
