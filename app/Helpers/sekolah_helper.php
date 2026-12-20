<?php

if (! function_exists('profil_sekolah')) {
    /**
     * Mengambil data tunggal profil sekolah (id = 1) dengan cache in-memory per request.
     *
     * @return array<string, mixed>
     */
    function profil_sekolah(bool $fresh = false): array
    {
        static $cachedBySchool = [];

        $schoolId = \App\Libraries\TenantContext::id();

        if (! $fresh && isset($cachedBySchool[$schoolId])) {
            return $cachedBySchool[$schoolId];
        }

        $defaults = [
            'id'                    => $schoolId,
            'school_id'             => $schoolId,
            'slug'                  => 'default',
            'nama_sekolah'          => 'SIM Sekolah',
            'jenjang'               => 'SMA',
            'alamat_sekolah'        => '',
            'no_telp'               => '',
            'email_sekolah'         => '',
            'logo'                  => null,
            'cap_sekolah'           => null,
            'warna_tema'            => '#19377D',
            'login_judul_hero'      => 'Halo, Selamat Datang!',
            'login_deskripsi_hero'  => 'Kelola administrasi akademik, nilai siswa, kehadiran, penggajian, dan keuangan sekolah secara terpadu, cepat, dan transparan.',
            'login_footer'          => '© ' . date('Y') . ' SIM Sekolah. All rights reserved.',
            'login_judul_form'      => 'Selamat Datang Kembali!',
            'login_subjudul_form'   => 'Masuk menggunakan akun Admin, Finance, Guru, atau Siswa sekolah Anda.',
            'login_teks_tombol'     => 'Masuk Sekarang',
            'login_catatan_bantuan' => 'Butuh bantuan akses atau lupa password? Hubungi Admin / Tata Usaha Sekolah.',
            'status'                => 'aktif',
            'plan'                  => 'trial',
            'paket_langganan'       => 'trial',
            'subscription_status'   => 'trial',
            'current_period_end'    => null,
            'subscription_notes'    => null,
            'updated_at'            => null,
        ];

        $fallbackKeys = [
            'nama_sekolah',
            'login_judul_hero',
            'login_deskripsi_hero',
            'login_footer',
            'login_judul_form',
            'login_subjudul_form',
            'login_teks_tombol',
            'login_catatan_bantuan',
        ];

        try {
            $db  = \Config\Database::connect();
            $row = $db->table('schools')->where('id', $schoolId)->get()->getRowArray();
            if (! $row) {
                $row = $db->table('profil_sekolah')->where('school_id', $schoolId)->get()->getRowArray();
            }
            if ($row) {
                $merged              = array_merge($defaults, $row);
                $merged['id']        = $schoolId;
                $merged['school_id'] = $schoolId;

                foreach ($fallbackKeys as $key) {
                    if (trim((string) ($merged[$key] ?? '')) === '') {
                        $merged[$key] = $defaults[$key];
                    }
                }

                $cachedBySchool[$schoolId] = $merged;

                return $cachedBySchool[$schoolId];
            }
        } catch (\Throwable $e) {
            // Fallback ke nilai default bila tabel/kolom belum dimigrasi
        }

        $cachedBySchool[$schoolId] = $defaults;

        return $cachedBySchool[$schoolId];
    }
}

if (! function_exists('sekolah_logo_url')) {
    /**
     * Menghasilkan URL publik logo sekolah disertai cache-buster versi updated_at.
     */
    function sekolah_logo_url(): string
    {
        $profil  = profil_sekolah();
        $version = ! empty($profil['updated_at']) ? (string) $profil['updated_at'] : '1';
        $slug    = ! empty($profil['slug']) ? (string) $profil['slug'] : 'default';

        return site_url('media/sekolah/logo') . '?v=' . rawurlencode($version) . ($slug !== '' && $slug !== 'default' ? '&school=' . rawurlencode($slug) : '');
    }
}

if (! function_exists('sekolah_favicon_url')) {
    /**
     * Menghasilkan URL publik favicon sekolah (pakai favicon kustom bila diunggah, else logo sekolah).
     */
    function sekolah_favicon_url(): string
    {
        $profil  = profil_sekolah();
        $version = ! empty($profil['updated_at']) ? (string) $profil['updated_at'] : '1';
        $slug    = ! empty($profil['slug']) ? (string) $profil['slug'] : 'default';

        if (! empty($profil['favicon'])) {
            $url = site_url('media/sekolah/favicon') . '?v=' . rawurlencode($version);
            if ($slug !== '' && $slug !== 'default') {
                $url .= '&school=' . rawurlencode($slug);
            }

            return $url;
        }

        return sekolah_logo_url();
    }
}

