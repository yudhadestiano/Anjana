<?php

namespace App\Libraries;

/**
 * Domain service penilaian skor prioritas (0-100) berkelanjutan dan generator outreach prospek GTM Anjana.
 */
class GtmProspectService
{
    public const MAX_SCORES = [
        'skor_segmen'    => 35,
        'skor_kontak'    => 25,
        'skor_kebutuhan' => 25,
        'skor_akses'     => 15,
    ];

    public const PRIORITY_LEVELS = [
        'PRIORITAS_1' => [
            'label' => 'Prioritas 1 (Sangat Tinggi)',
            'short' => 'Prioritas 1',
            'range' => '80–100',
            'min'   => 80,
            'max'   => 100,
            'badge' => 'badge-danger',
        ],
        'PRIORITAS_2' => [
            'label' => 'Prioritas 2 (Menengah)',
            'short' => 'Prioritas 2',
            'range' => '50–79',
            'min'   => 50,
            'max'   => 79,
            'badge' => 'badge-warning',
        ],
        'PRIORITAS_3' => [
            'label' => 'Prioritas 3 (Rendah / Pantau)',
            'short' => 'Prioritas 3',
            'range' => '0–49',
            'min'   => 0,
            'max'   => 49,
            'badge' => 'badge-secondary',
        ],
    ];

    public const PROSPECT_STATUSES = [
        'baru'         => 'Baru',
        'dihubungi'    => 'Dihubungi',
        'trial_aktif'  => 'Trial Aktif',
        'konversi_pro' => 'Konversi Pro',
        'tunda'        => 'Tunda',
    ];

    public const MESSAGE_ANGLES = [
        'Trial 14 Hari & Migrasi Data',
        'Rapor & KKTP',
        'Identitas Sekolah & Kartu Siswa',
        'PPDB',
    ];

    public const SCORE_PRESETS = [
        'skor_segmen' => [
            ['value' => 35, 'label' => '35 — Swasta kecil-menengah (<100 siswa baru/tahun)'],
            ['value' => 20, 'label' => '20 — Menengah (kapasitas sedang)'],
            ['value' => 10, 'label' => '10 — Skala besar / birokrasi panjang'],
            ['value' => 0,  'label' => '0 — Tidak sesuai segmen'],
        ],
        'skor_kontak' => [
            ['value' => 25, 'label' => '25 — Kontak langsung pengambil keputusan / operator'],
            ['value' => 12, 'label' => '12 — Kontak umum sekolah'],
            ['value' => 0,  'label' => '0 — Kosong / tidak jelas'],
        ],
        'skor_kebutuhan' => [
            ['value' => 25, 'label' => '25 — Sinyal kuat (Rapor/KKTP, PPDB, Kartu Siswa, migrasi Excel)'],
            ['value' => 12, 'label' => '12 — Indikasi umum digitalisasi sekolah'],
            ['value' => 5,  'label' => '5 — Belum jelas'],
        ],
        'skor_akses' => [
            ['value' => 15, 'label' => '15 — Ada relasi/referensi atau jalur komunikasi mudah'],
            ['value' => 10, 'label' => '10 — Jangkauan online mudah (WA/Email aktif)'],
            ['value' => 5,  'label' => '5 — Sulit / tanpa jalur jelas'],
        ],
    ];

    public static function determinePriorityLevel(int $skorTotal): string
    {
        if ($skorTotal >= 80) {
            return 'PRIORITAS_1';
        }
        if ($skorTotal >= 50) {
            return 'PRIORITAS_2';
        }

        return 'PRIORITAS_3';
    }

    /**
     * Validasi seluruh input form prospek dan hitung `skor_total` serta `prioritas_level` di server.
     *
     * @param array<string, mixed> $input
     *
     * @return array{ok: bool, error?: string, data?: array<string, mixed>}
     */
    public static function validateAndPrepare(array $input): array
    {
        $namaSekolah = trim((string) ($input['nama_sekolah'] ?? ''));
        if ($namaSekolah === '') {
            return ['ok' => false, 'error' => 'Nama sekolah wajib diisi.'];
        }

        $jenjang = strtoupper(trim((string) ($input['jenjang'] ?? 'SMA'))) ?: 'SMA';
        $jenjang = mb_substr($jenjang, 0, 30);

        $statusRaw     = ucfirst(strtolower(trim((string) ($input['status_sekolah'] ?? 'Swasta'))));
        $statusSekolah = in_array($statusRaw, ['Swasta', 'Negeri'], true) ? $statusRaw : 'Swasta';

        $kotaKecamatan = trim((string) ($input['kota_kecamatan'] ?? ''));
        $npsn          = preg_replace('/\s+/', '', trim((string) ($input['npsn'] ?? ''))) ?? '';
        $namaKontak    = trim((string) ($input['nama_kontak'] ?? ''));
        $jabatanKontak = trim((string) ($input['jabatan_kontak'] ?? ''));
        $noWa          = GtmLeadService::normalizePhone((string) ($input['no_wa'] ?? ''));
        $email         = strtolower(trim((string) ($input['email'] ?? '')));

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Format alamat email prospek tidak valid.'];
        }

