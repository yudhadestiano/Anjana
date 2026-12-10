<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAnjanaCmsTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'section_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'section_title' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'content_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'is_visible' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('section_key', 'uq_cms_sections_key');
        $this->forge->createTable('cms_sections', true);

        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'section_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'subtitle' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'icon_class' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'link_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'link_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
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
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('section_key', false, false, 'idx_cms_items_section');
        $this->forge->createTable('cms_items', true);

        $now = date('Y-m-d H:i:s');

        // Seed default sections matching current Anjana Digilab index-3 homepage
        $sections = [
            [
                'section_key'   => 'header_footer',
                'section_title' => 'Header, Kontak & Footer',
                'is_visible'    => 1,
                'updated_at'    => $now,
                'content_json'  => json_encode([
                    'brand_name'         => 'Anjana',
                    'brand_initial'      => 'A',
                    'meta_description'   => 'Anjana — Platform SaaS Manajemen Sekolah Terpadu (Akademik, SPP Keuangan, Jadwal, dan Rapor Digital).',
                    'address'            => 'Jakarta, Indonesia',
                    'email'              => 'hello@anjana.sch.id',
                    'phone'              => '+62-21-5099-2026',
                    'topbar_cta_text'    => 'Coba Trial Gratis',
                    'topbar_cta_url'     => 'daftar-sekolah?plan=trial',
                    'nav_question_label' => 'Ada Pertanyaan?',
                    'footer_about'       => 'Platform SaaS Manajemen Sekolah Terpadu untuk Admin, Finance, Guru, dan Siswa dengan isolasi penuh antar sekolah.',
                    'footer_copyright'   => 'Platform SaaS Manajemen Sekolah.',
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'section_key'   => 'hero',
                'section_title' => 'Hero Banner',
                'is_visible'    => 1,
                'updated_at'    => $now,
                'content_json'  => json_encode([
                    'heading_prefix'     => 'Anjana adalah',
                    'heading_highlight'  => 'manajemen sekolah',
                    'heading_suffix'     => 'terpadu',
                    'subtitle'           => 'Kelola akademik, pembayaran SPP Finance, gaji guru, jadwal mengajar, hingga rapor digital sekolah dengan isolasi data penuh. Semua paket langsung mendapat masa Trial Gratis.',
                    'cta_primary_text'   => 'Mulai Trial Gratis',
                    'cta_primary_url'    => 'daftar-sekolah?plan=trial',
                    'cta_secondary_text' => 'Pilih Paket & Harga',
                    'cta_secondary_url'  => '#harga',
                    'image_path'         => 'assets/digilab/assets/img/illustration/8.png',
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'section_key'   => 'keunggulan',
                'section_title' => 'Keunggulan & Portal Finder',
                'is_visible'    => 1,
                'updated_at'    => $now,
                'content_json'  => json_encode([
                    'eyebrow'           => 'Mengapa Anjana',
                    'title'             => 'Satu Ekosistem Cerdas',
                    'title_highlight'   => 'Untuk Sekolah Anda',
                    'description'       => 'Anjana menjaga halaman depan penjualan tetap modern sementara seluruh operasional sekolah berjalan terisolasi penuh di belakang portal masing-masing sekolah. Tiap sekolah bebas mengatur logo, favicon, cap resmi PNG, warna/wording login, serta hak akses 4 peran civitas.',
                    'cta_text'          => 'Daftar Sekolah Sekarang',
                    'cta_url'           => 'daftar-sekolah?plan=trial',
                    'image_path'        => 'assets/digilab/assets/img/illustration/44.png',
                    'portal_title'      => 'Sudah Terdaftar? Masuk ke Portal Sekolah Anda',
                    'portal_highlight'  => 'Sekarang!',
                    'portal_placeholder'=> 'Masukkan Kode / Slug Sekolah (contoh: default)',
                    'portal_alt_text'   => 'Atau Daftar Trial →',
                    'portal_btn_text'   => 'Masuk Portal Sekolah',
                    'why_title'         => 'Kontrol Penuh Akademik',
                    'why_highlight'     => '& Keuangan Yayasan',
                    'why_paragraph_1'   => 'Pisahkan secara tegas akses Admin sekolah dan tim Finance. Pembayaran SPP bertahap, tagihan uang masuk, gaji guru per bank & rekening, serta arus kas OPEX/CAPEX terlacak rapi tanpa tercampur data sekolah lain.',
                    'why_paragraph_2'   => 'Setiap guru dapat mengunggah berkas CV PDF dan menggambar tanda tangan digital yang otomatis tersemat pada rekap rapor siswa bersama Master KKM dan cap sekolah PNG.',
                    'why_cta_text'      => 'Bandingkan Paket',
                    'why_cta_url'       => '#harga',
                    'why_image_path'    => 'assets/digilab/assets/img/illustration/7.png',
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'section_key'   => 'fitur',
                'section_title' => 'Fitur Portal & Statistik',
                'is_visible'    => 1,
                'updated_at'    => $now,
                'content_json'  => json_encode([
                    'eyebrow' => 'Fitur Portal Sekolah',
                    'title'   => 'Semua Kebutuhan Operasional Sekolah dalam Satu Platform',
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'section_key'   => 'alur',
                'section_title' => 'Alur Mulai',
                'is_visible'    => 1,
                'updated_at'    => $now,
                'content_json'  => json_encode([
                    'title'           => 'Tiga Langkah Mudah',
                    'title_highlight' => 'Mulai Bersama Anjana',
                    'image_path'      => 'assets/digilab/assets/img/illustration/3.png',
                ], JSON_UNESCAPED_UNICODE),
            ],
            [
                'section_key'   => 'harga',
                'section_title' => 'Header Section Harga',
                'is_visible'    => 1,
                'updated_at'    => $now,
                'content_json'  => json_encode([
                    'eyebrow'       => 'Paket & Harga',
                    'title'         => 'Pilih Paket Langganan Sekolah Sesuai Kebutuhan Anda',
                    'subtitle'      => 'Daftar dengan paket mana saja langsung mengaktifkan masa Trial Gratis terlebih dahulu sebelum penagihan.',
                    'monthly_label' => 'Tagihan Bulanan',
                    'yearly_label'  => 'Tagihan Tahunan',
                ], JSON_UNESCAPED_UNICODE),
            ],
        ];
        $this->db->table('cms_sections')->insertBatch($sections);

        // Seed repeating CMS items
        $items = [
            // Keunggulan bullet points (4 items)
            ['section_key' => 'keunggulan_points', 'title' => '4 Portal Terpisah', 'subtitle' => null, 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'keunggulan_points', 'title' => 'Isolasi Multi-Tenant', 'subtitle' => null, 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'keunggulan_points', 'title' => 'Finance Eksklusif SPP', 'subtitle' => null, 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 3, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'keunggulan_points', 'title' => 'Rapor KKM & TTD Digital', 'subtitle' => null, 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 4, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],

            // Fitur Cards (6 items)
            ['section_key' => 'fitur_cards', 'title' => 'Master Akademik & Civitas', 'subtitle' => null, 'description' => 'Kelola tahun ajaran, kelas, wali kelas, mapel, guru pengampu, dan biodata siswa lengkap dengan foto & akun peran.', 'icon_class' => 'flaticon-bullhorn', 'link_label' => 'Coba Gratis', 'link_url' => 'daftar-sekolah?plan=trial', 'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'fitur_cards', 'title' => 'Finance SPP, Gaji & OPEX', 'subtitle' => null, 'description' => 'Portal khusus Finance untuk tagihan SPP, pembayaran ribuan terformat, penggajian guru, serta pengeluaran OPEX & CAPEX.', 'icon_class' => 'flaticon-keyword-1', 'link_label' => 'Pilih Starter', 'link_url' => 'daftar-sekolah?plan=starter', 'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'fitur_cards', 'title' => 'Jadwal Senin–Jumat Anti-Bentrok', 'subtitle' => null, 'description' => 'Penjadwalan pelajaran berbasis ruangan kelas dengan deteksi otomatis bentrok kelas, guru, dan ruangan secara real-time.', 'icon_class' => 'flaticon-marketing', 'link_label' => 'Pilih Pro', 'link_url' => 'daftar-sekolah?plan=pro', 'sort_order' => 3, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'fitur_cards', 'title' => 'Master KKM & TTD Digital Guru', 'subtitle' => null, 'description' => 'Atur KKM standar sekolah, kanvas tanda tangan digital guru, serta cap PNG sekolah untuk cetak rekap nilai instan.', 'icon_class' => 'flaticon-ppc', 'link_label' => 'Pilih Pro', 'link_url' => 'daftar-sekolah?plan=pro', 'sort_order' => 4, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'fitur_cards', 'title' => 'Branding Login & Favicon Sekolah', 'subtitle' => null, 'description' => 'Setiap sekolah bebas mengatur nama, logo, favicon browser, serta teks halaman login pada URL /s/kode/login.', 'icon_class' => 'flaticon-competition', 'link_label' => 'Masuk Sekolah', 'link_url' => 'masuk', 'sort_order' => 5, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'fitur_cards', 'title' => 'Manajemen Kuota & Masa Aktif', 'subtitle' => null, 'description' => 'Paket fleksibel (Trial, Starter, Pro, Enterprise) yang dapat diatur limitnya oleh Anjana dan dimonitor sekolah kapan saja.', 'icon_class' => 'flaticon-rising', 'link_label' => 'Pilih Enterprise', 'link_url' => 'daftar-sekolah?plan=enterprise', 'sort_order' => 6, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],

            // Fun Factor Counters (4 items)
            ['section_key' => 'stats_counters', 'title' => 'Portal Peran Sekolah', 'subtitle' => '4', 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'stats_counters', 'title' => 'Hari Trial Gratis Awal', 'subtitle' => '14', 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'stats_counters', 'title' => 'Tabel Terisolasi Tenant', 'subtitle' => '16', 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 3, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'stats_counters', 'title' => '% Data Terpisah per Sekolah', 'subtitle' => '100', 'description' => null, 'icon_class' => null, 'link_label' => null, 'link_url' => null, 'sort_order' => 4, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],

            // Alur Steps (3 items)
            ['section_key' => 'alur_steps', 'title' => 'Pilih Paket & Daftar Trial', 'subtitle' => '01.', 'description' => 'Pilih paket Trial atau paket berbayar sesuai ukuran sekolah. Semua pendaftaran otomatis mendapat masa uji coba gratis terlebih dahulu.', 'icon_class' => 'fas fa-angle-right', 'link_label' => null, 'link_url' => null, 'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'alur_steps', 'title' => 'Masuk ke Portal Sekolah Anda', 'subtitle' => '02.', 'description' => 'Akses URL login khusus sekolah Anda, unggah logo & cap sekolah PNG, atur tahun ajaran, dan masukkan data guru serta siswa.', 'icon_class' => 'fas fa-angle-right', 'link_label' => null, 'link_url' => null, 'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['section_key' => 'alur_steps', 'title' => 'Ajukan Aktivasi atau Upgrade', 'subtitle' => '03.', 'description' => 'Saat siap melanjutkan setelah trial, admin sekolah dapat mengajukan aktivasi atau upgrade paket lewat menu Paket & Langganan.', 'icon_class' => 'fas fa-angle-right', 'link_label' => null, 'link_url' => null, 'sort_order' => 3, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ];
        $this->db->table('cms_items')->insertBatch($items);
    }

    public function down()
    {
        $this->forge->dropTable('cms_items', true);
        $this->forge->dropTable('cms_sections', true);
    }
}
