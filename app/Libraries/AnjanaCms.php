<?php

namespace App\Libraries;

/**
 * Pengelola konten master Homepage Anjana (CMS per section & item berulang).
 * Sumber kebenaran tunggal untuk tampilan publik `/` serta form edit di `/platform/cms/*`.
 */
class AnjanaCms
{
    /** @var array<string, mixed>|null */
    private static ?array $cachedPayload = null;

    public static function clearCache(): void
    {
        self::$cachedPayload = null;
    }

    /**
     * Definisi skema seluruh section Homepage Anjana agar form CMS & view tetap sinkron.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getSchemas(): array
    {
        return [
            'topbar' => [
                'menu_label' => 'Master Topbar & Kontak',
                'page_title' => 'CMS Master Topbar, Kontak & Tombol CTA',
                'can_hide'   => true,
                'fields'     => [
                    'address'         => ['label' => 'Alamat di Topbar', 'type' => 'text', 'default' => 'Jakarta, Indonesia'],
                    'email'           => ['label' => 'Email Kontak Resmi', 'type' => 'email', 'default' => 'hello@anjana.sch.id'],
                    'phone'           => ['label' => 'No. Telepon / WhatsApp', 'type' => 'text', 'default' => '0878-7057-0545'],
                    'cta_text'        => ['label' => 'Teks Tombol CTA Topbar', 'type' => 'text', 'default' => 'Coba Trial Gratis'],
                    'cta_url'         => ['label' => 'URL Tombol CTA Topbar', 'type' => 'text', 'default' => 'daftar-sekolah?plan=trial'],
                    'cta_icon'        => ['label' => 'Class Ikon Tombol CTA', 'type' => 'text', 'default' => 'fas fa-rocket'],
                    'topbar_bg_color' => ['label' => 'Warna Latar Topbar', 'type' => 'color', 'default' => '#1c2331'],
                    'cta_bg_color'    => ['label' => 'Warna Tombol CTA (Default Oranye)', 'type' => 'color', 'default' => '#fe551f'],
                    'cta_hover_color' => ['label' => 'Warna Hover Tombol CTA', 'type' => 'color', 'default' => '#e04412'],
                    'cta_text_color'  => ['label' => 'Warna Teks Tombol CTA', 'type' => 'color', 'default' => '#ffffff'],
                ],
                'item_groups' => [],
            ],
            'header_footer' => [
                'menu_label' => 'Logo PNG & Header Footer',
                'page_title' => 'CMS Master Logo Anjana (PNG), Header & Footer',
                'can_hide'   => false,
                'fields'     => [
                    'brand_name'         => ['label' => 'Nama Brand Utama', 'type' => 'text', 'default' => 'Anjana'],
                    'brand_logo'         => ['label' => 'Master Logo Anjana (Wajib PNG)', 'type' => 'image_png', 'default' => 'assets/anjana-logo.png'],
                    'brand_initial'      => ['label' => 'Inisial Alternatif (Cadangan Teks)', 'type' => 'text', 'default' => 'A'],
                    'meta_description'   => ['label' => 'Meta Description SEO', 'type' => 'textarea', 'default' => 'Anjana — Platform SaaS Manajemen Sekolah Terpadu (Akademik, SPP Keuangan, Jadwal, dan Rapor Digital).'],
                    'nav_question_label' => ['label' => 'Label Kontak Kanan Navbar', 'type' => 'text', 'default' => 'Ada Pertanyaan?'],
                    'footer_about'       => ['label' => 'Deskripsi Brand di Footer', 'type' => 'textarea', 'default' => 'Platform SaaS Manajemen Sekolah Terpadu untuk Admin, Finance, Guru, dan Siswa dengan isolasi penuh antar sekolah.'],
                    'footer_copyright'   => ['label' => 'Teks Hak Cipta Footer', 'type' => 'text', 'default' => 'Platform SaaS Manajemen Sekolah.'],
                    'ga_measurement_id'  => ['label' => 'Google Analytics / Tag ID (contoh: GTM-M5WPM9JV atau G-XXXXXXXXXX)', 'type' => 'text', 'default' => 'GTM-M5WPM9JV'],
                ],
                'item_groups' => [],
            ],
            'hero' => [
                'menu_label' => 'Hero Banner',
                'page_title' => 'CMS Hero Banner (#beranda)',
                'can_hide'   => true,
                'fields'     => [
                    'pill_text'          => ['label' => 'Badge Pill Atas Hero', 'type' => 'text', 'default' => 'Edisi Siap PPDB 2026/2027 • Portal PPDB & Sekolah Mulai Rp 50rb/bln'],
                    'heading_prefix'     => ['label' => 'Judul Baris 1', 'type' => 'text', 'default' => 'Anjana adalah'],
                    'heading_highlight'  => ['label' => 'Kata Sorotan Oranye', 'type' => 'text', 'default' => 'manajemen sekolah'],
                    'heading_suffix'     => ['label' => 'Judul Lanjutan', 'type' => 'text', 'default' => 'terpadu'],
                    'subtitle'           => ['label' => 'Subjudul / Deskripsi Hero', 'type' => 'textarea', 'default' => 'Kelola akademik, pembayaran SPP Finance, gaji guru, jadwal mengajar, hingga rapor digital sekolah dengan isolasi data penuh. Semua paket langsung mendapat masa Trial Gratis.'],
                    'cta_primary_text'   => ['label' => 'Teks Tombol Utama', 'type' => 'text', 'default' => 'Coba Gratis 14 Hari'],
                    'cta_primary_url'    => ['label' => 'URL Tombol Utama', 'type' => 'text', 'default' => 'daftar-sekolah?plan=starter'],
                    'cta_secondary_text' => ['label' => 'Teks Tombol Sekunder', 'type' => 'text', 'default' => 'Lihat Paket Rp 50rb/bln'],
                    'cta_secondary_url'  => ['label' => 'URL Tombol Sekunder', 'type' => 'text', 'default' => '#harga'],
                    'image_path'         => ['label' => 'Gambar Ilustrasi Hero', 'type' => 'image', 'default' => 'assets/digilab/assets/img/illustration/8.png'],
                ],
                'item_groups' => [],
            ],
            'hot_campaign' => [
                'menu_label' => 'Hot Campaign (PPDB)',
                'page_title' => 'CMS Hot Campaign Musiman (#ppdb-campaign)',
                'can_hide'   => true,
                'fields'     => [
                    'badge_text'         => ['label' => 'Label Badge Kampanye', 'type' => 'text', 'default' => 'PROGRAM SIAP PPDB 2026/2027'],
                    'urgency_text'       => ['label' => 'Teks Momentum / Urgensi', 'type' => 'text', 'default' => 'Pendaftaran Tahun Ajaran Baru Segera Dibuka'],
                    'title'              => ['label' => 'Judul Utama Kampanye', 'type' => 'text', 'default' => 'Masih Pakai Google Form & Rekap Excel untuk PPDB Tahun Ini?'],
                    'subtitle'           => ['label' => 'Deskripsi Kampanye', 'type' => 'textarea', 'default' => 'Aktifkan Portal PPDB Online berlogo sekolah sendiri dalam 15 menit. Atur biaya formulir tiap gelombang, verifikasi bukti transfer, hingga pantau cicilan uang gedung dan terbitkan NIS otomatis saat siswa diterima.'],
                    'bullet_1'           => ['label' => 'Poin Keunggulan 1', 'type' => 'text', 'default' => 'Link PPDB resmi berlogo sekolah siap sebar ke WhatsApp & IG'],
                    'bullet_2'           => ['label' => 'Poin Keunggulan 2', 'type' => 'text', 'default' => 'Atur nominal biaya formulir pendaftaran secara fleksibel per gelombang'],
                    'bullet_3'           => ['label' => 'Poin Keunggulan 3', 'type' => 'text', 'default' => 'Upload berkas & bukti transfer pendaftar langsung terverifikasi panitia'],
                    'bullet_4'           => ['label' => 'Poin Keunggulan 4', 'type' => 'text', 'default' => 'Diterima 1 klik otomatis terbit NIS & monitoring pembayaran uang gedung'],
                    'offer_eyebrow'      => ['label' => 'Label Atas Kotak Penawaran', 'type' => 'text', 'default' => 'Khusus Persiapan PPDB'],
                    'offer_title'        => ['label' => 'Judul Kotak Penawaran', 'type' => 'text', 'default' => 'Gratis Trial 14 Hari Penuh'],
                    'offer_note'         => ['label' => 'Catatan Penawaran', 'type' => 'textarea', 'default' => 'Tanpa kartu kredit & tanpa biaya per pendaftar. Lanjut mulai Rp 50.000/bln flat setelah mantap.'],
                    'cta_primary_text'   => ['label' => 'Teks Tombol Utama Kampanye', 'type' => 'text', 'default' => 'Buat Portal PPDB Sekolah Sekarang'],
                    'cta_primary_url'    => ['label' => 'URL Tombol Utama Kampanye', 'type' => 'text', 'default' => 'daftar-sekolah?plan=starter&campaign=ppdb'],
                    'cta_secondary_text' => ['label' => 'Teks Tombol Preview Demo', 'type' => 'text', 'default' => 'Lihat Demo Portal PPDB'],
                    'cta_secondary_url'  => ['label' => 'URL Tombol Preview Demo', 'type' => 'text', 'default' => 's/default/ppdb'],
                ],
                'item_groups' => [],
            ],
            'keunggulan' => [
                'menu_label' => 'Keunggulan & Portal',
                'page_title' => 'CMS Keunggulan & Portal Sekolah (#keunggulan)',
                'can_hide'   => true,
                'fields'     => [
                    'eyebrow'            => ['label' => 'Label Atas Keunggulan', 'type' => 'text', 'default' => 'Mengapa Anjana'],
                    'title'              => ['label' => 'Judul Keunggulan', 'type' => 'text', 'default' => 'Satu Ekosistem Cerdas'],
                    'title_highlight'    => ['label' => 'Judul Tebal / Sorotan', 'type' => 'text', 'default' => 'Untuk Sekolah Anda'],
                    'description'        => ['label' => 'Paragraf Keunggulan', 'type' => 'textarea', 'default' => 'Berikan wajah digital profesional dengan nama, logo, cap resmi PNG, serta QRIS statis milik sekolah Anda sendiri. Data siswa, keuangan, dan rapor terisolasi aman tanpa biaya admin per siswa.'],
                    'cta_text'           => ['label' => 'Teks Tombol Keunggulan', 'type' => 'text', 'default' => 'Aktifkan Trial 14 Hari'],
                    'cta_url'            => ['label' => 'URL Tombol Keunggulan', 'type' => 'text', 'default' => 'daftar-sekolah?plan=starter'],
                    'image_path'         => ['label' => 'Gambar Ilustrasi Keunggulan', 'type' => 'image', 'default' => 'assets/digilab/assets/img/illustration/44.png'],
                    'portal_title'       => ['label' => 'Judul Box Cek/Masuk Sekolah', 'type' => 'text', 'default' => 'Masuk Portal Sekolah atau Mulai'],
                    'portal_highlight'   => ['label' => 'Sorotan Judul Box Masuk', 'type' => 'text', 'default' => 'Gratis 14 Hari'],
                    'portal_placeholder' => ['label' => 'Placeholder Input Nama Sekolah', 'type' => 'text', 'default' => 'Ketik nama sekolah (contoh: SD Pelita Hati)'],
                    'portal_alt_text'    => ['label' => 'Subteks Penjelas Cek Sekolah', 'type' => 'textarea', 'default' => 'Cukup ketik nama sekolah Anda di bawah. Kami arahkan langsung ke halaman login sekolah Anda — atau bantu buatkan portal baru gratis 14 hari jika belum terdaftar.'],
                    'portal_btn_text'    => ['label' => 'Teks Tombol Cek & Masuk Sekolah', 'type' => 'text', 'default' => 'Periksa & Lanjutkan'],
                    'why_title'          => ['label' => 'Judul Blok Kontrol Akademik', 'type' => 'text', 'default' => 'Kontrol Penuh Akademik'],
                    'why_highlight'      => ['label' => 'Sorotan Blok Kontrol Akademik', 'type' => 'text', 'default' => '& Keuangan Yayasan'],
                    'why_paragraph_1'    => ['label' => 'Paragraf Kontrol 1', 'type' => 'textarea', 'default' => 'Pisahkan secara tegas akses Admin sekolah dan tim Finance. Pembayaran SPP bertahap, tagihan uang masuk, gaji guru per bank & rekening, serta arus kas OPEX/CAPEX terlacak rapi tanpa tercampur data sekolah lain.'],
                    'why_paragraph_2'    => ['label' => 'Paragraf Kontrol 2', 'type' => 'textarea', 'default' => 'Guru menginput nilai formatif, sumatif, serta deskripsi capaian KKTP dan tanda tangan digital yang otomatis tersemat pada Rapor PDF A4 lengkap dengan cap sekolah PNG dan ekspor siap Dapodik.'],
                    'why_cta_text'       => ['label' => 'Teks Tombol Blok Kontrol', 'type' => 'text', 'default' => 'Bandingkan Paket'],
                    'why_cta_url'        => ['label' => 'URL Tombol Blok Kontrol', 'type' => 'text', 'default' => '#harga'],
                    'why_image_path'     => ['label' => 'Gambar Ilustrasi Kontrol', 'type' => 'image', 'default' => 'assets/digilab/assets/img/illustration/7.png'],
                ],
                'item_groups' => [
                    'keunggulan_points' => [
                        'label'          => 'Poin Checklist Keunggulan',
                        'title_label'    => 'Judul Poin',
                        'has_subtitle'   => false,
                        'has_desc'       => false,
                        'has_icon'       => false,
                        'has_link'       => false,
                    ],
                ],
            ],
            'fitur' => [
                'menu_label' => 'Fitur & Statistik',
                'page_title' => 'CMS Fitur Portal & Statistik (#fitur)',
                'can_hide'   => true,
                'fields'     => [
                    'eyebrow' => ['label' => 'Label Atas Section Fitur', 'type' => 'text', 'default' => 'Fitur Portal Sekolah'],
                    'title'   => ['label' => 'Judul Utama Section Fitur', 'type' => 'text', 'default' => 'Semua Kebutuhan Operasional Sekolah dalam Satu Platform'],
                ],
                'item_groups' => [
                    'fitur_cards' => [
                        'label'          => 'Kartu Fitur Portal',
                        'title_label'    => 'Judul Fitur',
                        'has_subtitle'   => false,
                        'has_desc'       => true,
                        'desc_label'     => 'Deskripsi Fitur',
                        'has_icon'       => true,
                        'icon_label'     => 'Class Ikon (flaticon / fas)',
                        'has_link'       => true,
                    ],
                    'stats_counters' => [
                        'label'          => 'Angka Statistik (Fun Factor)',
                        'title_label'    => 'Keterangan Angka',
                        'has_subtitle'   => true,
                        'subtitle_label' => 'Angka Target (Numerik)',
                        'has_desc'       => false,
                        'has_icon'       => false,
                        'has_link'       => false,
                    ],
                ],
            ],
            'alur' => [
                'menu_label' => 'Alur Mulai',
                'page_title' => 'CMS Alur Mulai (#alur)',
                'can_hide'   => true,
                'fields'     => [
                    'title'           => ['label' => 'Judul Utama Alur', 'type' => 'text', 'default' => 'Tiga Langkah Mudah'],
                    'title_highlight' => ['label' => 'Sorotan Judul Alur', 'type' => 'text', 'default' => 'Mulai Bersama Anjana'],
                    'image_path'      => ['label' => 'Gambar Ilustrasi Alur', 'type' => 'image', 'default' => 'assets/digilab/assets/img/illustration/3.png'],
                ],
                'item_groups' => [
                    'alur_steps' => [
                        'label'          => 'Daftar Langkah Alur Mulai',
                        'title_label'    => 'Judul Langkah',
                        'has_subtitle'   => true,
                        'subtitle_label' => 'Nomor (mis. 01.)',
                        'has_desc'       => true,
                        'desc_label'     => 'Penjelasan Langkah',
                        'has_icon'       => true,
                        'icon_label'     => 'Class Ikon',
                        'has_link'       => false,
                    ],
                ],
            ],
            'harga' => [
                'menu_label' => 'Section Harga',
                'page_title' => 'CMS Header Section Harga (#harga)',
                'can_hide'   => true,
                'fields'     => [
                    'eyebrow'             => ['label' => 'Label Atas Section Harga', 'type' => 'text', 'default' => 'Paket & Harga'],
                    'title'               => ['label' => 'Judul Utama Section Harga', 'type' => 'text', 'default' => 'Pilih Paket Langganan Sekolah Sesuai Kebutuhan Anda'],
                    'subtitle'            => ['label' => 'Subjudul Section Harga', 'type' => 'textarea', 'default' => 'Daftar dengan paket mana saja langsung mengaktifkan masa Trial Gratis terlebih dahulu sebelum penagihan.'],
                    'monthly_label'       => ['label' => 'Label Tombol Bulanan', 'type' => 'text', 'default' => 'Tagihan Bulanan'],
                    'yearly_label'        => ['label' => 'Label Tombol Tahunan', 'type' => 'text', 'default' => 'Tagihan Tahunan'],
                    'cta_trial_label'     => ['label' => 'Teks Default Tombol Paket Trial', 'type' => 'text', 'default' => 'Mulai Trial Gratis'],
                    'cta_paid_template'   => ['label' => 'Template Default Tombol Paket Berbayar (mendukung {nama} & {trial_days})', 'type' => 'text', 'default' => 'Coba Trial {trial_days} Hari'],
                    'trial_pill_template' => ['label' => 'Template Label Durasi Trial di Kartu (mendukung {trial_days})', 'type' => 'text', 'default' => 'Trial {trial_days} Hari'],
                ],
                'item_groups' => [],
            ],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function getSchema(string $sectionKey): ?array
    {
        return self::getSchemas()[$sectionKey] ?? null;
    }

    /**
     * Ambil seluruh data section & item Homepage Anjana (2 query, cached in-memory per request).
     *
     * @return array{sections: array<string, array<string, mixed>>, items: array<string, list<array<string, mixed>>>}
     */
    public static function getHomepagePayload(bool $fresh = false): array
    {
        if (! $fresh && self::$cachedPayload !== null) {
            return self::$cachedPayload;
        }

        $schemas  = self::getSchemas();
        $sections = [];
        $items    = [];

        // Siapkan default dari schema jika tabel belum ada atau kosong
        foreach ($schemas as $key => $schema) {
            $defaults = ['is_visible' => 1, 'section_title' => $schema['menu_label']];
            foreach ($schema['fields'] as $fKey => $meta) {
                $defaults[$fKey] = $meta['default'];
            }
            $sections[$key] = $defaults;
            foreach (array_keys($schema['item_groups']) as $grp) {
                $items[$grp] = [];
            }
        }

        try {
            $db   = \Config\Database::connect();
            $rows = $db->table('cms_sections')->get()->getResultArray();
            foreach ($rows as $row) {
                $sKey = (string) $row['section_key'];
                if (! isset($sections[$sKey])) {
                    continue;
                }
                $decoded = json_decode((string) ($row['content_json'] ?? '{}'), true);
                if (is_array($decoded)) {
                    foreach ($decoded as $k => $v) {
                        if ($v !== null) {
                            $sections[$sKey][$k] = (string) $v;
                        }
                    }
                }
                $sections[$sKey]['is_visible']    = (int) ($row['is_visible'] ?? 1);
                $sections[$sKey]['section_title'] = (string) ($row['section_title'] ?? $sections[$sKey]['section_title']);
                $sections[$sKey]['updated_at']    = $row['updated_at'] ?? null;
            }

            // Backward-compatibility: jika section `topbar` belum pernah disimpan tersendiri,
            // warisi nilai kontak & CTA lama yang mungkin sudah pernah disimpan di `header_footer`.
            $hasTopbarRow = false;
            $legacyHfJson = [];
            foreach ($rows as $row) {
                if (($row['section_key'] ?? '') === 'topbar') {
                    $hasTopbarRow = true;
                }
                if (($row['section_key'] ?? '') === 'header_footer') {
                    $decodedLegacy = json_decode((string) ($row['content_json'] ?? ''), true);
                    if (is_array($decodedLegacy)) {
                        $legacyHfJson = $decodedLegacy;
                    }
                }
            }
            if (! $hasTopbarRow && $legacyHfJson !== [] && isset($sections['topbar'])) {
                $legacyMap = [
                    'address'         => 'address',
                    'email'           => 'email',
                    'phone'           => 'phone',
                    'topbar_cta_text' => 'cta_text',
                    'topbar_cta_url'  => 'cta_url',
                ];
                foreach ($legacyMap as $oldKey => $newKey) {
                    if (! empty($legacyHfJson[$oldKey]) && is_string($legacyHfJson[$oldKey])) {
                        $sections['topbar'][$newKey] = $legacyHfJson[$oldKey];
                    }
                }
            }

            $itemRows = $db->table('cms_items')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($itemRows as $ir) {
                $grp = (string) $ir['section_key'];
                if (! isset($items[$grp])) {
                    $items[$grp] = [];
                }
                $items[$grp][] = $ir;
            }
        } catch (\Throwable $e) {
            // Fallback aman ke defaults
        }

        self::$cachedPayload = [
            'sections' => $sections,
            'items'    => $items,
        ];

        return self::$cachedPayload;
    }

