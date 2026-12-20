<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Layanan terpusat untuk Import Data Guru berbasis Excel (.xlsx/.xls) & CSV:
 * download template sesuai seluruh kolom penting Anjana Guru, auto-detect sinonim header,
 * normalisasi NIK/NIP otomatis per sekolah, bank resmi Indonesia, gaji, pendidikan, dan batch insert.
 */
class GuruImportService
{
    public const TEMPLATE_COLUMNS = [
        'nama_lengkap',
        'nip',
        'kode_tipe',
        'tahun_masuk',
        'no_hp',
        'alamat',
        'nama_bank',
        'no_rekening',
        'gaji_pokok',
        'pendidikan_terakhir',
        'ringkasan_cv',
        'status',
    ];

    /** @var array<string, array<int, string>> */
    public const HEADER_SYNONYMS = [
        'nama_lengkap' => [
            'nama_lengkap',
            'nama_guru',
            'nama',
            'nama_lengkap_gelar',
            'nama_dan_gelar',
            'tenaga_pendidik',
            'pendidik',
            'guru',
            'teacher_name',
            'full_name',
            'name',
        ],
        'nip' => [
            'nip',
            'nik',
            'nuptk',
            'nip_guru',
            'nik_guru',
            'no_induk',
            'nomor_induk',
            'nomor_induk_pegawai',
            'id_guru',
        ],
        'kode_tipe' => [
            'kode_tipe',
            'tipe_guru',
            'tipe',
            'jenis_guru',
            'status_kepegawaian',
            'kepegawaian',
        ],
        'tahun_masuk' => [
            'tahun_masuk',
            'thn_masuk',
            'tahun_bergabung',
            'tahun',
            'year',
        ],
        'no_hp' => [
            'no_hp',
            'hp',
            'no_wa',
            'wa',
            'whatsapp',
            'telepon',
            'telp',
            'no_telp',
            'kontak',
        ],
        'alamat' => [
            'alamat',
            'alamat_lengkap',
            'domisili',
            'address',
        ],
        'nama_bank' => [
            'nama_bank',
            'bank',
            'bank_penggajian',
        ],
        'no_rekening' => [
            'no_rekening',
            'no_rek',
            'rekening',
            'bank_account',
            'norek',
            'nomor_rekening',
        ],
        'gaji_pokok' => [
            'gaji_pokok',
            'gaji',
            'gaji_guru',
            'nominal_gaji',
            'gapok',
            'salary',
        ],
        'pendidikan_terakhir' => [
            'pendidikan_terakhir',
            'pendidikan',
            'ijazah',
            'ijazah_terakhir',
            'jenjang_pendidikan',
            'education',
        ],
        'ringkasan_cv' => [
            'ringkasan_cv',
            'cv',
            'ringkasan',
            'pengalaman',
            'keahlian',
            'profil_cv',
        ],
        'status' => [
            'status',
            'status_guru',
            'keaktifan',
        ],
    ];

    /**
     * @param array<int, string>    $headers
     * @param array<string, string> $manualOverrides
     *
     * @return array{mapping: array<string, ?string>, needsManualMapping: bool, headerLabels: array<string, string>}
     */
    public static function detectColumnMapping(array $headers, array $manualOverrides = []): array
    {
        return SpreadsheetTemplateHelper::detectColumnMapping(
            self::TEMPLATE_COLUMNS,
            self::HEADER_SYNONYMS,
            $headers,
            $manualOverrides,
            static function (string $field, string $normKey): bool {
                if ($field === 'nama_lengkap') {
                    return str_contains($normKey, 'nama') && ! str_contains($normKey, 'bank');
                }
                if ($field === 'nip') {
                    return str_contains($normKey, 'nip') || str_contains($normKey, 'nuptk');
                }
                if ($field === 'no_rekening') {
                    return str_contains($normKey, 'rekening') || str_contains($normKey, 'norek');
                }
                if ($field === 'gaji_pokok') {
                    return str_contains($normKey, 'gaji');
                }
                if ($field === 'pendidikan_terakhir') {
                    return str_contains($normKey, 'pendidikan') || str_contains($normKey, 'ijazah');
                }

                return false;
            },
            'nama_lengkap'
        );
    }

