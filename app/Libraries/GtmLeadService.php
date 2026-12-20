<?php

namespace App\Libraries;

/**
 * Scoring, segmentasi persona, dan generator draf outreach GTM Sales Anjana.
 * Aturan skor dan persona selaras dengan skill `anjana-gtm`.
 */
class GtmLeadService
{
    public const PIPELINE_STAGES = [
        'BELUM_DIHUBUNGI' => 'Belum Dihubungi',
        'DIHUBUNGI'       => 'Sudah Dihubungi (H+0)',
        'FOLLOW_UP_3'     => 'Follow-Up Hari ke-3',
        'DEMO_15_MENIT'   => 'Jadwal / Demo 15 Menit',
        'TRIAL_AKTIF'     => 'Trial Gratis 14 Hari',
        'PRO_CLOSED'      => 'Closed / Aktif Berbayar',
        'TIDAK_TERTARIK'  => 'Tidak Tertarik / Ditunda',
    ];

    public const PERSONA_LABELS = [
        'YAYASAN'        => 'Pengurus Yayasan',
        'KEPALA_SEKOLAH' => 'Kepala Sekolah',
        'KEUANGAN_ADMIN' => 'Bendahara / Keuangan / Admin TU',
        'UMUM'           => 'Umum / Belum Terpetakan',
    ];

    public const CHANNELS = [
        'WA'      => 'WhatsApp',
        'EMAIL'   => 'Email',
        'TELEPON' => 'Telepon',
        'DEMO'    => 'Demo 15 Menit',
        'CATATAN' => 'Catatan Internal',
    ];

    public static function normalizePhone(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8') && strlen($digits) >= 8 && strlen($digits) <= 13) {
            return '62' . $digits;
        }