    /**
     * @return array<string, mixed>
     */
    public static function getSection(string $sectionKey, bool $fresh = false): array
    {
        $payload = self::getHomepagePayload($fresh);

        return $payload['sections'][$sectionKey] ?? [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function getAllItemsForGroup(string $groupKey): array
    {
        try {
            $db = \Config\Database::connect();

            return $db->table('cms_items')
                ->where('section_key', $groupKey)
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function resolveUrl(?string $raw, string $fallback = '#'): string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return $fallback;
        }
        if (str_starts_with($raw, '#') || str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, 'mailto:')) {
            return $raw;
        }

        return site_url(ltrim($raw, '/'));
    }

    public static function getLogoUrl(): string
    {
        $hf       = self::getSection('header_footer');
        $fallback = 'assets/anjana-logo.png';
        $path     = trim((string) ($hf['brand_logo'] ?? $fallback));
        if ($path === '') {
            $path = $fallback;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $rel  = ltrim($path, '/');
        $url  = base_url($rel);
        $full = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($full)) {
            $ver = @filemtime($full);
            if ($ver !== false) {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . $ver;
            }
        }

        return $url;
    }

    public static function resolveAssetUrl(?string $path, string $fallback): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            $path = $fallback;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return base_url(ltrim($path, '/'));
    }