        $scores = [];
        foreach (self::MAX_SCORES as $field => $max) {
            $raw = trim((string) ($input[$field] ?? '0'));
            if ($raw === '' || ! preg_match('/^-?\d+$/', $raw)) {
                return ['ok' => false, 'error' => "Komponen {$field} wajib berupa bilangan bulat (0–{$max})."];
            }
            $val = (int) $raw;
            if ($val < 0 || $val > $max) {
                return ['ok' => false, 'error' => "Komponen {$field} harus berada pada rentang 0 sampai {$max}."];
            }
            $scores[$field] = $val;
        }

        $skorTotal = $scores['skor_segmen']
            + $scores['skor_kontak']
            + $scores['skor_kebutuhan']
            + $scores['skor_akses'];
        $skorTotal = max(0, min(100, $skorTotal));

        $prioritasLevel = self::determinePriorityLevel($skorTotal);

        $sudutPesan = trim((string) ($input['sudut_pesan'] ?? ''));
        if ($sudutPesan === '') {
            $sudutPesan = self::MESSAGE_ANGLES[0];
        } elseif (! in_array($sudutPesan, self::MESSAGE_ANGLES, true)) {
            return ['ok' => false, 'error' => 'Sudut pesan outreach tidak valid. Pilih salah satu opsi standar Anjana.'];
        }

        $statusProspek = strtolower(trim((string) ($input['status_prospek'] ?? 'baru')));
        if (! array_key_exists($statusProspek, self::PROSPECT_STATUSES)) {
            return ['ok' => false, 'error' => 'Status prospek tidak valid.'];
        }

        $catatan = trim((string) ($input['catatan_follow_up'] ?? ''));