        return $digits;
    }

    public static function isMobileWhatsApp(?string $normalizedPhone): bool
    {
        $phone = trim((string) $normalizedPhone);

        return $phone !== '' && str_starts_with($phone, '628') && strlen($phone) >= 10 && strlen($phone) <= 15;
    }

    /**
     * Mencari `schools.id` yang cocok berdasarkan email, nomor telepon, atau nama sekolah.
     */
    public static function resolveMatchingSchoolId(
        \CodeIgniter\Database\BaseConnection $db,
        ?string $email,
        ?string $phone,
        string $namaSekolah = ''
    ): ?int {
        $email = strtolower(trim((string) $email));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $row = $db->table('schools')->select('id')->where('email_sekolah', $email)->get()->getRowArray();
            if ($row) {
                return (int) $row['id'];
            }
        }

        $normPhone = self::normalizePhone($phone);
        if ($normPhone !== '' && strlen($normPhone) >= 8) {
            $localPhone = str_starts_with($normPhone, '62') ? '0' . substr($normPhone, 2) : $normPhone;
            $row        = $db->table('schools')
                ->select('id')
                ->groupStart()
                    ->where('no_telp', $normPhone)
                    ->orWhere('no_telp', $localPhone)
                ->groupEnd()
                ->get()
                ->getRowArray();
            if ($row) {
                return (int) $row['id'];
            }
        }

        $nama = trim($namaSekolah);
        if ($nama !== '') {
            $row = $db->table('schools')->select('id')->where('nama_sekolah', $nama)->get()->getRowArray();
            if ($row) {
                return (int) $row['id'];
            }
        }

        return null;
    }

    public static function detectPersona(?string $jabatan): string
    {
        $r = mb_strtolower(trim((string) $jabatan));
        if ($r === '') {
            return 'UMUM';
        }

        foreach (['yayasan', 'pembina', 'pengurus', 'ketua', 'bendahara yayasan'] as $kw) {
            if (str_contains($r, $kw)) {
                return 'YAYASAN';
            }
        }

        foreach (['kepsek', 'kepala sekolah', 'principal', 'wakasek'] as $kw) {
            if (str_contains($r, $kw)) {
                return 'KEPALA_SEKOLAH';
            }
        }

        foreach (['keuangan', 'bendahara', 'tu', 'tata usaha', 'admin', 'operator'] as $kw) {
            if (str_contains($r, $kw)) {
                return 'KEUANGAN_ADMIN';
            }
        }

        return 'UMUM';
    }

    /**
     * Hitung skor prospek (0-100), prioritas (`HIGH`/`MEDIUM`/`LOW`), dan persona.
     * Dirancang agar sekolah swasta berkontak WA/Email langsung terklasifikasi `MEDIUM`/`HIGH`
     * meskipun `jumlah_siswa` belum terisi, lalu naik lagi saat data skala & PIC dilengkapi.
     *
     * @param array<string, mixed> $data
     *
     * @return array{skor: int, prioritas: string, persona: string, reasons: list<string>}
     */
    public static function scoreLead(array $data): array
    {
        $score   = 0;
        $reasons = [];

        $jenjang = strtoupper(trim((string) ($data['jenjang'] ?? '')));
        if ($jenjang !== '') {
            if (preg_match('/\b(SMA|SMK|SMP|MA|MTS)\b/', $jenjang) || str_contains($jenjang, 'SMA') || str_contains($jenjang, 'SMK') || str_contains($jenjang, 'SMP')) {
                $score    += 15;
                $reasons[] = "Jenjang prioritas ({$jenjang})";
            } elseif (str_contains($jenjang, 'TK') || str_contains($jenjang, 'SD')) {
                $score    += 10;
                $reasons[] = "Jenjang sekolah ({$jenjang})";
            }
        }

        $statusSekolah = mb_strtolower(trim((string) ($data['status_sekolah'] ?? 'Swasta')));
        if ($statusSekolah !== 'negeri' && $statusSekolah !== 'n') {
            $score    += 15;
            $reasons[] = 'Sekolah Swasta (segmen utama)';
        }

        $phone = self::normalizePhone((string) ($data['telepon_wa'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $painRaw = trim((string) ($data['catatan_pain'] ?? ''));

        $contactPoints = 0;
        if ($phone !== '' && str_starts_with($phone, '628') && strlen($phone) >= 10) {
            $contactPoints += 20;
            $reasons[]      = 'Memiliki nomor WhatsApp aktif';
        } elseif ($phone !== '') {
            $contactPoints += 10;
            $reasons[]      = 'Memiliki telepon kantor';
        }

        if ($email !== '') {
            $contactPoints += 10;
            $reasons[]      = 'Memiliki alamat email';
        } elseif (stripos($painRaw, 'Web: http') !== false) {
            $contactPoints += 5;
            $reasons[]      = 'Memiliki website resmi';
        }
        $score += min(30, $contactPoints);

        $students = max(0, (int) ($data['jumlah_siswa'] ?? 0));
        if ($students >= 150 && $students <= 800) {
            $score    += 25;
            $reasons[] = "Skala menengah ideal ({$students} siswa)";
        } elseif ($students > 800) {
            $score    += 18;
            $reasons[] = "Skala besar ({$students} siswa)";
        } elseif ($students > 0) {
            $score    += 12;
            $reasons[] = "Skala kecil/awal ({$students} siswa)";
        }

        $persona = self::detectPersona((string) ($data['jabatan'] ?? ''));
        if (in_array($persona, ['YAYASAN', 'KEPALA_SEKOLAH', 'KEUANGAN_ADMIN'], true)) {
            $score    += 15;
            $reasons[] = "Kontak relevan ({$persona})";
        }

        $pain = mb_strtolower($painRaw);
        foreach (['rekap', 'manual', 'spp', 'tagihan', 'tunggakan', 'laporan', 'yayasan', 'excel'] as $kw) {
            if ($pain !== '' && str_contains($pain, $kw)) {
                $score    += 15;
                $reasons[] = 'Indikasi pain point rekap/tagihan/laporan';
                break;
            }
        }

        $score     = min(100, $score);
        $prioritas = $score >= 70 ? 'HIGH' : ($score >= 45 ? 'MEDIUM' : 'LOW');

        return [
            'skor'      => $score,
            'prioritas' => $prioritas,
            'persona'   => $persona,
            'reasons'   => $reasons,
        ];
    }

    /**
     * Menghasilkan 3 draf outreach siap tinjau (Human-in-the-loop) sesuai `outreach-templates.md`.
     *
     * @param array<string, mixed> $lead
     *
     * @return array<string, string>
     */
    public static function buildOutreachDrafts(array $lead): array
    {
        $school  = trim((string) ($lead['nama_sekolah'] ?? 'Sekolah')) ?: 'Sekolah';
        $contact = trim((string) ($lead['nama_kontak'] ?? ''));
        if ($contact === '') {
            $contact = trim((string) ($lead['jabatan'] ?? 'Bapak/Ibu')) ?: 'Bapak/Ibu';
        }
        $persona = (string) ($lead['persona'] ?? 'UMUM');

        $hookMap = [
            'YAYASAN'        => 'Memantau pemasukan, status tagihan, dan ringkasan operasional sekolah secara lebih transparan tanpa menunggu rekap manual akhir bulan.',
            'KEPALA_SEKOLAH' => 'Menyatukan administrasi harian dan pemantauan operasional sekolah dalam satu sistem agar koordinasi lebih tertib.',
            'KEUANGAN_ADMIN' => 'Mengurangi rekap manual berulang, memantau pembayaran biaya pendidikan lebih rapi, dan mempercepat tindak lanjut tagihan.',
            'UMUM'           => 'Mempermudah administrasi harian, mempercepat penagihan biaya pendidikan, dan memberi transparansi penuh bagi pengurus yayasan.',
        ];
        $hook = $hookMap[$persona] ?? $hookMap['UMUM'];

        $opening = "Halo {$contact}, saya dari tim Anjana — sistem manajemen sekolah berbasis SaaS dengan semangat \"Stop Rekap Manual. Satu Sistem untuk Seluruh Operasional Sekolah.\"\n\n"
            . "{$hook}\n\n"
            . "Boleh saya bagikan ringkasan alur kerjanya atau jadwalkan obrolan singkat 15 menit minggu ini untuk {$school}?";

        if ($persona === 'YAYASAN') {
            $followup3 = "Halo {$contact}, melanjutkan pesan sebelumnya. Banyak pengurus yayasan mengeluhkan rekap keuangan dan operasional baru terkumpul terlambat di akhir bulan. Di Anjana, pemantauan bisa lebih terstruktur dan transparan. Apakah {$school} sedang mengevaluasi alur pelaporan untuk periode berikutnya?";
        } elseif ($persona === 'KEUANGAN_ADMIN') {
            $followup3 = "Halo {$contact}, melanjutkan pesan sebelumnya. Sering kali tim admin dan keuangan menghabiskan banyak waktu menyatukan data tagihan dan administrasi harian. Anjana dirancang agar proses tersebut lebih ringkas dalam satu sistem. Apakah proses rekap saat ini masih cukup menyita waktu di {$school}?";
        } else {
            $followup3 = "Halo {$contact}, melanjutkan pesan sebelumnya. Banyak pengelola sekolah ingin operasional harian—dari PPDB, administrasi siswa, hingga pembayaran SPP—berjalan tertib dalam satu sistem tanpa rekap berulang. Apakah {$school} terbuka melihat gambaran singkatnya minggu ini?";
        }

        $followup7 = "Halo {$contact}, sekadar mengingatkan pesan sebelumnya. Jika berkenan, kami bisa bantu tunjukkan simulasi singkat (15 menit) sesuai alur {$school}—baik untuk alur penagihan maupun ringkasan laporan yayasan—tanpa komitmen apa pun. Kapan waktu yang paling longgar untuk diskusi singkat?";

        return [
            'opening'    => $opening,
            'followup_3' => $followup3,
            'followup_7' => $followup7,
        ];
    }

    /**
     * Paket konten edukasi GTM (selaras dengan `generate_gtm_assets.py`).
     *
     * @return array{linkedin: string, newsletter: string, checklist: string}
     */
    public static function buildContentPack(string $topic): array
    {
        $topic = trim($topic) !== '' ? trim($topic) : 'Kesiapan Operasional & Penagihan Sekolah';

        $linkedin = "Judul/Hook: {$topic} — Mengapa rekap manual sering baru terlihat saat sudah terlambat?\n\n"
            . "Banyak sekolah dan yayasan mengandalkan file terpisah dan rekap akhir bulan untuk melihat kondisi operasional serta pembayaran biaya pendidikan. Akibatnya, proses penagihan bisa melambat dan pengurus yayasan baru mendapat gambaran utuh terlambat.\n\n"
            . "Dengan Anjana, administrasi harian, penagihan biaya pendidikan, dan visibilitas laporan untuk pengurus yayasan disatukan dalam satu sistem manajemen sekolah.\n\n"
            . "Pertanyaan refleksi untuk tim sekolah: berapa jam per minggu yang masih habis untuk menyatukan rekap manual?";

        $newsletter = "Subjek: Cara merapikan administrasi & penagihan sekolah tanpa rekap berulang ({$topic})\n\n"
            . "Poin Utama:\n"
            . "1. Dampak rekap manual terhadap kecepatan penagihan dan akurasi data.\n"
            . "2. Perbedaan kebutuhan pelaporan antara tim keuangan/TU, kepala sekolah, dan pengurus yayasan.\n"
            . "3. Langkah awal transisi bertahap ke satu sistem terpusat.\n\n"
            . "CTA: Balasan singkat atau jadwal demo 15 menit berbasis alur sekolah.";

        $checklist = "- [ ] Apakah status pembayaran siswa dan tunggakan bisa dicek cepat tanpa bongkar banyak file?\n"
            . "- [ ] Apakah laporan ringkas untuk pengurus yayasan tersedia tepat waktu saat dibutuhkan?\n"
            . "- [ ] Apakah administrasi harian tercatat rapi dalam satu alur yang jelas?";

        return [
            'linkedin'   => $linkedin,
            'newsletter' => $newsletter,
            'checklist'  => $checklist,
        ];
    }

    /**
     * Masukkan atau perbarui daftar sekolah dari SQLite ke tabel CRM `gtm_leads`.
     * Jika NPSN sudah ada di CRM, hanya memperbarui kontak/siswa yang sebelumnya kosong dan menghitung ulang skor.
     *
     * @param list<array<string, mixed>> $schools
     *
     * @return array{added: int, updated: int, skipped: int}
     */
    public static function syncSchoolsToCrm(array $schools, int $assignedUserId = 0): array
    {
        $db    = \Config\Database::connect();
        $now   = date('Y-m-d H:i:s');
        $added = 0;
        $upd   = 0;
        $skip  = 0;

        if ($assignedUserId <= 0) {
            $firstUser      = $db->table('gtm_users')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();
            $assignedUserId = (int) ($firstUser['id'] ?? 1);
        }

        foreach ($schools as $sc) {
            $npsn = trim((string) ($sc['npsn'] ?? ''));
            if ($npsn === '' && trim((string) ($sc['nama_sekolah'] ?? '')) === '') {
                $skip++;
                continue;
            }

            $existing = $npsn !== ''
                ? $db->table('gtm_leads')->where('npsn', $npsn)->get()->getRowArray()
                : null;

            $students = max(0, (int) ($sc['jumlah_siswa'] ?? 0));
            $jabatan  = trim((string) ($sc['jabatan'] ?? ''));
            $kontak   = trim((string) ($sc['nama_kontak'] ?? ''));
            $phone    = self::normalizePhone((string) ($sc['telepon_wa'] ?? ''));
            $email    = strtolower(trim((string) ($sc['email'] ?? '')));
            $statusSk = (string) ($sc['status_label'] ?? 'Swasta');
            $rawNote  = trim((string) ($sc['catatan_pain'] ?? ''));
            $noteSave = $rawNote !== '' ? $rawNote : ('Ditarik dari Database Nasional (NPSN ' . $npsn . ').');

            if (is_array($existing)) {
                $mergedStudents = ! empty($existing['jumlah_siswa']) ? (int) $existing['jumlah_siswa'] : ($students > 0 ? $students : null);
                $mergedKontak   = trim((string) ($existing['nama_kontak'] ?? '')) !== '' ? (string) $existing['nama_kontak'] : $kontak;
                $mergedJabatan  = trim((string) ($existing['jabatan'] ?? '')) !== '' ? (string) $existing['jabatan'] : $jabatan;
                $mergedPhone    = trim((string) ($existing['telepon_wa'] ?? '')) !== '' ? (string) $existing['telepon_wa'] : $phone;
                $mergedEmail    = trim((string) ($existing['email'] ?? '')) !== '' ? (string) $existing['email'] : $email;
                $mergedNote     = trim((string) ($existing['catatan_pain'] ?? '')) !== '' ? (string) $existing['catatan_pain'] : $noteSave;

                $hasNewData = ($mergedPhone !== (string) ($existing['telepon_wa'] ?? ''))
                    || ($mergedEmail !== (string) ($existing['email'] ?? ''))
                    || ($mergedStudents !== ($existing['jumlah_siswa'] !== null ? (int) $existing['jumlah_siswa'] : null))
                    || ($mergedKontak !== (string) ($existing['nama_kontak'] ?? ''))
                    || ($mergedJabatan !== (string) ($existing['jabatan'] ?? ''));

                if (! $hasNewData) {
                    $skip++;
                    continue;
                }

                $scored = self::scoreLead([
                    'jenjang'        => (string) ($existing['jenjang'] ?? $sc['jenjang'] ?? ''),
                    'status_sekolah' => (string) ($existing['status_sekolah'] ?? $statusSk),
                    'jumlah_siswa'   => (int) ($mergedStudents ?? 0),
                    'jabatan'        => $mergedJabatan,
                    'telepon_wa'     => $mergedPhone,
                    'email'          => $mergedEmail,
                    'catatan_pain'   => $mergedNote,
                ]);

                $db->table('gtm_leads')->where('id', (int) $existing['id'])->update([
                    'jumlah_siswa' => $mergedStudents,
                    'nama_kontak'  => $mergedKontak !== '' ? $mergedKontak : null,
                    'jabatan'      => $mergedJabatan !== '' ? $mergedJabatan : null,
                    'persona'      => $scored['persona'],
                    'telepon_wa'   => $mergedPhone !== '' ? $mergedPhone : null,
                    'email'        => $mergedEmail !== '' ? $mergedEmail : null,
                    'catatan_pain' => $mergedNote,
                    'skor'         => $scored['skor'],
                    'prioritas'    => $scored['prioritas'],
                    'updated_at'   => $now,
                ]);
                $upd++;
                continue;
            }

            $scored = self::scoreLead([
                'jenjang'        => (string) ($sc['jenjang'] ?? ''),
                'status_sekolah' => $statusSk,
                'jumlah_siswa'   => $students,
                'jabatan'        => $jabatan,
                'telepon_wa'     => $phone,
                'email'          => $email,
                'catatan_pain'   => $noteSave,
            ]);

            $db->table('gtm_leads')->insert([
                'npsn'                 => $npsn !== '' ? $npsn : null,
                'nama_sekolah'         => mb_substr((string) $sc['nama_sekolah'], 0, 180),
                'jenjang'              => mb_substr((string) ($sc['jenjang'] ?? 'SMA'), 0, 20),
                'status_sekolah'       => $statusSk,
                'provinsi'             => (string) ($sc['propinsi'] ?? ''),
                'kota'                 => (string) ($sc['kabupaten_kota'] ?? ''),
                'kecamatan'            => (string) ($sc['kecamatan'] ?? ''),
                'alamat'               => (string) ($sc['alamat_jalan'] ?? ''),
                'jumlah_siswa'         => $students > 0 ? $students : null,
                'nama_kontak'          => $kontak !== '' ? $kontak : null,
                'jabatan'              => $jabatan !== '' ? $jabatan : null,
                'persona'              => $scored['persona'],
                'telepon_wa'           => $phone !== '' ? $phone : null,
                'email'                => $email !== '' ? $email : null,
                'catatan_pain'         => $noteSave,
                'skor'                 => $scored['skor'],
                'prioritas'            => $scored['prioritas'],
                'pipeline_stage'       => 'BELUM_DIHUBUNGI',
                'assigned_gtm_user_id' => $assignedUserId,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
            $added++;
        }

        return ['added' => $added, 'updated' => $upd, 'skipped' => $skip];
    }
}
