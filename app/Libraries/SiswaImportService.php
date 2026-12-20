<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;
use ZipArchive;

/**
 * Layanan terpusat untuk Import Data Siswa berbasis Excel (.xlsx/.xls) & CSV:
 * download template sesuai seluruh data penting Anjana, auto-detect sinonim header Indonesia,
 * normalisasi NIS, L/P, tanggal lahir & status, validasi preview per tenant, dan batch insert.
 */
class SiswaImportService
{
    public const TEMPLATE_COLUMNS = [
        'nama_lengkap',
        'nis',
        'nisn',
        'jenis_kelamin',
        'kelas',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'alamat',
        'nama_ortu',
        'no_hp_ortu',
        'email_ortu',
        'status',
    ];

    /** @var array<string, array<int, string>> */
    public const HEADER_SYNONYMS = [
        'nama_lengkap' => [
            'nama_lengkap',
            'nama_siswa',
            'nama',
            'nama_peserta_didik',
            'peserta_didik',
            'siswa',
            'student_name',
            'full_name',
            'name',
        ],
        'nis' => [
            'nis',
            'no_induk',
            'nomor_induk',
            'no_induk_siswa',
            'nomor_induk_siswa',
            'nis_siswa',
            'id_siswa',
        ],
        'nisn' => [
            'nisn',
            'nomor_induk_siswa_nasional',
            'no_nisn',
        ],
        'jenis_kelamin' => [
            'jenis_kelamin',
            'jk',
            'l_p',
            'lp',
            'kelamin',
            'gender',
            'sex',
        ],
        'kelas' => [
            'kelas',
            'rombel',
            'rombongan_belajar',
            'nama_kelas',
            'tingkat_kelas',
            'class',
        ],
        'tempat_lahir' => [
            'tempat_lahir',
            'tmp_lahir',
            'kota_lahir',
            'birth_place',
        ],
        'tanggal_lahir' => [
            'tanggal_lahir',
            'tgl_lahir',
            'dob',
            'date_of_birth',
        ],
        'agama' => [
            'agama',
            'religion',
        ],
        'alamat' => [
            'alamat',
            'alamat_lengkap',
            'domisili',
            'address',
        ],
        'nama_ortu' => [
            'nama_ortu',
            'nama_orang_tua',
            'orang_tua',
            'nama_wali',
            'wali_murid',
            'wali',
        ],
        'no_hp_ortu' => [
            'no_hp_ortu',
            'hp_ortu',
            'no_wa_ortu',
            'wa_ortu',
            'whatsapp_ortu',
            'telepon_ortu',
            'telp_ortu',
            'no_hp',
            'hp',
        ],
        'email_ortu' => [
            'email_ortu',
            'email_orang_tua',
            'email_wali',
            'email',
        ],
        'status' => [
            'status',
            'status_siswa',
            'keaktifan',
        ],
    ];

