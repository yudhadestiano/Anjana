<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGtmProspectsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('gtm_prospects')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'nama_sekolah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                ],
                'jenjang' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                    'default'    => 'SMA',
                ],
                'status_sekolah' => [
                    'type'       => 'ENUM',
                    'constraint' => ['Swasta', 'Negeri'],
                    'default'    => 'Swasta',
                ],
                'kota_kecamatan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 150,
                    'null'       => true,
                ],
                'nama_kontak' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'jabatan_kontak' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'no_wa' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                ],
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'skor_segmen' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'skor_kontak' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'skor_kebutuhan' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'skor_akses' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'skor_total' => [
                    'type'       => 'TINYINT',
                    'constraint' => 3,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'prioritas_level' => [
                    'type'       => 'ENUM',
                    'constraint' => ['PRIORITAS_1', 'PRIORITAS_2', 'PRIORITAS_3'],
                    'default'    => 'PRIORITAS_3',
                ],
                'sudut_pesan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'default'    => 'Trial 14 Hari & Migrasi Data',
                ],
                'status_prospek' => [
                    'type'       => 'ENUM',
                    'constraint' => ['baru', 'dihubungi', 'trial_aktif', 'konversi_pro', 'tunda'],
                    'default'    => 'baru',
                ],
                'catatan_follow_up' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'assigned_gtm_user_id' => [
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
            $this->forge->addKey(['skor_total', 'updated_at'], false, false, 'idx_gtm_prospects_queue');
            $this->forge->addKey('prioritas_level', false, false, 'idx_gtm_prospects_priority');
            $this->forge->addKey('status_prospek', false, false, 'idx_gtm_prospects_status');
            $this->forge->createTable('gtm_prospects', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('gtm_prospects', true);
    }
}
