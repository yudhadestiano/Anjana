<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Katalog terpusat untuk daftar resmi bank Indonesia, tingkat pendidikan standar,
 * dan generator NIP internal guru berbasis tenant/sekolah.
 */
class GuruCatalog
{
    /**
     * Daftar bank Indonesia dikelompokkan untuk Select2 agar mudah dicari dan dipilih.
     *
     * @return array<string, array<int, string>>
     */
    public static function bankGroups(): array
    {
        return [
            'Bank Nasional & Syariah' => [
                'BCA',
                'Mandiri',
                'BNI',
                'BRI',
                'BSI (Bank Syariah Indonesia)',
                'BTN',
                'CIMB Niaga',
                'Bank Danamon',
                'Bank Permata',
                'OCBC NISP',
                'Panin Bank',
                'Maybank Indonesia',
                'Bank Mega',
                'Bank Sinarmas',
                'Bank Muamalat',
                'Bank Bukopin (KB Bank)',
                'Bank Victoria',
                'Bank Mayapada',
                'BCA Syariah',
                'Bank Mega Syariah',
                'BTPN Syariah',
            ],
            'Bank Digital' => [
                'Bank Jago',
                'SeaBank',
                'Jenius / BTPN',
                'Allo Bank',
                'Bank Neo Commerce (BNC)',
                'Blu by BCA Digital',
                'Superbank',
                'Krom Bank',
            ],
            'BPD (Bank Pembangunan Daerah)' => [
                'Bank DKI',
                'Bank BJB (Jawa Barat & Banten)',
                'Bank Jateng',
                'Bank Jatim',
                'Bank DIY',
                'Bank Bali',
                'Bank Sumut',
                'Bank Nagari (Sumbar)',
                'Bank Riau Kepri Syariah',
                'Bank Sumsel Babel',
                'Bank Lampung',
                'Bank Jambi',
                'Bank Bengkulu',
                'Bank Kalbar',
                'Bank Kaltimtara',
                'Bank Kalsel',
                'Bank Kalteng',
                'Bank Kaltara',
                'Bank Sulselbar',
                'Bank SulutGo',
                'Bank Sulteng',
                'Bank Sultra',
                'Bank NTB Syariah',
                'Bank NTT',
                'Bank Maluku Malut',
                'Bank Papua',
                'Bank Aceh Syariah',
                'Bank BJB Syariah',
                'Bank Banten',
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allBanks(): array
    {
        $all = [];
        foreach (self::bankGroups() as $items) {
            foreach ($items as $bank) {
                $all[] = $bank;
            }
        }

        return $all;
    }

    /**
     * Memetakan nama bank lama (mis. "BSI") ke label standar baru tanpa kehilangan data tersimpan.
     */
    public static function normalizeSelectedBank(?string $value): string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return '';
        }

        $aliases = [
            'bsi'                     => 'BSI (Bank Syariah Indonesia)',
            'bank syariah indonesia'  => 'BSI (Bank Syariah Indonesia)',
            'bjb'                     => 'Bank BJB (Jawa Barat & Banten)',
            'bank bjb'                => 'Bank BJB (Jawa Barat & Banten)',
            'btpn'                    => 'Jenius / BTPN',
            'jenius'                  => 'Jenius / BTPN',
            'ocbc'                    => 'OCBC NISP',
            'cimb'                    => 'CIMB Niaga',
            'danamon'                 => 'Bank Danamon',
            'permata'                 => 'Bank Permata',
            'muamalat'                => 'Bank Muamalat',
            'sinarmas'                => 'Bank Sinarmas',
            'mega'                    => 'Bank Mega',
            'jago'                    => 'Bank Jago',
            'maybank'                 => 'Maybank Indonesia',
            'panin'                   => 'Panin Bank',
        ];

        $lower = strtolower($trimmed);
        if (isset($aliases[$lower])) {
            return $aliases[$lower];
        }

        foreach (self::allBanks() as $bank) {
            if (strtolower($bank) === $lower) {
                return $bank;
            }
        }

        return $trimmed;
    }

    /**
     * Daftar tingkat pendidikan terakhir standar.
     *
     * @return array<int, string>
     */
    public static function educations(): array
    {
        return [
            'SMA/SMK Sederajat',
            'D1',
            'D2',
            'D3',
            'D4 / S1',
            'S2',
            'S3',
        ];
    }

    /**
     * Daftar tipe kepegawaian guru opsional untuk segmen [KODE_TIPE] pada NIK/ID Guru.
     *
     * @return array<string, string>
     */
    public static function teacherTypes(): array
    {
        return [
            ''    => 'Tanpa Tipe (Format Umum)',
            'GT'  => 'GT — Guru Tetap',
            'GTT' => 'GTT — Guru Tidak Tetap / Honorer',
            'GP'  => 'GP — Guru Pengganti / Kontrak',
            'KH'  => 'KH — Karyawan / Tenaga Kependidikan',
        ];
    }

    public static function normalizeKodeTipe(?string $raw): string
    {
        $clean = strtoupper(trim((string) $raw));
        $clean = (string) preg_replace('/[^A-Z0-9]/', '', $clean);
        $clean = substr($clean, 0, 10);

        if ($clean === '') {
            return '';
        }

        $allowed = array_keys(self::teacherTypes());

        return in_array($clean, $allowed, true) ? $clean : '';
    }

    public static function sanitizeKodeSekolah(?string $customKode, BaseConnection $db, int $schoolId): string
    {
        $raw = strtoupper(trim((string) $customKode));
        $raw = (string) preg_replace('/[^A-Z0-9\-]/', '', $raw);
        $raw = trim($raw, '-');

        if ($raw !== '') {
            return substr($raw, 0, 15);
        }

        return self::schoolNipPrefix($db, $schoolId);
    }

    public static function schoolNipPrefix(BaseConnection $db, int $schoolId): string
    {
        $school = $db->table('schools')
            ->select('kode_sekolah, slug, nama_sekolah')
            ->where('id', $schoolId)
            ->get()
            ->getRowArray();

        $raw = strtoupper(trim((string) ($school['kode_sekolah'] ?? '')));
        $raw = (string) preg_replace('/[^A-Z0-9\-]/', '', $raw);
        $raw = trim($raw, '-');

        if ($raw === '') {
            $slug = strtoupper(trim((string) ($school['slug'] ?? $school['nama_sekolah'] ?? 'ANJ')));
            $slug = (string) preg_replace('/[^A-Z0-9]/', '', $slug);
            $raw  = substr($slug !== '' ? $slug : 'ANJ', 0, 4);
        }

        return substr($raw, 0, 15);
    }

    public static function normalizeTahunMasuk($rawYear): int
    {
        $year = (int) $rawYear;
        if ($year >= 1970 && $year <= 2099) {
            return $year;
        }

        return (int) date('Y');
    }

    /**
     * Menghasilkan NIK/ID Guru unik per tenant dengan format:
     * - [KODE_SEKOLAH]-[TAHUN_MASUK]-[KODE_TIPE]-[URUT_4_DIGIT] (jika kode_tipe dipilih)
     * - [KODE_SEKOLAH]-[TAHUN_MASUK]-[URUT_4_DIGIT] (jika kode_tipe kosong)
     */
    public static function generateNextNip(
        BaseConnection $db,
        int $schoolId,
        ?int $tahunMasuk = null,
        ?string $kodeTipe = null,
        ?string $customKodeSekolah = null,
        int $excludeId = 0
    ): string {
        $prefixCore = self::sanitizeKodeSekolah($customKodeSekolah, $db, $schoolId);
        $tahun      = self::normalizeTahunMasuk($tahunMasuk);
        $tipe       = self::normalizeKodeTipe($kodeTipe);

        $fullPrefix = $tipe !== ''
            ? ($prefixCore . '-' . $tahun . '-' . $tipe . '-')
            : ($prefixCore . '-' . $tahun . '-');

        $builder = $db->table('guru')
            ->select('nip')
            ->where('school_id', $schoolId)
            ->like('nip', $fullPrefix, 'after');
        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        $rows = $builder->get()->getResultArray();

        $maxSeq  = 0;
        $pattern = '/^' . preg_quote($fullPrefix, '/') . '(\d+)$/';
        foreach ($rows as $row) {
            $nip = (string) ($row['nip'] ?? '');
            if (preg_match($pattern, $nip, $m) === 1) {
                $num = (int) $m[1];
                if ($num > $maxSeq) {
                    $maxSeq = $num;
                }
            }
        }

        $seq = $maxSeq + 1;
        do {
            $candidate = sprintf('%s%04d', $fullPrefix, $seq);
            $chk       = $db->table('guru')
                ->where('school_id', $schoolId)
                ->where('nip', $candidate);
            if ($excludeId > 0) {
                $chk->where('id !=', $excludeId);
            }
            if ($chk->countAllResults() === 0) {
                return $candidate;
            }
            $seq++;
        } while ($seq < 99999);

        return sprintf('%s%04d', $fullPrefix, random_int(1000, 9999));
    }
}