    public static function normalizeHeaderKey(string $header): string
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $clean = strtolower(trim($clean));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean) ?? $clean;

        return trim($clean, '_');
    }

    /**
     * Auto-detect pemetaan kolom berdasarkan sinonim umum Indonesia.
     * Hanya meminta input manual jika kolom wajib `nama_lengkap` belum terdeteksi.
     *
     * @param array<int, string>    $headers
     * @param array<string, string> $manualOverrides
     *
     * @return array{mapping: array<string, ?string>, needsManualMapping: bool, headerLabels: array<string, string>}
     */
    public static function detectColumnMapping(array $headers, array $manualOverrides = []): array
    {
        $normalizedIndex = [];
        $headerLabels    = [];
        foreach ($headers as $rawHeader) {
            $raw = (string) $rawHeader;
            if ($raw === '') {
                continue;
            }
            $norm = self::normalizeHeaderKey($raw);
            if ($norm !== '' && ! isset($normalizedIndex[$norm])) {
                $normalizedIndex[$norm] = $raw;
            }
            $headerLabels[$raw] = str_replace('_', ' ', $raw);
        }

        $mapping = [];
        $usedRaw = [];

        foreach (self::TEMPLATE_COLUMNS as $field) {
            $override = trim((string) ($manualOverrides[$field] ?? ''));
            if ($override !== '' && in_array($override, $headers, true)) {
                $mapping[$field] = $override;
                $usedRaw[]       = $override;
            } else {
                $mapping[$field] = null;
            }
        }

        foreach (self::TEMPLATE_COLUMNS as $field) {
            if ($mapping[$field] !== null) {
                continue;
            }

            foreach (self::HEADER_SYNONYMS[$field] as $synonym) {
                if (isset($normalizedIndex[$synonym]) && ! in_array($normalizedIndex[$synonym], $usedRaw, true)) {
                    $mapping[$field] = $normalizedIndex[$synonym];
                    $usedRaw[]       = $normalizedIndex[$synonym];
                    break;
                }
            }

            if ($mapping[$field] === null) {
                foreach ($normalizedIndex as $normKey => $rawKey) {
                    if (in_array($rawKey, $usedRaw, true)) {
                        continue;
                    }
                    if ($field === 'nama_lengkap' && str_contains($normKey, 'nama') && ! str_contains($normKey, 'kelas') && ! str_contains($normKey, 'ortu') && ! str_contains($normKey, 'ibu') && ! str_contains($normKey, 'ayah') && ! str_contains($normKey, 'wali')) {
                        $mapping[$field] = $rawKey;
                        $usedRaw[]       = $rawKey;
                        break;
                    }
                    if ($field === 'kelas' && (str_contains($normKey, 'kelas') || str_contains($normKey, 'rombel'))) {
                        $mapping[$field] = $rawKey;
                        $usedRaw[]       = $rawKey;
                        break;
                    }
                    if ($field === 'jenis_kelamin' && (str_contains($normKey, 'kelamin') || str_contains($normKey, 'gender') || $normKey === 'l_p')) {
                        $mapping[$field] = $rawKey;
                        $usedRaw[]       = $rawKey;
                        break;
                    }
                    if ($field === 'tanggal_lahir' && (str_contains($normKey, 'tgl_lahir') || str_contains($normKey, 'tanggal_lahir'))) {
                        $mapping[$field] = $rawKey;
                        $usedRaw[]       = $rawKey;
                        break;
                    }
                    if ($field === 'no_hp_ortu' && (str_contains($normKey, 'hp_ortu') || str_contains($normKey, 'wa_ortu') || str_contains($normKey, 'telp_ortu'))) {
                        $mapping[$field] = $rawKey;
                        $usedRaw[]       = $rawKey;
                        break;
                    }
                }
            }
        }

        return [
            'mapping'            => $mapping,
            'needsManualMapping' => $mapping['nama_lengkap'] === null,
            'headerLabels'       => $headerLabels,
        ];
    }

    public static function normalizeGender(?string $raw): ?string
    {
        $val = strtoupper(trim((string) $raw));
        if ($val === '') {
            return null;
        }

        $clean = preg_replace('/[^A-Z]/', '', $val) ?? $val;
        if (in_array($clean, ['L', 'LK', 'LAKI', 'LAKILAKI', 'PRIA', 'M', 'MALE', 'COWOK', 'PUTRA'], true)) {
            return 'L';
        }
        if (in_array($clean, ['P', 'PR', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE', 'CEWEK', 'PUTRI'], true)) {
            return 'P';
        }

        return null;
    }

    public static function normalizeCodeCell(?string $raw, int $maxLength = 30): string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        $val = ltrim($val, "'");
        if (preg_match('/^\d+\.0+$/', $val) === 1) {
            $val = preg_replace('/\.0+$/', '', $val) ?? $val;
        }

        return mb_substr(trim($val), 0, $maxLength);
    }

    /**
     * Normalisasi tanggal lahir (YYYY-MM-DD, DD/MM/YYYY, DD-MM-YYYY, atau Excel serial date).
     *
     * @return array{value: ?string, valid: bool}
     */
    public static function normalizeBirthDate(?string $raw): array
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return ['value' => null, 'valid' => true];
        }

        // Serial tanggal Excel (mis. 41043 -> 2012-05-14)
        if (preg_match('/^\d{4,5}(\.\d+)?$/', $val) === 1) {
            $serial = (int) floor((float) $val);
            if ($serial >= 15000 && $serial <= 70000) {
                $unix = ($serial - 25569) * 86400;

                return ['value' => gmdate('Y-m-d', $unix), 'valid' => true];
            }
        }

        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $val, $m) === 1) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return ['value' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'valid' => true];
            }
        }

        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $val, $m) === 1) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return ['value' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'valid' => true];
            }
        }

        // Format tahun 2 digit (mis. 14/05/12 -> 2012-05-14 atau 14/05/98 -> 1998-05-14)
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{2})$/', $val, $m) === 1) {
            $d  = (int) $m[1];
            $mo = (int) $m[2];
            $yy = (int) $m[3];
            $y  = $yy <= (int) date('y') ? (2000 + $yy) : (1900 + $yy);
            if (checkdate($mo, $d, $y)) {
                return ['value' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'valid' => true];
            }
        }

        // Format nama bulan Indonesia / Inggris (mis. 14 Mei 2012 atau 14-Agu-2012)
        if (preg_match('/^(\d{1,2})[\s\-\/]+([a-zA-Z]+)[\s\-\/]+(\d{4})$/u', $val, $m) === 1) {
            $monthMap = [
                'januari' => 1, 'jan' => 1, 'january' => 1,
                'februari' => 2, 'feb' => 2, 'february' => 2, 'pebruari' => 2,
                'maret' => 3, 'mar' => 3, 'march' => 3,
                'april' => 4, 'apr' => 4,
                'mei' => 5, 'may' => 5,
                'juni' => 6, 'jun' => 6, 'june' => 6,
                'juli' => 7, 'jul' => 7, 'july' => 7,
                'agustus' => 8, 'agu' => 8, 'ags' => 8, 'aug' => 8, 'august' => 8,
                'september' => 9, 'sep' => 9, 'sept' => 9,
                'oktober' => 10, 'okt' => 10, 'oct' => 10, 'october' => 10,
                'november' => 11, 'nov' => 11, 'nopember' => 11,
                'desember' => 12, 'des' => 12, 'dec' => 12, 'december' => 12,
            ];
            $moKey = strtolower($m[2]);
            if (isset($monthMap[$moKey])) {
                $d  = (int) $m[1];
                $mo = $monthMap[$moKey];
                $y  = (int) $m[3];
                if (checkdate($mo, $d, $y)) {
                    return ['value' => sprintf('%04d-%02d-%02d', $y, $mo, $d), 'valid' => true];
                }
            }
        }

        return ['value' => $val, 'valid' => false];
    }

    public static function normalizeStatus(?string $raw): string
    {
        $val = strtolower(trim((string) $raw));
        if (in_array($val, ['aktif', 'nonaktif', 'lulus', 'mutasi'], true)) {
            return $val;
        }
        if (in_array($val, ['active', 'ya', '1'], true)) {
            return 'aktif';
        }
        if (in_array($val, ['inactive', 'tidak aktif', 'non aktif', '0'], true)) {
            return 'nonaktif';
        }

        return 'aktif';
    }

    public static function normalizePhone(?string $raw): string
    {
        $val = ltrim(trim((string) $raw), "'");
        if ($val === '') {
            return '';
        }
        $clean = preg_replace('/[^0-9+]/', '', $val) ?? '';
        if (str_starts_with($clean, '8') && strlen($clean) >= 8) {
            $clean = '0' . $clean;
        }

        return mb_substr($clean, 0, 20);
    }

    public static function buildCsvTemplate(): string
    {
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        foreach (self::templateMatrix() as $row) {
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    public static function buildXlsxTemplate(): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'anjana_siswa_tpl_');
        if ($tmpFile === false) {
            return null;
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);

            return null;
        }

        $rows     = self::templateMatrix();
        $sheetXml = self::buildSheetXml($rows);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Template Siswa Anjana" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF6D28D9"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '</styleSheet>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary !== false ? $binary : null;
    }

    /**
     * @param array<int, string>                $headers
     * @param array<int, array<string, string>> $rawRows
     * @param array<string, ?string>            $mapping
     * @param array<string, mixed>|null         $tahunAktif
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
        array $mapping,
        ?array $tahunAktif
    ): array {
        $existingStudents = $db->table('siswa s')
            ->select('s.nis, s.nisn, s.nama, k.nama_kelas')
            ->join(
                'penempatan_kelas pk',
                'pk.siswa_id = s.id AND pk.school_id = s.school_id' . ($tahunAktif ? ' AND pk.tahun_ajaran_id = ' . (int) $tahunAktif['id'] : ''),
                'left'
            )
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->where('s.school_id', $schoolId)
            ->get()
            ->getResultArray();

        $existingNisSet       = [];
        $existingNisnSet      = [];
        $existingNameClassSet = [];
        $maxSeqForYear        = 0;
        $yearPrefix           = date('Y');
        $yearPattern          = '/^' . preg_quote($yearPrefix, '/') . '(\d{4,})$/';

        foreach ($existingStudents as $st) {
            $eNis = trim((string) ($st['nis'] ?? ''));
            if ($eNis !== '') {
                $existingNisSet[strtolower($eNis)] = true;
                if (preg_match($yearPattern, $eNis, $m) === 1) {
                    $num = (int) $m[1];
                    if ($num > $maxSeqForYear) {
                        $maxSeqForYear = $num;
                    }
                }
            }
            $eNisn = trim((string) ($st['nisn'] ?? ''));
            if ($eNisn !== '') {
                $existingNisnSet[strtolower($eNisn)] = true;
            }
            $eNama  = self::normalizePersonName((string) ($st['nama'] ?? ''));
            $eKelas = self::normalizeClassKey((string) ($st['nama_kelas'] ?? ''));
            if ($eNama !== '') {
                $existingNameClassSet[$eNama . '::' . $eKelas] = true;
            }
        }

        $kelasLookup = [];
        if ($tahunAktif) {
            $kelasRows = $db->table('kelas')
                ->select('id, nama_kelas')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', (int) $tahunAktif['id'])
                ->get()
                ->getResultArray();
            foreach ($kelasRows as $kr) {
                $kelasLookup[self::normalizeClassKey((string) $kr['nama_kelas'])] = [
                    'id'   => (int) $kr['id'],
                    'nama' => (string) $kr['nama_kelas'],
                ];
            }
        }

        $quotaInfo      = SubscriptionService::checkEntityQuota($schoolId, 'siswa');
        $quotaRemaining = $quotaInfo['limit'] === null
            ? null
            : max(0, (int) $quotaInfo['limit'] - (int) $quotaInfo['used']);

        $seenNis       = $existingNisSet;
        $seenNisn      = $existingNisnSet;
        $seenNameClass = $existingNameClassSet;
        $autoSeqCursor = $maxSeqForYear;

        $previewRows        = [];
        $validRows          = [];
        $invalidRows        = [];
        $invalidCount       = 0;
        $quotaExceededCount = 0;

        $colNama      = $mapping['nama_lengkap'] ?? null;
        $colNis       = $mapping['nis'] ?? null;
        $colNisn      = $mapping['nisn'] ?? null;
        $colJk        = $mapping['jenis_kelamin'] ?? null;
        $colKelas     = $mapping['kelas'] ?? null;
        $colTmpLahir  = $mapping['tempat_lahir'] ?? null;
        $colTglLahir  = $mapping['tanggal_lahir'] ?? null;
        $colAgama     = $mapping['agama'] ?? null;
        $colAlamat    = $mapping['alamat'] ?? null;
        $colNamaOrtu  = $mapping['nama_ortu'] ?? null;
        $colHpOrtu    = $mapping['no_hp_ortu'] ?? null;
        $colEmailOrtu = $mapping['email_ortu'] ?? null;
        $colStatus    = $mapping['status'] ?? null;

        foreach ($rawRows as $idx => $raw) {
            $rowNumber = $idx + 2;

            $nama      = $colNama !== null ? mb_substr(trim((string) ($raw[$colNama] ?? '')), 0, 120) : '';
            $nisInput  = $colNis !== null ? self::normalizeCodeCell((string) ($raw[$colNis] ?? ''), 30) : '';
            $nisnInput = $colNisn !== null ? self::normalizeCodeCell((string) ($raw[$colNisn] ?? ''), 30) : '';
            $jkRaw     = $colJk !== null ? trim((string) ($raw[$colJk] ?? '')) : '';
            $jkNorm    = self::normalizeGender($jkRaw);
            $kelasRaw  = $colKelas !== null ? trim((string) ($raw[$colKelas] ?? '')) : '';
            $tmpLahir  = $colTmpLahir !== null ? mb_substr(trim((string) ($raw[$colTmpLahir] ?? '')), 0, 80) : '';
            $tglRes    = self::normalizeBirthDate($colTglLahir !== null ? (string) ($raw[$colTglLahir] ?? '') : '');
            $agama     = $colAgama !== null ? mb_substr(trim((string) ($raw[$colAgama] ?? '')), 0, 30) : '';
            $alamat    = $colAlamat !== null ? mb_substr(trim((string) ($raw[$colAlamat] ?? '')), 0, 1000) : '';
            $namaOrtu  = $colNamaOrtu !== null ? mb_substr(trim((string) ($raw[$colNamaOrtu] ?? '')), 0, 120) : '';
            $hpOrtu    = $colHpOrtu !== null ? self::normalizePhone((string) ($raw[$colHpOrtu] ?? '')) : '';
            $emailOrtu = $colEmailOrtu !== null ? strtolower(mb_substr(trim((string) ($raw[$colEmailOrtu] ?? '')), 0, 120)) : '';
            $status    = self::normalizeStatus($colStatus !== null ? (string) ($raw[$colStatus] ?? '') : '');

            $errors = [];
            if ($nama === '') {
                $errors[] = 'Nama lengkap wajib diisi.';
            }
            if ($jkNorm === null) {
                $errors[] = $jkRaw === ''
                    ? 'Jenis kelamin kosong (harus L/P).'
                    : 'Jenis kelamin "' . $jkRaw . '" tidak dikenali (gunakan L/P).';
            }
            if (! $tglRes['valid']) {
                $errors[] = 'Format tanggal lahir "' . $tglRes['value'] . '" tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY).';
            }
            if ($emailOrtu !== '' && filter_var($emailOrtu, FILTER_VALIDATE_EMAIL) === false) {
                $errors[] = 'Format email orang tua "' . $emailOrtu . '" tidak valid.';
            }

            if ($nisInput !== '') {
                $nisKey = strtolower($nisInput);
                if (isset($seenNis[$nisKey])) {
                    $errors[] = 'NIS "' . $nisInput . '" sudah terdaftar / duplikat.';
                }
            }

            if ($nisnInput !== '') {
                $nisnKey = strtolower($nisnInput);
                if (isset($seenNisn[$nisnKey])) {
                    $errors[] = 'NISN "' . $nisnInput . '" sudah terdaftar / duplikat.';
                }
            }

            $nameClassKey = self::normalizePersonName($nama) . '::' . self::normalizeClassKey($kelasRaw);
            if ($nama !== '' && $nisInput === '' && $nisnInput === '' && $kelasRaw !== '' && isset($seenNameClass[$nameClassKey])) {
                $errors[] = 'Duplikat siswa "' . $nama . '" di kelas ' . $kelasRaw . ' (isi NIS/NISN bila memang siswa berbeda).';
            }

            if ($errors === [] && $status === 'aktif' && $quotaRemaining !== null && count(array_filter($validRows, static fn ($r): bool => ($r['status'] ?? 'aktif') === 'aktif')) >= $quotaRemaining) {
                $errors[] = 'Melebihi batas kuota paket siswa aktif (' . $quotaInfo['limit'] . ' siswa).';
                $quotaExceededCount++;
            }

            $isValid   = $errors === [];
            $isAutoNis = false;
            $finalNis  = $nisInput;

            if ($isValid) {
                if ($finalNis === '') {
                    $finalNis  = self::allocateNextNis($seenNis, $yearPrefix, $autoSeqCursor);
                    $isAutoNis = true;
                } else {
                    $seenNis[strtolower($finalNis)] = true;
                }

                if ($nisnInput !== '') {
                    $seenNisn[strtolower($nisnInput)] = true;
                }
                $seenNameClass[$nameClassKey] = true;
            }

            $kelasKey   = self::normalizeClassKey($kelasRaw);
            $kelasMatch = ($kelasKey !== '' && isset($kelasLookup[$kelasKey])) ? $kelasLookup[$kelasKey] : null;
            $kelasNote  = 'Belum ditempatkan';
            if ($kelasRaw !== '') {
                if (! $tahunAktif) {
                    $kelasNote = $kelasRaw . ' (butuh TA aktif)';
                } elseif ($kelasMatch !== null) {
                    $kelasNote = $kelasMatch['nama'];
                } else {
                    $kelasNote = $kelasRaw . ' (kelas baru)';
                }
            }

            $rowEntry = [
                'row_number'    => $rowNumber,
                'nama'          => $nama,
                'nis'           => $finalNis,
                'nis_input'     => $nisInput,
                'nis_auto'      => $isAutoNis,
                'nisn'          => $nisnInput,
                'jk'            => $jkNorm ?? ($jkRaw !== '' ? $jkRaw : '-'),
                'jk_raw'        => $jkRaw,
                'kelas_raw'     => $kelasRaw,
                'kelas_label'   => $kelasNote,
                'tempat_lahir'  => $tmpLahir,
                'tanggal_lahir' => $tglRes['valid'] ? ($tglRes['value'] ?? '') : (string) ($tglRes['value'] ?? ''),
                'agama'         => $agama,
                'alamat'        => $alamat,
                'nama_ortu'     => $namaOrtu,
                'no_hp_ortu'    => $hpOrtu,
                'email_ortu'    => $emailOrtu,
                'status'        => $status,
                'valid'         => $isValid,
                'errors'        => $errors,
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
     * @param array<string, mixed>|null        $tahunAktif
     *
     * @return array{imported: int, skipped: int, classesCreated: int, errors: array<int, string>}
     */
    public static function executeBatchImport(
        BaseConnection $db,
        int $schoolId,
        array $validRows,
        ?array $tahunAktif
    ): array {
        if ($validRows === []) {
            return ['imported' => 0, 'skipped' => 0, 'classesCreated' => 0, 'errors' => []];
        }

        $activeIncoming = count(array_filter($validRows, static fn ($r): bool => self::normalizeStatus((string) ($r['status'] ?? 'aktif')) === 'aktif'));
        if ($activeIncoming > 0) {
            $quotaCheck = SubscriptionService::checkEntityQuota($schoolId, 'siswa', null, $activeIncoming);
            if (! $quotaCheck['allowed']) {
                return [
                    'imported'       => 0,
                    'skipped'        => count($validRows),
                    'skippedRows'    => $validRows,
                    'classesCreated' => 0,
                    'errors'         => [$quotaCheck['message']],
                ];
            }
        }

        $taId          = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $yearPrefix    = date('Y');
        $autoSeqCursor = 0;

        $existingRows = $db->table('siswa')
            ->select('nis, nisn')
            ->where('school_id', $schoolId)
            ->get()
            ->getResultArray();

        $usedNis     = [];
        $usedNisn    = [];
        $yearPattern = '/^' . preg_quote($yearPrefix, '/') . '(\d{4,})$/';
        foreach ($existingRows as $er) {
            $eNis = trim((string) ($er['nis'] ?? ''));
            if ($eNis !== '') {
                $usedNis[strtolower($eNis)] = true;
                if (preg_match($yearPattern, $eNis, $m) === 1 && (int) $m[1] > $autoSeqCursor) {
                    $autoSeqCursor = (int) $m[1];
                }
            }
            $eNisn = trim((string) ($er['nisn'] ?? ''));
            if ($eNisn !== '') {
                $usedNisn[strtolower($eNisn)] = true;
            }
        }

        $kelasMap       = [];
        $classesCreated = 0;
        if ($taId > 0) {
            $kRows = $db->table('kelas')
                ->select('id, nama_kelas')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->getResultArray();
            foreach ($kRows as $kr) {
                $kelasMap[self::normalizeClassKey((string) $kr['nama_kelas'])] = (int) $kr['id'];
            }
        }

        $now         = date('Y-m-d H:i:s');
        $imported    = 0;
        $skipped     = 0;
        $skippedRows = [];
        $errors      = [];

        $db->transBegin();

        foreach ($validRows as $row) {
            $nama     = trim((string) ($row['nama'] ?? ''));
            $jk       = self::normalizeGender((string) ($row['jk'] ?? ''));
            $nis      = self::normalizeCodeCell((string) ($row['nis'] ?? ''), 30);
            $nisn     = self::normalizeCodeCell((string) ($row['nisn'] ?? ''), 30);
            $kelasRaw = trim((string) ($row['kelas_raw'] ?? ''));
            $wasAuto  = ! empty($row['nis_auto']);

            if ($nama === '' || $jk === null) {
                $skipped++;
                $row['errors'] = ['Nama atau jenis kelamin tidak valid.'];
                $skippedRows[] = $row;
                continue;
            }

            if ($wasAuto || $nis === '' || isset($usedNis[strtolower($nis)])) {
                if (! $wasAuto && $nis !== '' && isset($usedNis[strtolower($nis)])) {
                    $skipped++;
                    $msg           = 'NIS "' . $nis . '" sudah dipakai.';
                    $errors[]      = 'Baris ' . ($row['row_number'] ?? '?') . ': ' . $msg;
                    $row['errors'] = [$msg];
                    $skippedRows[] = $row;
                    continue;
                }
                $nis = self::allocateNextNis($usedNis, $yearPrefix, $autoSeqCursor);
            } else {
                $usedNis[strtolower($nis)] = true;
            }

            if ($nisn !== '' && isset($usedNisn[strtolower($nisn)])) {
                $skipped++;
                $msg           = 'NISN "' . $nisn . '" sudah dipakai.';
                $errors[]      = 'Baris ' . ($row['row_number'] ?? '?') . ': ' . $msg;
                $row['errors'] = [$msg];
                $skippedRows[] = $row;
                continue;
            }
            if ($nisn !== '') {
                $usedNisn[strtolower($nisn)] = true;
            }

            $tmpLahir  = trim((string) ($row['tempat_lahir'] ?? ''));
            $tglLahir  = trim((string) ($row['tanggal_lahir'] ?? ''));
            $agama     = trim((string) ($row['agama'] ?? ''));
            $alamat    = trim((string) ($row['alamat'] ?? ''));
            $namaOrtu  = trim((string) ($row['nama_ortu'] ?? ''));
            $hpOrtu    = trim((string) ($row['no_hp_ortu'] ?? ''));
            $emailOrtu = trim((string) ($row['email_ortu'] ?? ''));
            $status    = self::normalizeStatus((string) ($row['status'] ?? 'aktif'));

            try {
                $db->query('SAVEPOINT sp_import_siswa');
                $db->table('siswa')->insert([
                    'school_id'     => $schoolId,
                    'user_id'       => null,
                    'nis'           => $nis,
                    'nisn'          => $nisn !== '' ? $nisn : null,
                    'nama'          => mb_substr($nama, 0, 120),
                    'jenis_kelamin' => $jk,
                    'tempat_lahir'  => $tmpLahir !== '' ? mb_substr($tmpLahir, 0, 80) : null,
                    'tanggal_lahir' => $tglLahir !== '' ? $tglLahir : null,
                    'agama'         => $agama !== '' ? mb_substr($agama, 0, 30) : null,
                    'alamat'        => $alamat !== '' ? mb_substr($alamat, 0, 1000) : null,
                    'nama_ortu'     => $namaOrtu !== '' ? mb_substr($namaOrtu, 0, 120) : null,
                    'no_hp_ortu'    => $hpOrtu !== '' ? mb_substr($hpOrtu, 0, 20) : null,
                    'email_ortu'    => $emailOrtu !== '' ? mb_substr($emailOrtu, 0, 120) : null,
                    'status'        => $status,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $newSiswaId = (int) $db->insertID();
                $imported++;

                if ($newSiswaId > 0 && $taId > 0 && $kelasRaw !== '') {
                    $kKey = self::normalizeClassKey($kelasRaw);
                    if ($kKey !== '') {
                        if (! isset($kelasMap[$kKey])) {
                            $db->table('kelas')->insert([
                                'school_id'       => $schoolId,
                                'tahun_ajaran_id' => $taId,
                                'nama_kelas'      => mb_substr($kelasRaw, 0, 50),
                            ]);
                            $kelasMap[$kKey] = (int) $db->insertID();
                            $classesCreated++;
                        }
                        $kelasId = $kelasMap[$kKey];
                        if ($kelasId > 0) {
                            $db->table('penempatan_kelas')->insert([
                                'school_id'       => $schoolId,
                                'siswa_id'        => $newSiswaId,
                                'kelas_id'        => $kelasId,
                                'tahun_ajaran_id' => $taId,
                            ]);
                        }
                    }
                }
                $db->query('RELEASE SAVEPOINT sp_import_siswa');
            } catch (\Throwable $e) {
                try {
                    $db->query('ROLLBACK TO SAVEPOINT sp_import_siswa');
                } catch (\Throwable $ignored) {
                }
                log_message('error', '[SiswaImportService] Gagal simpan baris: ' . $e->getMessage());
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
                'imported'       => 0,
                'skipped'        => count($validRows),
                'skippedRows'    => $validRows,
                'classesCreated' => 0,
                'errors'         => ['Transaksi database import siswa dibatalkan.'],
            ];
        }

        $db->transCommit();

        return [
            'imported'       => $imported,
            'skipped'        => $skipped,
            'skippedRows'    => $skippedRows,
            'classesCreated' => $classesCreated,
            'errors'         => $errors,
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
                $nisVal = isset($row['nis_input']) ? (string) $row['nis_input'] : (string) ($row['nis'] ?? '');
                $jkVal  = isset($row['jk_raw']) && $row['jk_raw'] !== '' ? (string) $row['jk_raw'] : (($row['jk'] ?? '') !== '-' ? (string) $row['jk'] : '');

                return [
                    (string) ($row['nama'] ?? ''),
                    $nisVal,
                    (string) ($row['nisn'] ?? ''),
                    $jkVal,
                    (string) ($row['kelas_raw'] ?? ''),
                    (string) ($row['tempat_lahir'] ?? ''),
                    (string) ($row['tanggal_lahir'] ?? ''),
                    (string) ($row['agama'] ?? ''),
                    (string) ($row['alamat'] ?? ''),
                    (string) ($row['nama_ortu'] ?? ''),
                    (string) ($row['no_hp_ortu'] ?? ''),
                    (string) ($row['email_ortu'] ?? ''),
                    (string) ($row['status'] ?? 'aktif'),
                ];
            }
        );
    }

    /**
     * @param array<string, bool> $usedNisSet
     */
    private static function allocateNextNis(array &$usedNisSet, string $yearPrefix, int &$seqCursor): string
    {
        do {
            $seqCursor++;
            $candidate = $yearPrefix . sprintf('%04d', $seqCursor);
            $key       = strtolower($candidate);
        } while (isset($usedNisSet[$key]));

        $usedNisSet[$key] = true;

        return $candidate;
    }

    private static function normalizePersonName(string $name): string
    {
        $clean = preg_replace('/\s+/', ' ', strtolower(trim($name))) ?? '';

        return $clean;
    }

    private static function normalizeClassKey(string $kelas): string
    {
        $clean = strtolower(trim($kelas));
        $clean = preg_replace('/^kelas\s+/i', '', $clean) ?? $clean;

        return preg_replace('/[^a-z0-9]/', '', $clean) ?? '';
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function templateMatrix(): array
    {
        return [
            self::TEMPLATE_COLUMNS,
            ['Ahmad Fauzi', '', '0081234501', 'L', '7A', 'Jakarta', '2012-05-14', 'Islam', 'Jl. Merdeka No. 10', 'Hendra Fauzi', '081234567890', 'hendra.ortu@contoh.id', 'aktif'],
            ['Siti Aminah', '20260002', '0081234502', 'Perempuan', '7A', 'Bandung', '18/08/2012', 'Islam', 'Jl. Sudirman No. 25', 'Rina Aminah', '081298765432', 'rina.ortu@contoh.id', 'aktif'],
        ];
    }

    /**
     * @param array<int, array<int, string>> $rows
     */
    private static function buildSheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $xml   .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $cellVal) {
                $colLetter = chr(65 + $cIdx);
                $styleAttr = $rowNum === 1 ? ' s="1"' : '';
                $escaped   = htmlspecialchars((string) $cellVal, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml      .= '<c r="' . $colLetter . $rowNum . '" t="inlineStr"' . $styleAttr . '><is><t>' . $escaped . '</t></is></c>';
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData></worksheet>';

        return $xml;
    }
}