    public static function normalizeTeacherType(?string $raw): string
    {
        $val = strtoupper(trim((string) $raw));
        if ($val === '') {
            return '';
        }

        if (in_array($val, ['GT', 'GURU TETAP', 'TETAP'], true)) {
            return 'GT';
        }
        if (in_array($val, ['GTT', 'GURU TIDAK TETAP', 'HONORER', 'HONOR'], true)) {
            return 'GTT';
        }
        if (in_array($val, ['GP', 'GURU PENGGANTI', 'KONTRAK', 'PENGGANTI'], true)) {
            return 'GP';
        }
        if (in_array($val, ['KH', 'KARYAWAN', 'STAF', 'STAFF', 'TENDIK'], true)) {
            return 'KH';
        }

        return GuruCatalog::normalizeKodeTipe($val);
    }

    public static function normalizeEducation(?string $raw): string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }

        $upper = strtoupper(preg_replace('/\s+/', ' ', $val) ?? $val);
        foreach (GuruCatalog::educations() as $edu) {
            if (strtoupper($edu) === $upper) {
                return $edu;
            }
        }

        if (preg_match('/^(S1|D4|D-IV)\b/i', $upper) === 1 || str_contains($upper, 'SARJANA') || $upper === 'D4/S1') {
            return 'D4 / S1';
        }
        if (preg_match('/^S2\b/i', $upper) === 1 || str_contains($upper, 'MAGISTER') || str_contains($upper, 'PASCA')) {
            return 'S2';
        }
        if (preg_match('/^S3\b/i', $upper) === 1 || str_contains($upper, 'DOKTOR')) {
            return 'S3';
        }
        if (preg_match('/^D3\b/i', $upper) === 1 || str_contains($upper, 'DIPLOMA 3')) {
            return 'D3';
        }
        if (preg_match('/^D2\b/i', $upper) === 1 || str_contains($upper, 'DIPLOMA 2')) {
            return 'D2';
        }
        if (preg_match('/^D1\b/i', $upper) === 1 || str_contains($upper, 'DIPLOMA 1')) {
            return 'D1';
        }
        if (preg_match('/^(SMA|SMK|MA|SLTA)\b/i', $upper) === 1) {
            return 'SMA/SMK Sederajat';
        }

        return mb_substr($val, 0, 100);
    }

    /**
     * Parse nominal gaji (mendukung "4500000", "4.500.000", "Rp 4.500.000,00", "4,500,000").
     *
     * @return array{value: ?float, valid: bool}
     */
    public static function normalizeSalary(?string $raw): array
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return ['value' => null, 'valid' => true];
        }

        $clean = preg_replace('/(rp|idr|\s)/i', '', $val) ?? '';
        if ($clean === '') {
            return ['value' => null, 'valid' => true];
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $clean) === 1) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $clean) === 1) {
            $clean = str_replace(',', '', $clean);
        } else {
            $clean = str_replace(',', '.', $clean);
        }

        if (! is_numeric($clean)) {
            return ['value' => null, 'valid' => false];
        }

        $num = round((float) $clean, 2);
        if ($num < 0) {
            return ['value' => null, 'valid' => false];
        }

        return ['value' => $num, 'valid' => true];
    }

    public static function normalizeStatus(?string $raw): string
    {
        $val = strtolower(trim((string) $raw));
        if (in_array($val, ['nonaktif', 'non aktif', 'inactive', 'tidak aktif', '0'], true)) {
            return 'nonaktif';
        }

        return 'aktif';
    }

    public static function buildCsvTemplate(): string
    {
        return SpreadsheetTemplateHelper::buildCsvFromMatrix(self::templateMatrix());
    }

    public static function buildXlsxTemplate(): ?string
    {
        return SpreadsheetTemplateHelper::buildXlsxFromMatrix(self::templateMatrix(), 'Template Guru Anjana');
    }

    /**
     * @param array<int, string>                $headers
     * @param array<int, array<string, string>> $rawRows
     * @param array<string, ?string>            $mapping
     *
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     validRows: array<int, array<string, mixed>>,
     *     totalCount: int,
     *     validCount: int,
     *     invalidCount: int,
     *     quotaExceededCount: int
     * }
     */
    public static function buildPreview(
        BaseConnection $db,
        int $schoolId,
        array $headers,
        array $rawRows,
        array $mapping
    ): array {
        $existingTeachers = $db->table('guru')
            ->select('nip, nama')
            ->where('school_id', $schoolId)
            ->get()
            ->getResultArray();

        $existingNipSet  = [];
        $existingNameSet = [];
        foreach ($existingTeachers as $t) {
            $eNip = trim((string) ($t['nip'] ?? ''));
            if ($eNip !== '') {
                $existingNipSet[strtolower($eNip)] = true;
            }
            $eNama = self::normalizePersonName((string) ($t['nama'] ?? ''));
            if ($eNama !== '') {
                $existingNameSet[$eNama] = true;
            }
        }

        $schoolPrefix   = GuruCatalog::schoolNipPrefix($db, $schoolId);
        $quotaInfo      = SubscriptionService::checkEntityQuota($schoolId, 'guru');
        $quotaRemaining = $quotaInfo['limit'] === null
            ? null
            : max(0, (int) $quotaInfo['limit'] - (int) $quotaInfo['used']);

        $seenNip            = $existingNipSet;
        $seenNameWithoutNip = $existingNameSet;
        $prefixCursors      = [];
        $previewRows        = [];
        $validRows          = [];
        $invalidRows        = [];
        $invalidCount       = 0;
        $quotaExceededCount = 0;

        $colNama   = $mapping['nama_lengkap'] ?? null;
        $colNip    = $mapping['nip'] ?? null;
        $colTipe   = $mapping['kode_tipe'] ?? null;
        $colTahun  = $mapping['tahun_masuk'] ?? null;
        $colHp     = $mapping['no_hp'] ?? null;
        $colAlamat = $mapping['alamat'] ?? null;
        $colBank   = $mapping['nama_bank'] ?? null;
        $colRek    = $mapping['no_rekening'] ?? null;
        $colGaji   = $mapping['gaji_pokok'] ?? null;
        $colPend   = $mapping['pendidikan_terakhir'] ?? null;
        $colCv     = $mapping['ringkasan_cv'] ?? null;
        $colStatus = $mapping['status'] ?? null;

        foreach ($rawRows as $idx => $raw) {
            $rowNumber = $idx + 2;

            $nama       = $colNama !== null ? mb_substr(trim((string) ($raw[$colNama] ?? '')), 0, 120) : '';
            $nipInput   = $colNip !== null ? SpreadsheetTemplateHelper::normalizeCodeCell((string) ($raw[$colNip] ?? ''), 50) : '';
            $kodeTipe   = $colTipe !== null ? self::normalizeTeacherType((string) ($raw[$colTipe] ?? '')) : '';
            $tahunRaw   = $colTahun !== null ? trim((string) ($raw[$colTahun] ?? '')) : '';
            $tahunMasuk = GuruCatalog::normalizeTahunMasuk($tahunRaw);
            $noHp       = $colHp !== null ? SpreadsheetTemplateHelper::normalizePhone((string) ($raw[$colHp] ?? '')) : '';
            $alamat     = $colAlamat !== null ? mb_substr(trim((string) ($raw[$colAlamat] ?? '')), 0, 1000) : '';
            $bankRaw    = $colBank !== null ? trim((string) ($raw[$colBank] ?? '')) : '';
            $namaBank   = $bankRaw !== '' ? mb_substr(GuruCatalog::normalizeSelectedBank($bankRaw), 0, 60) : '';
            $noRek      = $colRek !== null ? SpreadsheetTemplateHelper::normalizeCodeCell((string) ($raw[$colRek] ?? ''), 40) : '';
            $gajiRaw    = $colGaji !== null ? trim((string) ($raw[$colGaji] ?? '')) : '';
            $gajiRes    = self::normalizeSalary($gajiRaw);
            $pendidikan = $colPend !== null ? self::normalizeEducation((string) ($raw[$colPend] ?? '')) : '';
            $ringkasan  = $colCv !== null ? mb_substr(trim((string) ($raw[$colCv] ?? '')), 0, 3000) : '';
            $status     = self::normalizeStatus($colStatus !== null ? (string) ($raw[$colStatus] ?? '') : '');

            $errors = [];
            if ($nama === '') {
                $errors[] = 'Nama lengkap guru wajib diisi.';
            }
            if ($noRek !== '' && preg_match('/^[0-9\-\s]+$/', $noRek) !== 1) {
                $errors[] = 'No. rekening "' . $noRek . '" hanya boleh angka, spasi, atau tanda hubung.';
            }
            if (! $gajiRes['valid']) {
                $errors[] = 'Nominal gaji pokok tidak valid.';
            }

            if ($nipInput !== '') {
                if (isset($seenNip[strtolower($nipInput)])) {
                    $errors[] = 'NIK/NIP "' . $nipInput . '" sudah terdaftar / duplikat.';
                }
            } elseif ($nama !== '' && isset($seenNameWithoutNip[self::normalizePersonName($nama)])) {
                $errors[] = 'Guru bernama "' . $nama . '" sudah ada (isi NIP unik jika berbeda orang).';
            }

            if ($errors === [] && $quotaRemaining !== null && count($validRows) >= $quotaRemaining) {
                $errors[] = 'Melebihi batas kuota paket guru aktif (' . $quotaInfo['limit'] . ' guru).';
                $quotaExceededCount++;
            }

            $isValid   = $errors === [];
            $isAutoNip = false;
            $finalNip  = $nipInput;

            if ($isValid) {
                if ($finalNip === '') {
                    $finalNip  = self::allocateNextBatchNip($db, $schoolId, $schoolPrefix, $tahunMasuk, $kodeTipe, $seenNip, $prefixCursors);
                    $isAutoNip = true;
                } else {
                    $seenNip[strtolower($finalNip)] = true;
                }

                if ($nama !== '') {
                    $seenNameWithoutNip[self::normalizePersonName($nama)] = true;
                }
            }

            $rowEntry = [
                'row_number'          => $rowNumber,
                'nama'                => $nama,
                'nip'                 => $finalNip,
                'nip_input'           => $nipInput,
                'nip_auto'            => $isAutoNip,
                'kode_tipe'           => $kodeTipe,
                'tahun_masuk'         => $isAutoNip || $tahunRaw !== '' ? $tahunMasuk : null,
                'tahun_raw'           => $tahunRaw,
                'no_hp'               => $noHp,
                'alamat'              => $alamat,
                'nama_bank'           => $namaBank,
                'no_rekening'         => $noRek,
                'gaji_pokok'          => $gajiRes['valid'] ? $gajiRes['value'] : null,
                'gaji_raw'            => $gajiRaw,
                'pendidikan_terakhir' => $pendidikan,
                'ringkasan_cv'        => $ringkasan,
                'status'              => $status,
                'valid'               => $isValid,
                'errors'              => $errors,
            ];

            $previewRows[] = $rowEntry;
            if ($isValid) {
                $validRows[] = $rowEntry;
            } else {
                $invalidRows[] = $rowEntry;
                $invalidCount++;
            }
        }

        return [
            'rows'               => $previewRows,
            'validRows'          => $validRows,
            'invalidRows'        => $invalidRows,
            'totalCount'         => count($previewRows),
            'validCount'         => count($validRows),
            'invalidCount'       => $invalidCount,
            'quotaExceededCount' => $quotaExceededCount,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $validRows
     *
     * @return array{imported: int, skipped: int, errors: array<int, string>}
     */
    public static function executeBatchImport(BaseConnection $db, int $schoolId, array $validRows): array
    {
        if ($validRows === []) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => []];
        }

        $activeIncoming = count(array_filter($validRows, static fn ($r): bool => self::normalizeStatus((string) ($r['status'] ?? 'aktif')) === 'aktif'));
        if ($activeIncoming > 0) {
            $quotaCheck = SubscriptionService::checkEntityQuota($schoolId, 'guru', null, $activeIncoming);
            if (! $quotaCheck['allowed']) {
                return [
                    'imported'    => 0,
                    'skipped'     => count($validRows),
                    'skippedRows' => $validRows,
                    'errors'      => [$quotaCheck['message']],
                ];
            }
        }

        $schoolPrefix = GuruCatalog::schoolNipPrefix($db, $schoolId);
        $existingRows = $db->table('guru')
            ->select('nip')
            ->where('school_id', $schoolId)
            ->get()
            ->getResultArray();

        $usedNip = [];
        foreach ($existingRows as $er) {
            $n = trim((string) ($er['nip'] ?? ''));
            if ($n !== '') {
                $usedNip[strtolower($n)] = true;
            }
        }

        $prefixCursors = [];
        $now           = date('Y-m-d H:i:s');
        $imported      = 0;
        $skipped       = 0;
        $skippedRows   = [];
        $errors        = [];

        $db->transBegin();

        foreach ($validRows as $row) {
            $nama    = trim((string) ($row['nama'] ?? ''));
            $nip     = SpreadsheetTemplateHelper::normalizeCodeCell((string) ($row['nip'] ?? ''), 50);
            $wasAuto = ! empty($row['nip_auto']);
            $tipe    = self::normalizeTeacherType((string) ($row['kode_tipe'] ?? ''));
            $tahun   = ! empty($row['tahun_masuk']) ? GuruCatalog::normalizeTahunMasuk($row['tahun_masuk']) : (int) date('Y');

            if ($nama === '') {
                $skipped++;
                $row['errors'] = ['Nama lengkap guru wajib diisi.'];
                $skippedRows[] = $row;
                continue;
            }

            if ($wasAuto || $nip === '' || isset($usedNip[strtolower($nip)])) {
                if (! $wasAuto && $nip !== '' && isset($usedNip[strtolower($nip)])) {
                    $skipped++;
                    $msg           = 'NIK/NIP "' . $nip . '" sudah dipakai.';
                    $errors[]      = 'Baris ' . ($row['row_number'] ?? '?') . ': ' . $msg;
                    $row['errors'] = [$msg];
                    $skippedRows[] = $row;
                    continue;
                }
                $nip = self::allocateNextBatchNip($db, $schoolId, $schoolPrefix, $tahun, $tipe, $usedNip, $prefixCursors);
            } else {
                $usedNip[strtolower($nip)] = true;
            }

            $noHp       = trim((string) ($row['no_hp'] ?? ''));
            $alamat     = trim((string) ($row['alamat'] ?? ''));
            $namaBank   = trim((string) ($row['nama_bank'] ?? ''));
            $noRek      = trim((string) ($row['no_rekening'] ?? ''));
            $gaji       = $row['gaji_pokok'] !== null ? round((float) $row['gaji_pokok'], 2) : null;
            $pendidikan = trim((string) ($row['pendidikan_terakhir'] ?? ''));
            $ringkasan  = trim((string) ($row['ringkasan_cv'] ?? ''));
            $status     = self::normalizeStatus((string) ($row['status'] ?? 'aktif'));

            try {
                $db->query('SAVEPOINT sp_import_guru');
                $db->table('guru')->insert([
                    'school_id'           => $schoolId,
                    'user_id'             => null,
                    'nip'                 => $nip !== '' ? $nip : null,
                    'kode_tipe'           => $tipe !== '' ? $tipe : null,
                    'tahun_masuk'         => $wasAuto || ! empty($row['tahun_masuk']) ? $tahun : null,
                    'nama'                => mb_substr($nama, 0, 120),
                    'no_hp'               => $noHp !== '' ? mb_substr($noHp, 0, 20) : null,
                    'alamat'              => $alamat !== '' ? mb_substr($alamat, 0, 1000) : null,
                    'nama_bank'           => $namaBank !== '' ? mb_substr($namaBank, 0, 60) : null,
                    'no_rekening'         => $noRek !== '' ? mb_substr($noRek, 0, 40) : null,
                    'gaji_pokok'          => $gaji,
                    'pendidikan_terakhir' => $pendidikan !== '' ? mb_substr($pendidikan, 0, 100) : null,
                    'ringkasan_cv'        => $ringkasan !== '' ? mb_substr($ringkasan, 0, 3000) : null,
                    'status'              => $status,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
                $imported++;
                $db->query('RELEASE SAVEPOINT sp_import_guru');
            } catch (\Throwable $e) {
                try {
                    $db->query('ROLLBACK TO SAVEPOINT sp_import_guru');
                } catch (\Throwable $ignored) {
                }
                log_message('error', '[GuruImportService] Gagal simpan baris: ' . $e->getMessage());
                $skipped++;
                $msg           = 'Gagal disimpan (data duplikat atau melebihi batas panjang kolom).';
                $errors[]      = 'Baris ' . ($row['row_number'] ?? '?') . ' (' . $nama . '): ' . $msg;
                $row['errors'] = [$msg];
                $skippedRows[] = $row;
            }
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return [
                'imported'    => 0,
                'skipped'     => count($validRows),
                'skippedRows' => $validRows,
                'errors'      => ['Transaksi database import guru dibatalkan.'],
            ];
        }

        $db->transCommit();

        return [
            'imported'    => $imported,
            'skipped'     => $skipped,
            'skippedRows' => $skippedRows,
            'errors'      => $errors,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $failedRows
     *
     * @return array<int, array<int, string>>
     */
    public static function buildFailedRowsMatrix(array $failedRows): array
    {
        return SpreadsheetTemplateHelper::buildFailedRowsMatrix(
            self::TEMPLATE_COLUMNS,
            $failedRows,
            static function (array $row): array {
                $nipVal   = isset($row['nip_input']) ? (string) $row['nip_input'] : (string) ($row['nip'] ?? '');
                $tahunVal = isset($row['tahun_raw']) && $row['tahun_raw'] !== ''
                    ? (string) $row['tahun_raw']
                    : (! empty($row['tahun_masuk']) ? (string) $row['tahun_masuk'] : '');
                $gajiVal  = isset($row['gaji_pokok']) && $row['gaji_pokok'] !== null
                    ? (string) (float) $row['gaji_pokok']
                    : (string) ($row['gaji_raw'] ?? '');

                return [
                    (string) ($row['nama'] ?? ''),
                    $nipVal,
                    (string) ($row['kode_tipe'] ?? ''),
                    $tahunVal,
                    (string) ($row['no_hp'] ?? ''),
                    (string) ($row['alamat'] ?? ''),
                    (string) ($row['nama_bank'] ?? ''),
                    (string) ($row['no_rekening'] ?? ''),
                    $gajiVal,
                    (string) ($row['pendidikan_terakhir'] ?? ''),
                    (string) ($row['ringkasan_cv'] ?? ''),
                    (string) ($row['status'] ?? 'aktif'),
                ];
            }
        );
    }

    /**
     * @param array<string, bool> $seenNip
     * @param array<string, int>  $prefixCursors
     */
    private static function allocateNextBatchNip(
        BaseConnection $db,
        int $schoolId,
        string $schoolPrefix,
        int $tahunMasuk,
        string $kodeTipe,
        array &$seenNip,
        array &$prefixCursors
    ): string {
        $fullPrefix = $kodeTipe !== ''
            ? ($schoolPrefix . '-' . $tahunMasuk . '-' . $kodeTipe . '-')
            : ($schoolPrefix . '-' . $tahunMasuk . '-');

        if (! isset($prefixCursors[$fullPrefix])) {
            $seed = GuruCatalog::generateNextNip($db, $schoolId, $tahunMasuk, $kodeTipe, $schoolPrefix);
            $seq  = 0;
            if (preg_match('/-(\d+)$/', $seed, $m) === 1) {
                $seq = max(0, (int) $m[1] - 1);
            }
            $prefixCursors[$fullPrefix] = $seq;
        }

        do {
            $prefixCursors[$fullPrefix]++;
            $candidate = sprintf('%s%04d', $fullPrefix, $prefixCursors[$fullPrefix]);
            $key       = strtolower($candidate);
        } while (isset($seenNip[$key]));

        $seenNip[$key] = true;

        return $candidate;
    }

    private static function normalizePersonName(string $name): string
    {
        return preg_replace('/\s+/', ' ', strtolower(trim($name))) ?? '';
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function templateMatrix(): array
    {
        return [
            self::TEMPLATE_COLUMNS,
            ['Drs. Hendra Wijaya, M.Pd.', '', 'GT', date('Y'), '081234567801', 'Jl. Pendidikan No. 12', 'BCA', '1234567890', '5500000', 'S2', '10 tahun mengajar Matematika SMA, wali kelas.', 'aktif'],
            ['Rina Kartika, S.Pd.', '', 'GTT', date('Y'), '085612345602', 'Jl. Kenanga No. 8', 'BSI', '7001234567', '3800000', 'D4 / S1', 'Sertifikasi Bahasa Inggris & pembina ekstra.', 'aktif'],
        ];
    }
}
