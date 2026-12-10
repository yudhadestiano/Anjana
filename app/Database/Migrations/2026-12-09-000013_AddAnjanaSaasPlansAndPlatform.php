<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAnjanaSaasPlansAndPlatform extends Migration
{
    public function up()
    {
        // 1. Master Paket Langganan Anjana (Adjustable)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'tagline' => [
                'type'       => 'VARCHAR',
                'constraint' => 160,
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'price_monthly' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
            'price_yearly' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
            'trial_days' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 14,
            ],
            'max_students' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'max_teachers' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'features_text' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'badge_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 1,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'is_public' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code', 'uq_plans_code');
        $this->forge->createTable('plans', true);

        // 2. Riwayat Pilihan / Permintaan Paket Sekolah (Tanpa Payment Gateway Dulu)
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'school_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'order_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'plan_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'billing_cycle' => [
                'type'       => 'ENUM',
                'constraint' => ['monthly', 'yearly'],
                'default'    => 'monthly',
            ],
            'amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['trial_active', 'pending', 'approved', 'rejected', 'cancelled'],
                'default'    => 'pending',
            ],
            'notes' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'reviewed_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'reviewed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_code', 'uq_sub_orders_code');
        $this->forge->addKey('school_id', false, false, 'idx_sub_orders_school');
        $this->forge->addForeignKey('school_id', 'schools', 'id', 'CASCADE', 'CASCADE', 'fk_sub_orders_school');
        $this->forge->createTable('subscription_orders', true);

        // 3. Akun Platform Owner / Super Admin Anjana (Terisolasi dari users sekolah)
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
        $this->forge->addUniqueKey('username', 'uq_platform_users_username');
        $this->forge->createTable('platform_users', true);

        // Seed 4 Master Paket Bawaan yang bisa diubah kapan saja lewat /platform/plans
        $now = date('Y-m-d H:i:s');
        $this->db->table('plans')->insertBatch([
            [
                'code'          => 'trial',
                'name'          => 'Trial Gratis',
                'tagline'       => 'Uji coba penuh seluruh modul sekolah tanpa kartu kredit',
                'description'   => 'Cocok untuk tim sekolah mengevaluasi alur akademik, SPP Finance, gaji guru, jadwal, hingga rapor digital sebelum berlangganan.',
                'price_monthly' => 0,
                'price_yearly'  => 0,
                'trial_days'    => 14,
                'max_students'  => 50,
                'max_teachers'  => 15,
                'features_text' => "Akses Penuh 4 Portal (Admin, Finance, Guru, Siswa)\nMaksimal 50 Siswa & 15 Guru\nPortal Login Sekolah Kustom (/s/kode)\nRapor KKM, TTD Digital Guru & Cap PNG\nMasa Uji Coba 14 Hari",
                'badge_label'   => 'Gratis 14 Hari',
                'sort_order'    => 1,
                'is_active'     => 1,
                'is_public'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'code'          => 'starter',
                'name'          => 'Starter',
                'tagline'       => 'Untuk SD, SMP, atau sekolah rintisan yang mulai terintegrasi',
                'description'   => 'Digitalisasi penuh data siswa, guru, jadwal pelajaran Senin–Jumat, nilai KKM, dan pencatatan tagihan SPP.',
                'price_monthly' => 299000,
                'price_yearly'  => 2990000,
                'trial_days'    => 14,
                'max_students'  => 200,
                'max_teachers'  => 30,
                'features_text' => "Semua Fitur Paket Trial\nMaksimal 200 Siswa & 30 Guru\nManajemen SPP, Uang Masuk & Arus Kas Finance\nJadwal Mengajar & Anti-Bentrok Ruangan\nDukungan Onboarding & Import Awal",
                'badge_label'   => null,
                'sort_order'    => 2,
                'is_active'     => 1,
                'is_public'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'code'          => 'pro',
                'name'          => 'Pro',
                'tagline'       => 'Pilihan favorit SMA/SMK aktif dengan operasional akademik & keuangan lengkap',
                'description'   => 'Kapasitas besar untuk sekolah berkembang dengan penggajian guru, OPEX/CAPEX, rapor digital ber-TTD & cap PNG, serta kustomisasi penuh halaman login.',
                'price_monthly' => 599000,
                'price_yearly'  => 5990000,
                'trial_days'    => 14,
                'max_students'  => 750,
                'max_teachers'  => 80,
                'features_text' => "Semua Fitur Paket Starter\nMaksimal 750 Siswa & 80 Guru\nPenggajian Guru, Rekening Bank & OPEX/CAPEX\nBranding Logo, Favicon & Wording Login Penuh\nPrioritas Bantuan Teknis Jam Kerja",
                'badge_label'   => 'Paling Populer',
                'sort_order'    => 3,
                'is_active'     => 1,
                'is_public'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
            [
                'code'          => 'enterprise',
                'name'          => 'Enterprise',
                'tagline'       => 'Skala besar, yayasan, atau sekolah unggulan tanpa batas kuota',
                'description'   => 'Kapasitas siswa dan guru tanpa batas, pendampingan migrasi data, dan kesiapan integrasi lanjutan untuk institusi pendidikan besar.',
                'price_monthly' => 1299000,
                'price_yearly'  => 12990000,
                'trial_days'    => 14,
                'max_students'  => null,
                'max_teachers'  => null,
                'features_text' => "Semua Fitur Paket Pro\nSiswa & Guru Unlimited (Tanpa Batas Kuota)\nDukungan Migrasi Data & Pelatihan Tim\nSLA Layanan Prioritas Tinggi\nSiap Subdomain Khusus Sekolah",
                'badge_label'   => 'Unlimited',
                'sort_order'    => 4,
                'is_active'     => 1,
                'is_public'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ],
        ]);

        // Seed Akun Owner Platform Anjana awal
        $this->db->table('platform_users')->insert([
            'username'      => 'owner_anjana',
            'nama'          => 'Platform Owner Anjana',
            'email'         => 'owner@anjana.sch.id',
            'password_hash' => password_hash('AnjanaOwner123!', PASSWORD_DEFAULT),
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('platform_users', true);
        $this->forge->dropTable('subscription_orders', true);
        $this->forge->dropTable('plans', true);
    }
}
