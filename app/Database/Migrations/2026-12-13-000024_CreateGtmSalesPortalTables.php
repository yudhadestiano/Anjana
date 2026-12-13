<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateGtmSalesPortalTables extends Migration
{
    public function up()
    {
        // 1. Akun Khusus Tim GTM / Sales Anjana (terisolasi dari users sekolah & platform_users)
        if (! $this->db->tableExists('gtm_users')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'username' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 60,
                ],
                'nama' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                ],
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'password_hash' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'role' => [
                    'type'       => 'ENUM',
                    'constraint' => ['sales', 'gtm_lead'],
                    'default'    => 'sales',
                ],
                'is_active' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                ],
                'last_login' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('username', 'uq_gtm_users_username');
            $this->forge->createTable('gtm_users', true);
        }

        // 2. CRM Prospek Sekolah Khusus Tim Sales GTM
        if (! $this->db->tableExists('gtm_leads')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'npsn' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 24,
                    'null'       => true,
                ],
                'nama_sekolah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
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
                'provinsi' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'kota' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'kecamatan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'alamat' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'jumlah_siswa' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'nama_kontak' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'jabatan' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                ],
                'persona' => [
                    'type'       => 'ENUM',
                    'constraint' => ['YAYASAN', 'KEPALA_SEKOLAH', 'KEUANGAN_ADMIN', 'UMUM'],
                    'default'    => 'UMUM',
                ],
                'telepon_wa' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 40,
                    'null'       => true,
                ],
                'email' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                ],
                'catatan_pain' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'skor' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 15,
                ],
                'prioritas' => [
                    'type'       => 'ENUM',
                    'constraint' => ['HIGH', 'MEDIUM', 'LOW'],
                    'default'    => 'LOW',
                ],
                'pipeline_stage' => [
                    'type'       => 'ENUM',
                    'constraint' => [
                        'BELUM_DIHUBUNGI',
                        'DIHUBUNGI',
                        'FOLLOW_UP_3',
                        'DEMO_15_MENIT',
                        'TRIAL_AKTIF',
                        'PRO_CLOSED',
                        'TIDAK_TERTARIK',
                    ],
                    'default' => 'BELUM_DIHUBUNGI',
                ],
                'assigned_gtm_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'last_contacted_at' => ['type' => 'DATETIME', 'null' => true],
                'next_follow_up_at' => ['type' => 'DATE', 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('npsn', 'uq_gtm_leads_npsn');
            $this->forge->addKey(['prioritas', 'pipeline_stage'], false, false, 'idx_gtm_leads_prio_stage');
            $this->forge->addKey(['kota', 'jenjang'], false, false, 'idx_gtm_leads_kota_jenjang');
            $this->forge->createTable('gtm_leads', true);
        }

        // 3. Log Aktivitas Outreach / Follow-up Tim Sales
        if (! $this->db->tableExists('gtm_lead_logs')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'lead_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'gtm_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'channel' => [
                    'type'       => 'ENUM',
                    'constraint' => ['WA', 'EMAIL', 'TELEPON', 'DEMO', 'CATATAN'],
                    'default'    => 'CATATAN',
                ],
                'note'       => ['type' => 'TEXT'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('lead_id', false, false, 'idx_gtm_logs_lead');
            $this->forge->addForeignKey('lead_id', 'gtm_leads', 'id', 'CASCADE', 'CASCADE', 'fk_gtm_logs_lead');
            $this->forge->createTable('gtm_lead_logs', true);
        }

        // Seed akun awal GTM Sales Team
        $now = date('Y-m-d H:i:s');
        if ($this->db->table('gtm_users')->where('username', 'sales1')->countAllResults() === 0) {
            $this->db->table('gtm_users')->insert([
                'username'      => 'sales1',
                'nama'          => 'Tim Sales Anjana 1',
                'email'         => 'sales1@anjana.sch.id',
                'password_hash' => password_hash('Sales123!', PASSWORD_DEFAULT),
                'role'          => 'sales',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if ($this->db->table('gtm_users')->where('username', 'gtm_lead')->countAllResults() === 0) {
            $this->db->table('gtm_users')->insert([
                'username'      => 'gtm_lead',
                'nama'          => 'Lead GTM Anjana',
                'email'         => 'gtm@anjana.sch.id',
                'password_hash' => password_hash('GtmLead123!', PASSWORD_DEFAULT),
                'role'          => 'gtm_lead',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        // Seed 3 contoh prospek awal jika tabel masih kosong
        if ($this->db->table('gtm_leads')->countAllResults() === 0) {
            $salesId = (int) ($this->db->table('gtm_users')->where('username', 'sales1')->get()->getRowArray()['id'] ?? 1);
            $this->db->table('gtm_leads')->insertBatch([
                [
                    'npsn'                 => '20238020',
                    'nama_sekolah'         => 'SMAS ISLAM PB SOEDIRMAN 2 BEKASI',
                    'jenjang'              => 'SMA',
                    'status_sekolah'       => 'Swasta',
                    'provinsi'             => 'Prov. Jawa Barat',
                    'kota'                 => 'Kab. Bekasi',
                    'kecamatan'            => 'Kec. Taruma Jaya',
                    'alamat'               => 'JL. ENAU RAYA PERUMAHAN PURI HARAPAN',
                    'jumlah_siswa'         => 520,
                    'nama_kontak'          => 'Ibu Siti Rahmawati',
                    'jabatan'              => 'Bendahara / Keuangan',
                    'persona'              => 'KEUANGAN_ADMIN',
                    'telepon_wa'           => '6281234567890',
                    'email'                => 'keuangan@pbsoedirman2.sch.id',
                    'catatan_pain'         => 'Rekap tagihan SPP dan laporan bulanan yayasan masih manual di Excel',
                    'skor'                 => 100,
                    'prioritas'            => 'HIGH',
                    'pipeline_stage'       => 'BELUM_DIHUBUNGI',
                    'assigned_gtm_user_id' => $salesId,
                    'last_contacted_at'    => null,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ],
                [
                    'npsn'                 => '20218476',
                    'nama_sekolah'         => 'SMKS TEKNOLOGI ASSALAM BEKASI',
                    'jenjang'              => 'SMK',
                    'status_sekolah'       => 'Swasta',
                    'provinsi'             => 'Prov. Jawa Barat',
                    'kota'                 => 'Kab. Bekasi',
                    'kecamatan'            => 'Kec. Cikarang Utara',
                    'alamat'               => 'JL. INDUSTRI NO. 32 CIKARANG BEKASI',
                    'jumlah_siswa'         => 380,
                    'nama_kontak'          => 'Bpk. Ahmad Fauzi',
                    'jabatan'              => 'Kepala Sekolah',
                    'persona'              => 'KEPALA_SEKOLAH',
                    'telepon_wa'           => '6281398765432',
                    'email'                => 'kepsek@smkassalam.sch.id',
                    'catatan_pain'         => 'Ingin operasional PPDB dan laporan harian lebih tertib dalam 1 sistem',
                    'skor'                 => 100,
                    'prioritas'            => 'HIGH',
                    'pipeline_stage'       => 'DIHUBUNGI',
                    'assigned_gtm_user_id' => $salesId,
                    'last_contacted_at'    => $now,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ],
                [
                    'npsn'                 => '20237907',
                    'nama_sekolah'         => 'SMP ABDI NEGARA BEKASI',
                    'jenjang'              => 'SMP',
                    'status_sekolah'       => 'Swasta',
                    'provinsi'             => 'Prov. Jawa Barat',
                    'kota'                 => 'Kab. Bekasi',
                    'kecamatan'            => 'Kec. Tambun Selatan',
                    'alamat'               => 'Jl. Raya Pondok Timur Indah Blok B No. 1',
                    'jumlah_siswa'         => 240,
                    'nama_kontak'          => 'Pengurus Yayasan',
                    'jabatan'              => 'Pengurus Yayasan',
                    'persona'              => 'YAYASAN',
                    'telepon_wa'           => '',
                    'email'                => 'yayasan@abdinegara.sch.id',
                    'catatan_pain'         => 'Membutuhkan transparansi pemasukan SPP dan tunggakan untuk yayasan',
                    'skor'                 => 100,
                    'prioritas'            => 'HIGH',
                    'pipeline_stage'       => 'DEMO_15_MENIT',
                    'assigned_gtm_user_id' => $salesId,
                    'last_contacted_at'    => null,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ],
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('gtm_lead_logs', true);
        $this->forge->dropTable('gtm_leads', true);
        $this->forge->dropTable('gtm_users', true);
    }
}