if (! function_exists('sekolah_qris_url')) {
    /**
     * Menghasilkan URL gambar QRIS Statis sekolah (bila telah diunggah oleh Admin Sekolah).
     */
    function sekolah_qris_url(): ?string
    {
        $profil = profil_sekolah();
        if (empty($profil['qris_image_path'])) {
            return null;
        }
        $version = ! empty($profil['updated_at']) ? (string) $profil['updated_at'] : '1';
        $slug    = ! empty($profil['slug']) ? (string) $profil['slug'] : 'default';

        return site_url('media/sekolah/qris') . '?v=' . rawurlencode($version)
            . ($slug !== '' && $slug !== 'default' ? '&school=' . rawurlencode($slug) : '');
    }
}

if (! function_exists('resolve_tenant_upload_path')) {
    /**
     * Resolusi file upload mendukung struktur terpartisi per school_id sekaligus fallback folder datar lama.
     */
    function resolve_tenant_upload_path(int $schoolId, string $moduleSubDir, string $filename): ?string
    {
        $safe = basename(trim($filename));
        if ($safe === '') {
            return null;
        }

        $subDirClean   = trim($moduleSubDir, '/\\');
        $partitioned   = WRITEPATH . 'uploads/' . $schoolId . '/' . $subDirClean . '/' . $safe;
        if (is_file($partitioned)) {
            return $partitioned;
        }

        $legacyFlat = WRITEPATH . 'uploads/' . $subDirClean . '/' . $safe;
        if (is_file($legacyFlat)) {
            return $legacyFlat;
        }

        return null;
    }
}

if (! function_exists('sekolah_cap_url')) {
    /**
     * Menghasilkan URL cap resmi sekolah (PNG) hanya jika file fisik benar-benar ada di disk.
     */
    function sekolah_cap_url(): ?string
    {
        $profil   = profil_sekolah();
        $schoolId = (int) ($profil['school_id'] ?? $profil['id'] ?? 1);
        if (empty($profil['cap_sekolah'])) {
            return null;
        }
        if (resolve_tenant_upload_path($schoolId, 'sekolah', (string) $profil['cap_sekolah']) === null) {
            return null;
        }
        $version = ! empty($profil['updated_at']) ? (string) $profil['updated_at'] : '1';

        return site_url('media/sekolah/cap') . '?v=' . rawurlencode($version);
    }
}

if (! function_exists('is_dev_hint_allowed')) {
    /**
     * Hint akun/password default HANYA boleh tampil di lingkungan development & domain dev/localhost,
     * dan otomatis dihilangkan 100% saat live production.
     */
    function is_dev_hint_allowed(): bool
    {
        if (ENVIRONMENT !== 'development') {
            return false;
        }

        $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);

        return $host === '' || $host === 'localhost' || $host === '127.0.0.1' || str_starts_with($host, 'dev.');
    }
}

if (! function_exists('format_tanggal_indonesia')) {
    function format_tanggal_indonesia(?string $date = null): string
    {
        $ts = $date !== null && $date !== '' ? strtotime($date) : time();
        if ($ts === false) {
            $ts = time();
        }

        $bulan = [
            1  => 'Januari',
            2  => 'Februari',
            3  => 'Maret',
            4  => 'April',
            5  => 'Mei',
            6  => 'Juni',
            7  => 'Juli',
            8  => 'Agustus',
            9  => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return (int) date('j', $ts) . ' ' . ($bulan[(int) date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
    }
}

if (! function_exists('daftar_hari_jadwal')) {
    /**
     * Daftar hari belajar aktif (Senin sampai Jumat).
     *
     * @return array<int, string>
     */
    function daftar_hari_jadwal(): array
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
        ];
    }
}

if (! function_exists('nama_hari_jadwal')) {
    function nama_hari_jadwal(int $hari): string
    {
        $daftar = daftar_hari_jadwal();

        return $daftar[$hari] ?? '-';
    }
}

if (! function_exists('school_subscription')) {
    /**
     * Evaluasi status langganan sekolah aktif saat ini.
     *
     * @return array<string, mixed>
     */
    function school_subscription(bool $fresh = false): array
    {
        return \App\Libraries\SubscriptionService::evaluate(profil_sekolah($fresh));
    }
}

if (! function_exists('daftar_jenjang_sekolah')) {
    /**
     * @return list<string>
     */
    function daftar_jenjang_sekolah(): array
    {
        return ['TK', 'SD', 'SMP', 'SMA', 'SMK', 'Lainnya'];
    }
}

if (! function_exists('format_jam_jadwal')) {
    function format_jam_jadwal(?string $time): string
    {
        if ($time === null || $time === '') {
            return '-';
        }

        return substr($time, 0, 5);
    }
}