        return [
            'ok'   => true,
            'data' => [
                'npsn'              => $npsn !== '' ? mb_substr($npsn, 0, 20) : null,
                'nama_sekolah'      => mb_substr($namaSekolah, 0, 180),
                'jenjang'           => $jenjang,
                'status_sekolah'    => $statusSekolah,
                'kota_kecamatan'    => $kotaKecamatan !== '' ? mb_substr($kotaKecamatan, 0, 150) : null,
                'nama_kontak'       => $namaKontak !== '' ? mb_substr($namaKontak, 0, 120) : null,
                'jabatan_kontak'    => $jabatanKontak !== '' ? mb_substr($jabatanKontak, 0, 120) : null,
                'no_wa'             => $noWa !== '' ? mb_substr($noWa, 0, 40) : null,
                'email'             => $email !== '' ? mb_substr($email, 0, 120) : null,
                'skor_segmen'       => $scores['skor_segmen'],
                'skor_kontak'       => $scores['skor_kontak'],
                'skor_kebutuhan'    => $scores['skor_kebutuhan'],
                'skor_akses'        => $scores['skor_akses'],
                'skor_total'        => $skorTotal,
                'prioritas_level'   => $prioritasLevel,
                'sudut_pesan'       => mb_substr($sudutPesan, 0, 100),
                'status_prospek'    => $statusProspek,
                'catatan_follow_up' => $catatan !== '' ? $catatan : null,
            ],
        ];
    }

    /**
     * Menghasilkan draf outreach cepat (WhatsApp & Email) sesuai kontak, sekolah, sudut pesan, dan Trial 14 Hari Anjana.
     *
     * @param array<string, mixed> $prospect
     *
     * @return array{
     *     whatsapp: string,
     *     email_subject: string,
     *     email_body: string,
     *     wa_link: ?string,
     *     mailto_link: ?string
     * }
     */
    public static function buildOutreachDrafts(array $prospect): array
    {
        $school = trim((string) ($prospect['nama_sekolah'] ?? 'Sekolah')) ?: 'Sekolah';
        $kontak = trim((string) ($prospect['nama_kontak'] ?? ''));
        if ($kontak === '') {
            $jabatan = trim((string) ($prospect['jabatan_kontak'] ?? ''));
            $kontak  = $jabatan !== '' ? "Bapak/Ibu {$jabatan}" : 'Bapak/Ibu Pengelola Sekolah';
        }
        $sudut = trim((string) ($prospect['sudut_pesan'] ?? '')) ?: self::MESSAGE_ANGLES[0];

        $angleHooks = [
            'Trial 14 Hari & Migrasi Data'      => 'memindahkan data siswa dan guru dari Excel/CSV ke satu sistem terpusat dalam hitungan menit tanpa perlu rekap manual berulang',
            'Rapor & KKTP'                      => 'mengatur bobot penilaian Formatif/Sumatif/Proyek, batas KKTP/KKM, deskripsi capaian otomatis, serta mencetak Rapor PDF A4 lengkap dengan TTD digital & cap sekolah',
            'Identitas Sekolah & Kartu Siswa'   => 'mengelola identitas sekolah, profil pengajar, nomor induk terstruktur, hingga cetak kartu & administrasi siswa secara rapi dalam satu portal sekolah',
            'PPDB'                              => 'membuka pendaftaran PPDB online mandiri dengan link portal khusus sekolah, verifikasi berkas digital, hingga konversi langsung menjadi data siswa aktif',
        ];
        $hook = $angleHooks[$sudut] ?? ('mengelola operasional harian ' . $school . ' lebih rapi terkait ' . $sudut);

        $wa = "Assalamu'alaikum / Halo {$kontak},\n"
            . "Perkenalkan, saya dari tim Anjana (platform SaaS manajemen sekolah — \"Stop Rekap Manual. Satu Sistem untuk Seluruh Operasional Sekolah\").\n\n"
            . "Untuk {$school}, kami melihat fokus {$sudut} dapat berjalan jauh lebih ringkas: Anjana membantu {$hook}.\n\n"
            . "Saat ini {$school} bisa langsung mencoba *Trial Gratis 14 Hari* penuh tanpa komitmen (termasuk bantuan migrasi data awal dari Excel/CSV).\n"
            . "Apakah berkenan saya kirimkan link aktivasi Trial 14 Hari atau jadwalkan demo singkat 15 menit minggu ini?";

        $emailSubject = "Trial Gratis 14 Hari Anjana untuk {$school} ({$sudut})";
        $emailBody    = "Yth. {$kontak}\n{$school}\n\n"
            . "Halo {$kontak},\n\n"
            . "Kami dari tim Anjana ingin memperkenalkan platform operasional sekolah terpadu yang dirancang agar sekolah tidak lagi bergantung pada rekap manual terpisah.\n\n"
            . "Khusus untuk kebutuhan {$sudut} di {$school}, Anjana membantu {$hook}.\n\n"
            . "Penawaran khusus untuk {$school}:\n"
            . "- Akses Trial Gratis 14 Hari seluruh modul inti sekolah.\n"
            . "- Bantuan impor data siswa & guru langsung dari file Excel/CSV.\n"
            . "- Pendampingan singkat 15 menit untuk setup awal sekolah.\n\n"
            . "Jika Bapak/Ibu berkenan menjajal atau berdiskusi singkat, silakan balas email ini atau hubungi kami via WhatsApp.\n\n"
            . "Salam hangat,\nTim Anjana Indonesia";

        $phone   = GtmLeadService::normalizePhone((string) ($prospect['no_wa'] ?? ''));
        $waLink  = GtmLeadService::isMobileWhatsApp($phone) ? 'https://wa.me/' . rawurlencode($phone) . '?text=' . rawurlencode($wa) : null;
        $email   = trim((string) ($prospect['email'] ?? ''));
        $mailUrl = ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) ? 'mailto:' . rawurlencode($email) . '?subject=' . rawurlencode($emailSubject) . '&body=' . rawurlencode($emailBody) : null;

        return [
            'whatsapp'      => $wa,
            'email_subject' => $emailSubject,
            'email_body'    => $emailBody,
            'wa_link'       => $waLink,
            'mailto_link'   => $mailUrl,
        ];
    }
}
