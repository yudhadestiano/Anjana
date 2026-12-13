<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGtmVideoProjectsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('gtm_video_projects')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 200,
                ],
                'topic' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'target_persona' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'UMUM',
                ],
                'jenjang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'SEMUA',
                ],
                'platform' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                    'default'    => 'Reels / TikTok / Shorts',
                ],
                'duration_target' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'default'    => '45-60 detik',
                ],
                'status' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'ide',
                ],
                'idea_brief' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'script_direction' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'narration_text' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'voiceover_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => true,
                ],
                'video_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => true,
                ],
                'editor_notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'publisher_checklist' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'publish_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 500,
                    'null'       => true,
                ],
                'publisher_notes' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'published_at' => ['type' => 'DATETIME', 'null' => true],
                'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('status', false, false, 'idx_gtm_video_status');
            $this->forge->addKey('created_at', false, false, 'idx_gtm_video_created');
            $this->forge->createTable('gtm_video_projects', true);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('gtm_video_projects')) {
            $this->forge->dropTable('gtm_video_projects', true);
        }
    }
}
