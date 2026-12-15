<?php

namespace App\Libraries;

use ZipArchive;

/**
 * Helper bersama untuk membangun template CSV/XLSX, normalisasi header/sel spreadsheet,
 * dan pemetaan otomatis kolom berbasis sinonim Bahasa Indonesia.
 */
class SpreadsheetTemplateHelper
{
    public static function normalizeHeaderKey(string $header): string
    {
        $clean = preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
        $clean = strtolower(trim($clean));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean) ?? $clean;

        return trim($clean, '_');
    }

    /**
     * @param array<int, string>                 $columns
     * @param array<string, array<int, string>>  $synonyms
     * @param array<int, string>                 $headers
     * @param array<string, string>              $manualOverrides
     * @param callable(string, string): bool     $fallbackMatcher fn($field, $normHeaderKey): bool
     *
     * @return array{mapping: array<string, ?string>, needsManualMapping: bool, headerLabels: array<string, string>}
     */
    public static function detectColumnMapping(
        array $columns,
        array $synonyms,
        array $headers,
        array $manualOverrides,
        callable $fallbackMatcher,
        string $requiredField = 'nama_lengkap'
    ): array {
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

        foreach ($columns as $field) {
            $override = trim((string) ($manualOverrides[$field] ?? ''));
            if ($override !== '' && in_array($override, $headers, true)) {
                $mapping[$field] = $override;
                $usedRaw[]       = $override;
            } else {
                $mapping[$field] = null;
            }
        }

        foreach ($columns as $field) {
            if ($mapping[$field] !== null) {
                continue;
            }

            foreach (($synonyms[$field] ?? []) as $synonym) {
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
                    if ($fallbackMatcher($field, $normKey)) {
                        $mapping[$field] = $rawKey;
                        $usedRaw[]       = $rawKey;
                        break;
                    }
                }
            }
        }

        return [
            'mapping'            => $mapping,
            'needsManualMapping' => $mapping[$requiredField] === null,
            'headerLabels'       => $headerLabels,
        ];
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

    /**
     * @param array<int, array<int, string>> $matrix
     */
    public static function buildCsvFromMatrix(array $matrix): string
    {
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        foreach ($matrix as $row) {
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    /**
     * @param array<int, array<int, string>> $matrix
     */
    public static function buildXlsxFromMatrix(array $matrix, string $sheetTitle = 'Template Data'): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'anjana_tpl_');
        if ($tmpFile === false) {
            return null;
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);

            return null;
        }

        $sheetNameSafe = htmlspecialchars(mb_substr($sheetTitle, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $sheetXml      = self::buildSheetXml($matrix);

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
            . '<sheets><sheet name="' . $sheetNameSafe . '" sheetId="1" r:id="rId1"/></sheets>'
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

    /**
     * Membentuk matriks Excel/CSV dari baris gagal dengan mempertahankan kolom template resmi
     * ditambah kolom `catatan_error` agar sekolah mudah memperbaiki dan mengunggah ulang.
     *
     * @param array<int, string>                        $templateColumns
     * @param array<int, array<string, mixed>>          $failedRows
     * @param callable(array<string, mixed>): list<string> $rowMapper
     *
     * @return array<int, array<int, string>>
     */
    public static function buildFailedRowsMatrix(array $templateColumns, array $failedRows, callable $rowMapper): array
    {
        $matrix   = [];
        $matrix[] = array_merge($templateColumns, ['catatan_error']);

        foreach ($failedRows as $row) {
            $cols   = $rowMapper($row);
            $errs   = array_filter(array_map(static fn ($e): string => trim((string) $e), (array) ($row['errors'] ?? [])));
            $cols[] = $errs !== [] ? implode('; ', $errs) : 'Data tidak valid';
            $matrix[] = $cols;
        }

        return $matrix;
    }
}
