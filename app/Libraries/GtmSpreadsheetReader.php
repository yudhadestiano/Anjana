<?php

namespace App\Libraries;

use ZipArchive;

/**
 * Pembaca tabel ringan untuk file Excel (.xlsx) dan CSV/TSV (.csv, .tsv, .txt)
 * menggunakan ekstensi bawaan PHP (ZipArchive + SimpleXML) tanpa dependensi eksternal.
 */
class GtmSpreadsheetReader
{
    /**
     * Membaca baris tabel (baris pertama = header ternormalisasi) menjadi list associative array.
     *
     * @return array{headers: list<string>, rows: list<array<string, string>>, error: ?string}
     */
    public static function readAssoc(string $filePath, string $extension, int $maxRows = 5000): array
    {
        if (! is_file($filePath)) {
            return ['headers' => [], 'rows' => [], 'error' => 'File unggahan tidak ditemukan.'];
        }
        $fileSize = @filesize($filePath);
        if ($fileSize !== false && $fileSize > 10 * 1024 * 1024) {
            return ['headers' => [], 'rows' => [], 'error' => 'Ukuran file terlalu besar (maksimal 10 MB per unggahan).'];
        }

        $ext = strtolower(trim($extension));

        if ($ext === 'xls') {
            $rawRows = self::readXlsRows($filePath, $maxRows + 1);
            if ($rawRows['error'] !== null) {
                return ['headers' => [], 'rows' => [], 'error' => $rawRows['error']];
            }
            $matrix = $rawRows['rows'];
        } elseif ($ext === 'xlsx') {
            $rawRows = self::readXlsxRows($filePath, $maxRows + 1);
            if ($rawRows['error'] !== null) {
                return ['headers' => [], 'rows' => [], 'error' => $rawRows['error']];
            }
            $matrix = $rawRows['rows'];
        } elseif (in_array($ext, ['csv', 'tsv', 'txt'], true)) {
            $rawRows = self::readCsvRows($filePath, $maxRows + 1);
            if ($rawRows['error'] !== null) {
                return ['headers' => [], 'rows' => [], 'error' => $rawRows['error']];
            }
            $matrix = $rawRows['rows'];
        } else {
            return [
                'headers' => [],
                'rows'    => [],
                'error'   => 'Format file harus .xlsx, .xls, atau .csv.',
            ];
        }

        if ($matrix === []) {
            return ['headers' => [], 'rows' => [], 'error' => 'File kosong atau tidak memiliki baris data.'];
        }

        $headerRaw   = array_shift($matrix);
        $normHeaders = array_map(static function ($h): string {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h) ?? (string) $h;

            return strtolower(str_replace([' ', '-'], '_', trim($clean)));
        }, $headerRaw);

        // Buang trailing header kosong pada kolom Excel
        while ($normHeaders !== [] && end($normHeaders) === '') {
            array_pop($normHeaders);
        }

        $headerCount = count($normHeaders);
        if ($headerCount === 0) {
            return ['headers' => [], 'rows' => [], 'error' => 'Baris header file tidak terbaca.'];
        }

        // Pastikan header kosong di tengah / duplikat tidak saling menimpa di array_combine
        $uniqueHeaders = [];
        $seenCounts    = [];
        foreach ($normHeaders as $idx => $hKey) {
            $base = $hKey !== '' ? $hKey : ('__col_empty_' . ($idx + 1));
            if (isset($seenCounts[$base])) {
                $seenCounts[$base]++;
                $uniqueHeaders[] = $base . '_' . $seenCounts[$base];
            } else {
                $seenCounts[$base] = 1;
                $uniqueHeaders[]   = $base;
            }
        }
        $normHeaders = $uniqueHeaders;

        $assocRows = [];
        foreach ($matrix as $row) {
            $sliced = array_slice(array_pad($row, $headerCount, ''), 0, $headerCount);
            $hasVal = false;
            foreach ($sliced as $cell) {
                if (trim((string) $cell) !== '') {
                    $hasVal = true;
                    break;
                }
            }
            if (! $hasVal) {
                continue;
            }
            $assoc = array_combine($normHeaders, array_map(static fn ($v): string => (string) $v, $sliced));
            if (is_array($assoc)) {
                $assocRows[] = $assoc;
            }
        }

