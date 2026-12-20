<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RefineSaasPlansAndPricing extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('plans')) {
            return;
        }

        $allOn = (string) json_encode([
            'ppdb'         => true,
            'finance'      => true,
            'presensi_gps' => true,
            'rapor_pdf'    => true,
            'ekspor_penuh' => true,
            'portal_wali'  => true,
        ], JSON_UNESCAPED_SLASHES);

        $demoFlags = (string) json_encode([
            'ppdb'         => true,
            'finance'      => true,
            'presensi_gps' => true,
            'rapor_pdf'    => true,
            'ekspor_penuh' => false,
            'portal_wali'  => true,
        ], JSON_UNESCAPED_SLASHES);

        $now = date('Y-m-d H:i:s');

        $catalog = [
            'trial' => [
                'name'                 => 'Demo Sandbox',
                'badge_label'          => 'Simulasi Gratis',
                'tagline'              => 'Jelajahi dashboard Admin, Guru, Finance & Siswa dengan data contoh siap pakai.',
                'description'          => 'Sesi simulasi langsung tanpa registrasi sekolah untuk kepala sekolah, yayasan, dan operator.',
                'price_monthly'        => 0.00,
                'price_yearly'         => 0.00,
                'trial_days'           => 365,
                'max_students'         => null,
                'max_teachers'         => null,
                'cta_label'            => 'Masuk Demo Sandbox',
                'cta_url'              => 'masuk',
                'sort_order'           => 1,
                'is_active'            => 1,
                'is_public'            => 1,
                'show_on_registration' => 0,
                'is_archived'          => 0,
                'feature_flags'        => $demoFlags,
                'features_text'        => implode("\n", [
                    'Akses tur interaktif Admin, Guru & Siswa',
                    'Contoh data rapor, jadwal & tagihan SPP',
                    'Simulasi cetak Rapor KKTP & Kartu QR',
                    'Tanpa komitmen & tanpa kartu kredit',
                ]),
            ],
            'starter' => [
                'name'                 => 'Trial 14 Hari',
                'badge_label'          => 'Uji Coba 14 Hari',
                'tagline'              => 'Uji input data asli sekolah Anda selama 14 hari penuh sebelum berlangganan.',
                'description'          => 'Lingkungan sekolah aktif terisolasi selama 14 hari lengkap dengan impor Excel siswa & guru.',
                'price_monthly'        => 0.00,
                'price_yearly'         => 0.00,
                'trial_days'           => 14,
                'max_students'         => 200,
                'max_teachers'         => 30,
                'cta_label'            => 'Mulai Trial 14 Hari',
                'cta_url'              => null,
                'sort_order'           => 2,
                'is_active'            => 1,
                'is_public'            => 1,
                'show_on_registration' => 1,
                'is_archived'          => 0,
                'feature_flags'        => $allOn,
                'features_text'        => implode("\n", [
                    'Semua modul inti aktif penuh 14 hari',
                    'Maksimal 200 Siswa & 30 Guru Aktif',
                    'Impor Excel/CSV Data Siswa & Guru',
                    'PPDB Online, Tagihan SPP & Jurnal Kas',
                    'Rapor Kurikulum Merdeka (KKTP) A4 PDF',
                ]),
            ],
            'hemat' => [
                'name'                 => 'Sekolah Hemat',
                'badge_label'          => 'Paling Populer',
                'tagline'              => 'Paket Rp 50rb/bln paling pas untuk SD/MI, SMP/MTs, & sekolah swasta berkembang.',
                'description'          => 'Paket utama siap pakai dengan biaya operasional efisien, QRIS statis sekolah, & ekspor Dapodik.',
                'price_monthly'        => 50000.00,
                'price_yearly'         => 500000.00,
                'trial_days'           => 14,
                'max_students'         => 250,
                'max_teachers'         => 25,
                'cta_label'            => 'Pilih Paket Rp 50rb',
                'cta_url'              => null,
                'sort_order'           => 3,
                'is_active'            => 1,
                'is_public'            => 1,
                'show_on_registration' => 1,
                'is_archived'          => 0,
                'feature_flags'        => $allOn,
                'features_text'        => implode("\n", [
                    'Semua modul inti: Akademik, Jadwal & PPDB',
                    'Maksimal 250 Siswa & 25 Guru Aktif',
                    'SPP QRIS Statis + Upload Bukti & Tagih WA',
                    'Presensi Siswa QR Kamera & Kartu Pelajar',
                    'Jurnal Mengajar Guru & Pengumuman Sekolah',
                    'Rapor KKTP A4, Ekspor Dapodik & PWA Sekolah',
                ]),
            ],
            'pro' => [
                'name'                 => 'Pro Unlimited',
                'badge_label'          => 'Tanpa Batas Kuota',
                'tagline'              => 'Untuk SMA/SMK, sekolah besar, atau unit yayasan dengan jumlah siswa & guru tanpa batas.',
                'description'          => 'Kapasitas rombel besar, audit trail lengkap, backup UU PDP, dan portal wali murid mandiri.',
                'price_monthly'        => 99000.00,
                'price_yearly'         => 990000.00,
                'trial_days'           => 14,
                'max_students'         => null,
                'max_teachers'         => null,
                'cta_label'            => 'Pilih Paket Pro',
                'cta_url'              => null,
                'sort_order'           => 4,
                'is_active'            => 1,
                'is_public'            => 1,
                'show_on_registration' => 1,
                'is_archived'          => 0,
                'feature_flags'        => $allOn,
                'features_text'        => implode("\n", [
                    'Semua fitur Paket Sekolah Hemat',
                    'Siswa & Guru Unlimited (Tanpa Batas Kuota)',
                    'Manajemen Multi-Kelas & Rombel Besar',
                    'Portal Wali Murid & Unduh Rapor Mandiri',
                    'Audit Trail Penuh & Backup Data UU PDP',
                    'Prioritas Pendampingan Migrasi Excel',
                ]),
            ],
        ];

        foreach ($catalog as $code => $payload) {
            $exists = $this->db->table('plans')->where('code', $code)->countAllResults() > 0;
            $payload['updated_at'] = $now;
            if ($exists) {
                $this->db->table('plans')->where('code', $code)->update($payload);
            } else {
                $payload['code']       = $code;
                $payload['created_at'] = $now;
                $this->db->table('plans')->insert($payload);
            }
        }
    }

    public function down()
    {
        // Data-only catalog refinement; no destructive rollback needed.
    }
}