    /**
     * Normalisasi dan validasi ID Google Tag / Analytics (format GTM-XXXX atau G-XXXX).
     */
    public static function normalizeGoogleTagId(?string $raw): string
    {
        $val = strtoupper(trim((string) $raw));
        if ($val === '' || $val === 'OFF' || $val === 'NONE') {
            return '';
        }

        return preg_match('/^(?:G|GTM)-[A-Z0-9]{4,20}$/', $val) === 1 ? $val : '';
    }

    /**
     * Ambil Google Tag / Analytics ID aktif (override .env GA_MEASUREMENT_ID atau fallback CMS header_footer).
     */
    public static function getGoogleAnalyticsId(): string
    {
        $envRaw = function_exists('env')
            ? (string) env('GA_MEASUREMENT_ID', '')
            : (string) ($_ENV['GA_MEASUREMENT_ID'] ?? '');
        $envTrim = strtoupper(trim($envRaw, " \t\n\r\0\x0B'\""));
        if ($envTrim !== '') {
            return self::normalizeGoogleTagId($envTrim);
        }

        $hf = self::getSection('header_footer');
        if (! array_key_exists('ga_measurement_id', $hf)) {
            return 'GTM-M5WPM9JV';
        }

        return self::normalizeGoogleTagId((string) $hf['ga_measurement_id']);
    }
}
