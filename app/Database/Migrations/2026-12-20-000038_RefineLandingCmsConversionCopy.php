<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RefineLandingCmsConversionCopy extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        if ($this->db->tableExists('cms_sections')) {
            $updates = [
                'header_footer' => [
                    'meta_description' => 'Anjana — Sistem Manajemen Sekolah All-in-One: PPDB Online, SPP QRIS 0% Fee, Presensi QR, Jurnal Guru & Rapor KKTP A4. Mulai Rp 50rb/bln.',
                    'footer_about'     => 'Platform manajemen sekolah terpadu untuk Kepala Sekolah, Admin, Bendahara, Guru, Siswa, dan Wali Murid dengan isolasi data penuh per sekolah.',
                ],
                'topbar' => [
                    'cta_text' => 'Coba Gratis 14 Hari',
                    'cta_url'  => 'daftar-sekolah?plan=starter',
                ],
                'hero' => [
                    'heading_prefix'     => 'Stop Rekap Excel &',
                    'heading_highlight'  => 'Tunggakan SPP.',
                    'heading_suffix'     => 'Sekolah Rapi dalam 15 Menit.',
                    'subtitle'           => 'Kelola PPDB Online, Tagihan SPP QRIS (0% fee), Presensi QR Siswa, Jurnal Mengajar Guru, hingga Cetak Rapor Kurikulum Merdeka (KKTP) A4. Impor data lama dari Excel sekali klik.',
                    'cta_primary_text'   => 'Coba Gratis 14 Hari',
                    'cta_primary_url'    => 'daftar-sekolah?plan=starter',
                    'cta_secondary_text' => 'Lihat Paket Rp 50rb/bln',
                    'cta_secondary_url'  => '#harga',
                ],
                'keunggulan' => [
                    'eyebrow'            => 'Mengapa Kepala Sekolah Memilih Anjana',
                    'title'              => 'Satu Portal Sekolah Resmi,',
                    'title_highlight'    => 'Tanpa Biaya Tersembunyi',
                    'description'        => 'Berikan wajah digital profesional dengan nama, logo, cap resmi PNG, serta QRIS statis milik sekolah Anda sendiri. Data siswa, keuangan, dan rapor terisolasi aman tanpa tercampur sekolah lain dan bebas biaya admin per siswa.',
                    'cta_text'           => 'Aktifkan Trial 14 Hari',
                    'cta_url'            => 'daftar-sekolah?plan=starter',
                    'portal_title'       => 'Sekolah Anda Sudah Terdaftar? Masuk',
                    'portal_highlight'   => 'Sekarang!',
                    'portal_placeholder' => 'Cari nama sekolah Anda (contoh: SD Pelita Hati)',
                    'portal_alt_text'    => 'Atau Daftar Trial 14 Hari →',
                    'portal_btn_text'    => 'Masuk Portal Sekolah',
                    'why_title'          => 'Keuangan SPP Transparan',
                    'why_highlight'      => '& Akademik Siap Akreditasi',
                    'why_paragraph_1'    => 'Pisahkan hak akses Admin, Bendahara, Guru, Siswa, dan Wali Murid. Siswa & wali melihat tagihan SPP, membayar lewat QRIS atau transfer sekolah, mengunggah bukti bayar, lalu Bendahara cukup verifikasi atau tagih via WhatsApp 1-klik — 0% potongan gateway.',
                    'why_paragraph_2'    => 'Guru menginput nilai formatif, sumatif, serta deskripsi capaian KKTP dan tanda tangan digital yang otomatis tersemat pada Rapor PDF A4 lengkap dengan cap sekolah PNG dan ekspor siap Dapodik.',
                    'why_cta_text'       => 'Bandingkan Paket Mulai Rp 50rb',
                    'why_cta_url'        => '#harga',
                ],
                'fitur' => [
                    'eyebrow' => 'Fitur Unggulan Sekolah',
                    'title'   => 'Semua Kebutuhan Operasional Sekolah Indonesia dalam Satu Portal Rp 50rb/Bln',
                ],
                'alur' => [
                    'title'           => 'Tiga Langkah Cepat',
                    'title_highlight' => 'Sekolah Langsung Jalan Hari Ini',
                ],
                'harga' => [
                    'eyebrow'           => 'Paket & Harga Transparan',
                    'title'             => 'Investasi Flat per Sekolah — Tanpa Biaya per Siswa',
                    'subtitle'          => 'Daftar sekarang langsung aktif Trial 14 Hari penuh tanpa kartu kredit. Tanpa potongan biaya admin QRIS maupun API WhatsApp.',
                    'monthly_label'     => 'Tagihan Bulanan',
                    'yearly_label'      => 'Tagihan Tahunan',
                    'cta_trial_label'   => 'Mulai Trial 14 Hari',
                    'cta_paid_template' => 'Coba Gratis {trial_days} Hari',
                ],
            ];

            foreach ($updates as $sectionKey => $patch) {
                $row = $this->db->table('cms_sections')->where('section_key', $sectionKey)->get()->getRowArray();
                if (! $row) {
                    continue;
                }
                $current = json_decode((string) ($row['content_json'] ?? '{}'), true);
                if (! is_array($current)) {
                    $current = [];
                }
                $merged = array_merge($current, $patch);
                $this->db->table('cms_sections')->where('id', (int) $row['id'])->update([
                    'content_json' => json_encode($merged, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'updated_at'   => $now,
                ]);
            }
        }

        if ($this->db->tableExists('cms_items')) {
            $replaceGroup = function (string $sectionKey, array $rows) use ($now): void {
                $this->db->table('cms_items')->where('section_key', $sectionKey)->delete();
                foreach ($rows as $idx => $item) {
                    $this->db->table('cms_items')->insert([
                        'section_key' => $sectionKey,
                        'title'       => $item['title'],
                        'subtitle'    => $item['subtitle'] ?? null,
                        'description' => $item['description'] ?? null,
                        'icon_class'  => $item['icon_class'] ?? null,
                        'link_label'  => $item['link_label'] ?? null,
                        'link_url'    => $item['link_url'] ?? null,
                        'sort_order'  => $idx + 1,
                        'is_active'   => 1,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
            };

            $replaceGroup('keunggulan_points', [
                ['title' => 'PPDB Online Tanpa Login'],
                ['title' => 'SPP QRIS 0% Fee & Tagih WA'],
                ['title' => 'Presensi QR Tanpa Mesin'],
                ['title' => 'Rapor KKTP A4 & Dapodik'],
            ]);

            $replaceGroup('stats_counters', [
                ['title' => 'Hari Trial Gratis Penuh', 'subtitle' => '14'],
                ['title' => 'Ribu / Bulan Flat per Sekolah', 'subtitle' => '50'],
                ['title' => 'Menit Impor Excel Siswa & Guru', 'subtitle' => '5'],
                ['title' => '% Privasi Data Sekolah (UU PDP)', 'subtitle' => '100'],
            ]);

            $replaceGroup('fitur_cards', [
                [
                    'title'       => 'PPDB Online & Konversi NIS',
                    'description' => 'Calon siswa mendaftar dan mengecek status kelulusan lewat kode unik tanpa login; pendaftar diterima otomatis menjadi siswa aktif ber-NIS.',
                    'icon_class'  => 'flaticon-bullhorn',
                    'link_label'  => 'Mulai Trial 14 Hari',
                    'link_url'    => 'daftar-sekolah?plan=starter',
                ],
                [
                    'title'       => 'SPP QRIS 0% Fee & Tagih WA',
                    'description' => 'Tampilkan QRIS statis dan rekening sekolah, terima upload bukti transfer wali murid, serta kirim pengingat WhatsApp 1-klik tanpa biaya API.',
                    'icon_class'  => 'flaticon-keyword-1',
                    'link_label'  => 'Pilih Paket Rp 50rb',
                    'link_url'    => 'daftar-sekolah?plan=hemat',
                ],
                [
                    'title'       => 'Presensi QR & Kartu Pelajar',
                    'description' => 'Cetak kartu pelajar ber-QR otomatis per sekolah dan catat kehadiran harian siswa lewat kamera HP/laptop tanpa beli mesin fingerprint.',
                    'icon_class'  => 'flaticon-competition',
                    'link_label'  => 'Pilih Paket Rp 50rb',
                    'link_url'    => 'daftar-sekolah?plan=hemat',
                ],
                [
                    'title'       => 'Rapor KKTP A4 & TTD Digital',
                    'description' => 'Input nilai formatif, sumatif, dan proyek Kurikulum Merdeka lalu cetak Rapor PDF A4 lengkap dengan cap sekolah PNG dan tanda tangan digital guru.',
                    'icon_class'  => 'flaticon-ppc',
                    'link_label'  => 'Mulai Trial 14 Hari',
                    'link_url'    => 'daftar-sekolah?plan=starter',
                ],
                [
                    'title'       => 'Jurnal Guru & Jadwal Anti-Bentrok',
                    'description' => 'Susun jadwal Senin–Jumat anti-bentrok kelas/ruangan, pantau jurnal mengajar harian guru, dan terbitkan pengumuman resmi ke tiap portal.',
                    'icon_class'  => 'flaticon-marketing',
                    'link_label'  => 'Bandingkan Paket',
                    'link_url'    => '#harga',
                ],
                [
                    'title'       => 'PWA Sekolah & Ekspor Dapodik',
                    'description' => 'Pasang portal berlogo sekolah langsung di HP Guru, Siswa & Wali seperti aplikasi mobile, lengkap dengan backup data format Dapodik & UU PDP.',
                    'icon_class'  => 'flaticon-rising',
                    'link_label'  => 'Pilih Pro Unlimited',
                    'link_url'    => 'daftar-sekolah?plan=pro',
                ],
            ]);

            $replaceGroup('alur_steps', [
                [
                    'title'       => 'Daftar Sekolah dalam 1 Menit',
                    'subtitle'    => '01.',
                    'description' => 'Isi nama sekolah dan mulai Trial 14 Hari tanpa kartu kredit. Verifikasi email 1 klik langsung mengaktifkan portal resmi sekolah Anda.',
                    'icon_class'  => 'fas fa-angle-right',
                ],
                [
                    'title'       => 'Impor Excel Siswa & Unggah Logo',
                    'subtitle'    => '02.',
                    'description' => 'Unggah logo, cap PNG, dan QRIS statis sekolah, lalu impor data siswa & guru dari file Excel/CSV lama hanya dalam beberapa menit.',
                    'icon_class'  => 'fas fa-angle-right',
                ],
                [
                    'title'       => 'Operasional Jalan, Lanjut Rp 50rb/Bln',
                    'subtitle'    => '03.',
                    'description' => 'Jalankan PPDB, tagihan SPP, presensi QR, dan rapor digital bersama tim sekolah. Aktifkan paket berbayar mulai Rp 50rb/bln kapan pun siap.',
                    'icon_class'  => 'fas fa-angle-right',
                ],
            ]);
        }
    }

    public function down()
    {
        // Data-only copy refinement.
    }
}