        return [
            'headers' => $normHeaders,
            'rows'    => $assocRows,
            'error'   => null,
        ];
    }

    /**
     * @return array{rows: list<list<string>>, error: ?string}
     */
    private static function readCsvRows(string $filePath, int $limit): array
    {
        $handle = @fopen($filePath, 'rb');
        if ($handle === false) {
            return ['rows' => [], 'error' => 'Gagal membuka file CSV.'];
        }

        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);

            return ['rows' => [], 'error' => 'File CSV kosong.'];
        }
        rewind($handle);

        $scCount  = substr_count($firstLine, ';');
        $tabCount = substr_count($firstLine, "\t");
        $comCount = substr_count($firstLine, ',');
        $delim    = ',';
        if ($tabCount > $comCount && $tabCount >= $scCount) {
            $delim = "\t";
        } elseif ($scCount > $comCount) {
            $delim = ';';
        }

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delim)) !== false) {
            $rows[] = array_map(static fn ($v): string => trim((string) $v), $row);
            if (count($rows) >= $limit) {
                break;
            }
        }
        fclose($handle);

        return ['rows' => $rows, 'error' => null];
    }

    /**
     * @return array{rows: list<list<string>>, error: ?string}
     */
    private static function readXlsxRows(string $filePath, int $limit): array
    {
        if (! class_exists(ZipArchive::class)) {
            return ['rows' => [], 'error' => 'Ekstensi PHP ZipArchive tidak aktif untuk membaca file .xlsx.'];
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            return ['rows' => [], 'error' => 'File .xlsx rusak atau tidak valid.'];
        }

        try {
            $sharedStrings = [];
            $ssXmlRaw      = $zip->getFromName('xl/sharedStrings.xml');
            if (is_string($ssXmlRaw)) {
                $ssXml = @simplexml_load_string($ssXmlRaw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
                if ($ssXml !== false) {
                    foreach ($ssXml->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $run) {
                                $text .= (string) ($run->t ?? '');
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }
            }

            $sheetPath = self::resolveFirstSheetPath($zip);
            $sheetRaw  = $zip->getFromName($sheetPath);
            if (! is_string($sheetRaw)) {
                return ['rows' => [], 'error' => 'Worksheet pertama tidak ditemukan di dalam file .xlsx.'];
            }

            $sheetXml = @simplexml_load_string($sheetRaw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if ($sheetXml === false || ! isset($sheetXml->sheetData)) {
                return ['rows' => [], 'error' => 'Isi worksheet .xlsx tidak dapat di-parse.'];
            }

            $rows = [];
            foreach ($sheetXml->sheetData->row as $rowNode) {
                $rowCells = [];
                $maxCol   = -1;

                foreach ($rowNode->c as $cell) {
                    $ref    = (string) ($cell['r'] ?? '');
                    $colIdx = self::columnIndexFromRef($ref);
                    if ($colIdx < 0) {
                        $colIdx = $maxCol + 1;
                    }
                    $maxCol = max($maxCol, $colIdx);

                    $type = (string) ($cell['t'] ?? '');
                    $val  = '';
                    if ($type === 's') {
                        $idx = (int) ($cell->v ?? -1);
                        $val = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        if (isset($cell->is->t)) {
                            $val = (string) $cell->is->t;
                        } elseif (isset($cell->is->r)) {
                            foreach ($cell->is->r as $run) {
                                $val .= (string) ($run->t ?? '');
                            }
                        }
                    } else {
                        $val = (string) ($cell->v ?? '');
                        if (preg_match('/^[+-]?\d+(?:\.\d+)?E\+(\d+)$/i', $val, $em) && (int) $em[1] >= 8 && (int) $em[1] <= 18) {
                            $val = sprintf('%.0f', (float) $val);
                        }
                    }

                    $rowCells[$colIdx] = trim($val);
                }

                if ($maxCol >= 0) {
                    $dense = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $dense[] = $rowCells[$i] ?? '';
                    }
                    $rows[] = $dense;
                    if (count($rows) >= $limit) {
                        break;
                    }
                }
            }

            return ['rows' => $rows, 'error' => null];
        } finally {
            $zip->close();
        }
    }

    private static function resolveFirstSheetPath(ZipArchive $zip): string
    {
        $wbRaw   = $zip->getFromName('xl/workbook.xml');
        $relsRaw = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if (is_string($wbRaw) && is_string($relsRaw)) {
            $wb   = @simplexml_load_string($wbRaw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            $rels = @simplexml_load_string($relsRaw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if ($wb !== false && $rels !== false && isset($wb->sheets->sheet[0])) {
                $rAttrs = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId    = (string) ($rAttrs['id'] ?? '');
                if ($rId !== '') {
                    foreach ($rels->Relationship as $rel) {
                        if ((string) ($rel['Id'] ?? '') === $rId) {
                            $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                            if (! str_starts_with($target, 'xl/')) {
                                $target = 'xl/' . $target;
                            }

                            return $target;
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function columnIndexFromRef(string $cellRef): int
    {
        if (! preg_match('/^([A-Z]+)[0-9]+$/i', trim($cellRef), $m)) {
            return -1;
        }
        $letters = strtoupper($m[1]);
        $index   = 0;
        $len     = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    /**
     * Baca file .xls (mendukung BIFF8 OLE2 Excel 97-2003, HTML-table .xls, SpreadsheetML 2003 XML, maupun fallback CSV).
     *
     * @return array{rows: list<list<string>>, error: string|null}
     */
    private static function readXlsRows(string $filePath, int $limit): array
    {
        $raw = @file_get_contents($filePath);
        if (! is_string($raw) || $raw === '') {
            return ['rows' => [], 'error' => 'File .xls kosong atau gagal dibaca.'];
        }

        // 1. Format biner Excel 97-2003 (OLE2 / BIFF8)
        if (str_starts_with($raw, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            return self::readBiff8Rows($raw, $limit);
        }

        $head = ltrim(substr($raw, 0, 4096), "\xEF\xBB\xBF \t\r\n");

        // 2. Format SpreadsheetML 2003 XML (.xls)
        if (stripos($head, 'schemas-microsoft-com:office:spreadsheet') !== false || preg_match('/<Workbook\b/i', $head) === 1) {
            return self::readSpreadsheetMlRows($raw, $limit);
        }

        // 3. Format HTML Table disimpan sebagai .xls (umum pada export portal sekolah/pemerintah)
        if (preg_match('/<(?:!doctype\s+html|html|table|tr|thead|tbody)\b/i', $head) === 1) {
            return self::readHtmlTableRows($raw, $limit);
        }

        // 4. Fallback CSV / TSV yang disimpan dengan ekstensi .xls
        if (preg_match('/[\x00-\x08\x0E-\x1F]/', substr($raw, 0, 2048)) !== 1) {
            return self::readCsvRows($filePath, $limit);
        }

        return [
            'rows'  => [],
            'error' => 'Struktur file .xls tidak dikenali. Pastikan file adalah Excel 97-2003 (.xls), SpreadsheetML, atau HTML table.',
        ];
    }

    /**
     * @return array{rows: list<list<string>>, error: string|null}
     */
    private static function readHtmlTableRows(string $html, int $limit): array
    {
        if (! class_exists(\DOMDocument::class)) {
            return ['rows' => [], 'error' => 'Ekstensi XML/DOM PHP tidak tersedia untuk membaca .xls berbasis HTML.'];
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        try {
            $dom = new \DOMDocument();
            // Sisipkan hint UTF-8 agar karakter non-ASCII pada HTML table tanpa meta charset tetap utuh
            $payload = stripos($html, '<?xml') === 0 ? $html : '<?xml encoding="UTF-8">' . $html;
            $loaded  = @$dom->loadHTML($payload, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
            if (! $loaded) {
                return ['rows' => [], 'error' => 'File .xls HTML tidak dapat di-parse.'];
            }

            $tables = $dom->getElementsByTagName('table');
            if ($tables->length === 0) {
                return ['rows' => [], 'error' => 'Tidak ditemukan tabel data di dalam file .xls HTML.'];
            }

            // Pilih tabel dengan baris terbanyak sebagai tabel data utama
            $bestRows = [];
            foreach ($tables as $table) {
                $candidate = [];
                foreach ($table->getElementsByTagName('tr') as $tr) {
                    $row = [];
                    foreach ($tr->childNodes as $cellNode) {
                        if (! ($cellNode instanceof \DOMElement)) {
                            continue;
                        }
                        $tag = strtolower($cellNode->tagName);
                        if ($tag !== 'td' && $tag !== 'th') {
                            continue;
                        }
                        $text    = preg_replace('/\s+/u', ' ', trim($cellNode->textContent ?? '')) ?? '';
                        $colspan = max(1, (int) ($cellNode->getAttribute('colspan') ?: 1));
                        $row[]   = $text;
                        for ($c = 1; $c < $colspan; $c++) {
                            $row[] = '';
                        }
                    }
                    if ($row !== []) {
                        $candidate[] = $row;
                        if (count($candidate) >= $limit) {
                            break;
                        }
                    }
                }
                if (count($candidate) > count($bestRows)) {
                    $bestRows = $candidate;
                }
            }

            return ['rows' => self::normalizeGrid($bestRows), 'error' => null];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
        }
    }

    /**
     * @return array{rows: list<list<string>>, error: string|null}
     */
    private static function readSpreadsheetMlRows(string $xmlRaw, int $limit): array
    {
        $prevUseErrors = libxml_use_internal_errors(true);
        try {
            $xml = @simplexml_load_string($xmlRaw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
            if ($xml === false) {
                return ['rows' => [], 'error' => 'File .xls SpreadsheetML XML tidak valid.'];
            }

            $ssNs      = 'urn:schemas-microsoft-com:office:spreadsheet';
            $children  = $xml->children($ssNs);
            $worksheet = $children->Worksheet[0] ?? $xml->Worksheet[0] ?? null;
            if (! $worksheet instanceof \SimpleXMLElement) {
                return ['rows' => [], 'error' => 'Worksheet tidak ditemukan di file SpreadsheetML .xls.'];
            }

            $wsChildren = $worksheet->children($ssNs);
            $table      = $wsChildren->Table[0] ?? $worksheet->Table[0] ?? null;
            if (! $table instanceof \SimpleXMLElement) {
                return ['rows' => [], 'error' => 'Tabel data tidak ditemukan di worksheet .xls.'];
            }

            $rows        = [];
            $tableRows   = $table->children($ssNs)->Row;
            if (count($tableRows) === 0) {
                $tableRows = $table->Row;
            }

            foreach ($tableRows as $rowEl) {
                $rowCells = [];
                $colIdx   = 0;
                $cells    = $rowEl->children($ssNs)->Cell;
                if (count($cells) === 0) {
                    $cells = $rowEl->Cell;
                }
                foreach ($cells as $cellEl) {
                    $ssAttrs = $cellEl->attributes($ssNs);
                    $idxAttr = (string) ($ssAttrs['Index'] ?? $cellEl['Index'] ?? '');
                    if ($idxAttr !== '' && ctype_digit($idxAttr) && (int) $idxAttr >= 1) {
                        $colIdx = (int) $idxAttr - 1;
                    }
                    $dataEl             = $cellEl->children($ssNs)->Data[0] ?? $cellEl->Data[0] ?? null;
                    $val                = $dataEl instanceof \SimpleXMLElement ? trim((string) $dataEl) : trim((string) $cellEl);
                    $rowCells[$colIdx]  = $val;
                    $mergeAcross        = (int) ($ssAttrs['MergeAcross'] ?? 0);
                    $colIdx            += 1 + max(0, $mergeAcross);
                }
                if ($rowCells !== []) {
                    $maxCol = max(array_keys($rowCells));
                    $dense  = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $dense[] = $rowCells[$i] ?? '';
                    }
                    $rows[] = $dense;
                    if (count($rows) >= $limit) {
                        break;
                    }
                }
            }

            return ['rows' => $rows, 'error' => null];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
        }
    }

    /**
     * @return array{rows: list<list<string>>, error: string|null}
     */
    private static function readBiff8Rows(string $oleData, int $limit): array
    {
        $wbStream = self::extractOle2WorkbookStream($oleData);
        if ($wbStream === null || $wbStream === '') {
            return ['rows' => [], 'error' => 'Stream Workbook pada file Excel (.xls) tidak ditemukan atau terenkripsi/rusak.'];
        }

        return self::parseBiff8Workbook($wbStream, $limit);
    }

    private static function extractOle2WorkbookStream(string $data): ?string
    {
        if (strlen($data) < 512) {
            return null;
        }

        $sectShift     = unpack('v', substr($data, 0x1E, 2))[1];
        $miniShift     = unpack('v', substr($data, 0x20, 2))[1];
        $csectFat      = unpack('V', substr($data, 0x2C, 4))[1];
        $sectDirStart  = unpack('V', substr($data, 0x30, 4))[1];
        $miniCutoff    = unpack('V', substr($data, 0x38, 4))[1];
        $sectMiniStart = unpack('V', substr($data, 0x3C, 4))[1];
        $csectMiniFat  = unpack('V', substr($data, 0x40, 4))[1];
        $sectDifStart  = unpack('V', substr($data, 0x44, 4))[1];
        $csectDif      = unpack('V', substr($data, 0x48, 4))[1];

        $sectorSize     = 1 << $sectShift;
        $miniSectorSize = 1 << $miniShift;
        if ($sectorSize < 64 || $sectorSize > 65536 || $csectFat === 0) {
            return null;
        }

        $fatSectorIds = array_values(unpack('V109', substr($data, 0x4C, 436)) ?: []);
        if ($csectDif > 0 && $sectDifStart < 0xFFFFFFFA) {
            $difSect        = $sectDifStart;
            $entriesPerDif  = intdiv($sectorSize, 4) - 1;
            $visitedDif     = [];
            for ($d = 0; $d < $csectDif && $difSect < 0xFFFFFFFA; $d++) {
                if (isset($visitedDif[$difSect])) {
                    break;
                }
                $visitedDif[$difSect] = true;
                $offset               = ($difSect + 1) * $sectorSize;
                if ($offset + $sectorSize > strlen($data)) {
                    break;
                }
                $chunkIds = array_values(unpack('V*', substr($data, $offset, $sectorSize)) ?: []);
                for ($i = 0; $i < $entriesPerDif; $i++) {
                    if (isset($chunkIds[$i])) {
                        $fatSectorIds[] = $chunkIds[$i];
                    }
                }
                $difSect = $chunkIds[$entriesPerDif] ?? 0xFFFFFFFF;
            }
        }

        $fatBlob = '';
        $count   = min($csectFat, count($fatSectorIds));
        for ($i = 0; $i < $count; $i++) {
            $sid = $fatSectorIds[$i];
            if ($sid >= 0xFFFFFFFA) {
                continue;
            }
            $off = ($sid + 1) * $sectorSize;
            if ($off + $sectorSize <= strlen($data)) {
                $fatBlob .= substr($data, $off, $sectorSize);
            }
        }
        if ($fatBlob === '') {
            return null;
        }
        $fat = array_values(unpack('V*', $fatBlob) ?: []);

        $dirStream = self::readOle2Chain($data, $fat, $sectDirStart, $sectorSize, 0, $sectorSize);
        if ($dirStream === '') {
            return null;
        }

        $rootStart = 0xFFFFFFFF;
        $rootSize  = 0;
        $wbEntry   = null;

        $entryCount = intdiv(strlen($dirStream), 128);
        for ($i = 0; $i < $entryCount; $i++) {
            $entry   = substr($dirStream, $i * 128, 128);
            $type    = ord($entry[0x42]);
            $nameLen = unpack('v', substr($entry, 0x40, 2))[1];
            $rawName = substr($entry, 0, min(64, max(0, $nameLen - 2)));
            $name    = $rawName !== '' ? (@iconv('UTF-16LE', 'UTF-8//IGNORE', $rawName) ?: '') : '';
            $start   = unpack('V', substr($entry, 0x74, 4))[1];
            $size    = unpack('V', substr($entry, 0x78, 4))[1];

            if ($type === 5) {
                $rootStart = $start;
                $rootSize  = $size;
            } elseif ($type === 2) {
                $lower = strtolower($name);
                if ($lower === 'workbook' || $lower === 'book') {
                    $wbEntry = ['name' => $lower, 'start' => $start, 'size' => $size];
                    if ($lower === 'workbook') {
                        break;
                    }
                }
            }
        }

        if ($wbEntry === null || $wbEntry['size'] <= 0) {
            return null;
        }

        if ($wbEntry['size'] < $miniCutoff && $csectMiniFat > 0 && $sectMiniStart < 0xFFFFFFFA && $rootStart < 0xFFFFFFFA) {
            $miniFatBlob = self::readOle2Chain($data, $fat, $sectMiniStart, $sectorSize, 0, $sectorSize);
            $miniFat     = $miniFatBlob !== '' ? array_values(unpack('V*', $miniFatBlob) ?: []) : [];
            $rootStream  = self::readOle2Chain($data, $fat, $rootStart, $sectorSize, $rootSize, $sectorSize);
            if ($miniFat !== [] && $rootStream !== '') {
                return self::readOle2Chain($rootStream, $miniFat, $wbEntry['start'], $miniSectorSize, $wbEntry['size'], 0);
            }
        }

        return self::readOle2Chain($data, $fat, $wbEntry['start'], $sectorSize, $wbEntry['size'], $sectorSize);
    }

    /**
     * @param list<int> $fat
     */
    private static function readOle2Chain(string $blob, array $fat, int $startSect, int $sectSize, int $maxBytes, int $headerOffset): string
    {
        $out     = '';
        $sid     = $startSect;
        $visited = [];
        $blobLen = strlen($blob);

        while ($sid < 0xFFFFFFFA && ! isset($visited[$sid])) {
            $visited[$sid] = true;
            $off           = $headerOffset + ($sid * $sectSize);
            if ($off >= $blobLen) {
                break;
            }
            $out .= substr($blob, $off, $sectSize);
            if ($maxBytes > 0 && strlen($out) >= $maxBytes) {
                return substr($out, 0, $maxBytes);
            }
            $sid = $fat[$sid] ?? 0xFFFFFFFE;
        }

        return $maxBytes > 0 ? substr($out, 0, $maxBytes) : $out;
    }

    /**
     * @return array{rows: list<list<string>>, error: string|null}
     */
    private static function parseBiff8Workbook(string $stream, int $limit): array
    {
        $len         = strlen($stream);
        $pos         = 0;
        $sst         = [];
        $codepage    = 1252;
        $isBiff8     = true;
        $inSheet     = false;
        $sheetDone   = false;
        $grid        = [];
        $lastFormula = null;

        while ($pos + 4 <= $len) {
            $recId  = unpack('v', substr($stream, $pos, 2))[1];
            $recLen = unpack('v', substr($stream, $pos + 2, 2))[1];
            $pos   += 4;
            if ($pos + $recLen > $len) {
                break;
            }
            $recData = substr($stream, $pos, $recLen);
            $pos    += $recLen;

            // BOF
            if ($recId === 0x0809 && $recLen >= 4) {
                $ver = unpack('v', substr($recData, 0, 2))[1];
                $dt  = unpack('v', substr($recData, 2, 2))[1];
                if ($ver < 0x0600) {
                    $isBiff8 = false;
                }
                if ($dt === 0x0010 && ! $sheetDone) {
                    $inSheet = true;
                }
                continue;
            }

            // EOF
            if ($recId === 0x000A) {
                if ($inSheet) {
                    $sheetDone = true;
                    break;
                }
                continue;
            }

            // CODEPAGE
            if ($recId === 0x0042 && $recLen >= 2) {
                $codepage = unpack('v', substr($recData, 0, 2))[1];
                continue;
            }

            // SST (gabungkan dengan semua CONTINUE 0x003C yang mengikutinya)
            if ($recId === 0x00FC) {
                $chunks = [$recData];
                while ($pos + 4 <= $len) {
                    $nextId  = unpack('v', substr($stream, $pos, 2))[1];
                    $nextLen = unpack('v', substr($stream, $pos + 2, 2))[1];
                    if ($nextId !== 0x003C || $pos + 4 + $nextLen > $len) {
                        break;
                    }
                    $chunks[] = substr($stream, $pos + 4, $nextLen);
                    $pos     += 4 + $nextLen;
                }
                $sst = self::parseBiff8Sst($chunks, $codepage);
                continue;
            }

            if (! $inSheet) {
                continue;
            }

            // STRING (hasil formula string segera setelah 0x0006 FORMULA)
            if ($recId === 0x0207 && $lastFormula !== null) {
                $strVal = $isBiff8
                    ? self::decodeBiff8InlineString($recData, 0, $codepage)
                    : self::convertFromCodepage(substr($recData, 2, unpack('v', substr($recData, 0, 2))[1] ?? 0), $codepage);
                $r = $lastFormula['r'];
                $c = $lastFormula['c'];
                if ($r < $limit) {
                    $grid[$r][$c] = $strVal;
                }
                $lastFormula = null;
                continue;
            }
            $lastFormula = null;

            // LABELSST (BIFF8 SST cell)
            if ($recId === 0x00FD && $recLen >= 10) {
                $hdr    = unpack('vr/vc/vxf/Vsst', $recData);
                $r      = $hdr['r'];
                $c      = $hdr['c'];
                $sstIdx = $hdr['sst'];
                if ($r < $limit) {
                    $grid[$r][$c] = $sst[$sstIdx] ?? '';
                }
                continue;
            }

            // LABEL / RSTRING
            if (($recId === 0x0204 || $recId === 0x00D6) && $recLen >= 8) {
                $hdr = unpack('vr/vc/vxf/vcch', $recData);
                $r   = $hdr['r'];
                $c   = $hdr['c'];
                if ($r < $limit) {
                    $grid[$r][$c] = $isBiff8
                        ? self::decodeBiff8InlineString($recData, 6, $codepage)
                        : self::convertFromCodepage(substr($recData, 8, $hdr['cch']), $codepage);
                }
                continue;
            }

            // NUMBER
            if ($recId === 0x0203 && $recLen >= 14) {
                $hdr = unpack('vr/vc/vxf', substr($recData, 0, 6));
                $num = unpack('e', substr($recData, 6, 8))[1];
                if ($hdr['r'] < $limit) {
                    $grid[$hdr['r']][$hdr['c']] = self::formatExcelNumber((float) $num);
                }
                continue;
            }

            // RK
            if ($recId === 0x027E && $recLen >= 10) {
                $hdr = unpack('vr/vc/vxf/Vrk', substr($recData, 0, 10));
                if ($hdr['r'] < $limit) {
                    $grid[$hdr['r']][$hdr['c']] = self::formatExcelNumber(self::decodeRkValue($hdr['rk']));
                }
                continue;
            }

            // MULRK
            if ($recId === 0x00BD && $recLen >= 10) {
                $hdr = unpack('vr/vc', substr($recData, 0, 4));
                $r   = $hdr['r'];
                if ($r < $limit) {
                    $col = $hdr['c'];
                    $off = 4;
                    while ($off + 6 <= $recLen - 2) {
                        $rkVal           = unpack('V', substr($recData, $off + 2, 4))[1];
                        $grid[$r][$col]  = self::formatExcelNumber(self::decodeRkValue($rkVal));
                        $col++;
                        $off += 6;
                    }
                }
                continue;
            }

            // FORMULA (cached result)
            if ($recId === 0x0006 && $recLen >= 14) {
                $hdr    = unpack('vr/vc/vxf', substr($recData, 0, 6));
                $result = substr($recData, 6, 8);
                $r      = $hdr['r'];
                $c      = $hdr['c'];
                if (substr($result, 6, 2) === "\xFF\xFF") {
                    $kind = ord($result[0]);
                    if ($kind === 0) {
                        // Nilai string ada di record 0x0207 berikutnya
                        $lastFormula = ['r' => $r, 'c' => $c];
                    } elseif ($kind === 1 && $r < $limit) {
                        $grid[$r][$c] = ord($result[2]) ? 'TRUE' : 'FALSE';
                    }
                } elseif ($r < $limit) {
                    $num          = unpack('e', $result)[1];
                    $grid[$r][$c] = self::formatExcelNumber((float) $num);
                }
            }
        }

        if ($grid === []) {
            return ['rows' => [], 'error' => 'Tidak ada baris data sel yang terbaca pada sheet pertama file .xls.'];
        }

        ksort($grid);
        $rows = [];
        foreach ($grid as $rowCells) {
            $maxCol = max(array_keys($rowCells));
            $dense  = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $dense[] = $rowCells[$i] ?? '';
            }
            $rows[] = $dense;
            if (count($rows) >= $limit) {
                break;
            }
        }

        return ['rows' => $rows, 'error' => null];
    }

    /**
     * @param list<string> $chunks
     *
     * @return list<string>
     */
    private static function parseBiff8Sst(array $chunks, int $codepage): array
    {
        if ($chunks === [] || strlen($chunks[0]) < 8) {
            return [];
        }

        $cstUnique = unpack('V', substr($chunks[0], 4, 4))[1];
        $chunkIdx  = 0;
        $offset    = 8;

        $readBytes = static function (int $needed) use ($chunks, &$chunkIdx, &$offset): string {
            $buf = '';
            while ($needed > 0 && isset($chunks[$chunkIdx])) {
                $avail = strlen($chunks[$chunkIdx]) - $offset;
                if ($avail <= 0) {
                    $chunkIdx++;
                    $offset = 0;
                    continue;
                }
                $take    = min($needed, $avail);
                $buf    .= substr($chunks[$chunkIdx], $offset, $take);
                $offset += $take;
                $needed -= $take;
            }

            return $buf;
        };

        $strings = [];
        for ($s = 0; $s < $cstUnique; $s++) {
            $hdr = $readBytes(3);
            if (strlen($hdr) < 3) {
                break;
            }
            $cch      = unpack('v', substr($hdr, 0, 2))[1];
            $flags    = ord($hdr[2]);
            $isUtf16  = ($flags & 0x01) !== 0;
            $hasExt   = ($flags & 0x04) !== 0;
            $hasRich  = ($flags & 0x08) !== 0;

            $cRun = 0;
            if ($hasRich) {
                $runRaw = $readBytes(2);
                $cRun   = strlen($runRaw) === 2 ? unpack('v', $runRaw)[1] : 0;
            }
            $cbExt = 0;
            if ($hasExt) {
                $extRaw = $readBytes(4);
                $cbExt  = strlen($extRaw) === 4 ? unpack('V', $extRaw)[1] : 0;
            }

            $text         = '';
            $charsLeft    = $cch;
            $currentUtf16 = $isUtf16;
            while ($charsLeft > 0 && isset($chunks[$chunkIdx])) {
                $availBytes = strlen($chunks[$chunkIdx]) - $offset;
                if ($availBytes <= 0) {
                    $chunkIdx++;
                    $offset = 0;
                    if (! isset($chunks[$chunkIdx]) || $chunks[$chunkIdx] === '') {
                        break;
                    }
                    // Setiap pergantian ke CONTINUE di tengah karakter membawa 1 byte option flag encoding
                    $contFlag     = ord($chunks[$chunkIdx][0]);
                    $currentUtf16 = ($contFlag & 0x01) !== 0;
                    $offset       = 1;
                    $availBytes   = strlen($chunks[$chunkIdx]) - 1;
                }
                $bytesPerChar = $currentUtf16 ? 2 : 1;
                $availChars   = intdiv($availBytes, $bytesPerChar);
                if ($availChars <= 0) {
                    break;
                }
                $takeChars = min($charsLeft, $availChars);
                $takeBytes = $takeChars * $bytesPerChar;
                $slice     = substr($chunks[$chunkIdx], $offset, $takeBytes);
                $offset   += $takeBytes;
                $charsLeft -= $takeChars;
                $text     .= $currentUtf16
                    ? (@iconv('UTF-16LE', 'UTF-8//IGNORE', $slice) ?: '')
                    : self::convertFromCodepage($slice, $codepage);
            }

            $extraBytes = ($cRun * 4) + $cbExt;
            if ($extraBytes > 0) {
                $readBytes($extraBytes);
            }

            $strings[] = $text;
        }

        return $strings;
    }

    private static function decodeBiff8InlineString(string $data, int $offset, int $codepage): string
    {
        if (strlen($data) < $offset + 3) {
            return '';
        }
        $cch      = unpack('v', substr($data, $offset, 2))[1];
        $flags    = ord($data[$offset + 2]);
        $isUtf16  = ($flags & 0x01) !== 0;
        $hasExt   = ($flags & 0x04) !== 0;
        $hasRich  = ($flags & 0x08) !== 0;
        $pos      = $offset + 3 + ($hasRich ? 2 : 0) + ($hasExt ? 4 : 0);
        $byteLen  = $cch * ($isUtf16 ? 2 : 1);
        $slice    = substr($data, $pos, $byteLen);

        return $isUtf16
            ? (@iconv('UTF-16LE', 'UTF-8//IGNORE', $slice) ?: '')
            : self::convertFromCodepage($slice, $codepage);
    }

    private static function convertFromCodepage(string $raw, int $codepage): string
    {
        if ($raw === '') {
            return '';
        }
        if ($codepage === 65001) {
            return $raw;
        }
        $charset = match ($codepage) {
            1200    => 'UTF-16LE',
            1250    => 'WINDOWS-1250',
            1251    => 'WINDOWS-1251',
            1254    => 'WINDOWS-1254',
            10000   => 'MACINTOSH',
            default => 'WINDOWS-1252',
        };
        $conv = @iconv($charset, 'UTF-8//IGNORE', $raw);

        return is_string($conv) ? $conv : $raw;
    }

    private static function decodeRkValue(int $rk): float
    {
        $div100 = ($rk & 1) !== 0;
        $isInt  = ($rk & 2) !== 0;

        if ($isInt) {
            $signed = $rk >= 0x80000000 ? $rk - 0x100000000 : $rk;
            $val    = (float) ($signed >> 2);
        } else {
            $high = $rk & 0xFFFFFFFC;
            $val  = (float) unpack('e', pack('VV', 0, $high))[1];
        }

        return $div100 ? ($val / 100.0) : $val;
    }

    private static function formatExcelNumber(float $num): string
    {
        if (is_nan($num) || is_infinite($num)) {
            return '';
        }
        if (abs($num - round($num)) < 1e-9 && abs($num) < 1e15) {
            return sprintf('%.0f', round($num));
        }

        return rtrim(rtrim(sprintf('%.10F', $num), '0'), '.');
    }

    /**
     * @param list<list<string>> $rows
     *
     * @return list<list<string>>
     */
    private static function normalizeGrid(array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $maxCols = 0;
        foreach ($rows as $row) {
            $maxCols = max($maxCols, count($row));
        }
        $out = [];
        foreach ($rows as $row) {
            $out[] = array_pad($row, $maxCols, '');
        }

        return $out;
    }
}
