<?php

namespace App\Libraries;

use PDO;
use Throwable;

/**
 * Layanan pembacaan read-only Database Nasional Sekolah Indonesia (SQLite 215k+ data)
 * untuk portal GTM Sales Anjana.
 */
class GtmSchoolDirectoryService
{
    private ?PDO $pdo = null;
    private string $dbPath = '';
    private string $initError = '';

    public function __construct(?string $customPath = null)
    {
        $candidates = [];
        if ($customPath !== null && trim($customPath) !== '') {
            $candidates[] = trim($customPath);
        }

        $envPath = function_exists('env') ? (string) env('GTM_SCHOOL_DB_PATH', '') : (string) ($_ENV['GTM_SCHOOL_DB_PATH'] ?? '');
        if ($envPath !== '') {
            $candidates[] = $envPath;
        }

        $candidates[] = WRITEPATH . 'gtm' . DIRECTORY_SEPARATOR . 'sekolah_indonesia.db';
        $candidates[] = WRITEPATH . 'gtm' . DIRECTORY_SEPARATOR . 'sekolah_indonesia_db' . DIRECTORY_SEPARATOR . 'sekolah_indonesia.db';
        $candidates[] = WRITEPATH . 'gtm' . DIRECTORY_SEPARATOR . 'sekolah_indonesia' . DIRECTORY_SEPARATOR . 'sekolah_indonesia.db';
        $candidates[] = 'C:\\Users\\yudha\\.gemini\\antigravity\\scratch\\Divisi Go To Market Anjana\\database\\sekolah_indonesia.db';

        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                $this->dbPath = $path;
                break;
            }
        }

        if ($this->dbPath === '') {
            $this->initError = 'File database SQLite nasional (sekolah_indonesia.db) belum ditemukan.';

            return;
        }

        if (! extension_loaded('pdo_sqlite')) {
            $this->initError = 'Ekstensi PHP pdo_sqlite belum aktif.';

            return;
        }

        try {
            $this->pdo = new PDO('sqlite:' . $this->dbPath, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (Throwable $e) {
            $this->initError = 'Gagal membuka database sekolah nasional: ' . $e->getMessage();
            $this->pdo       = null;
        }
    }

    public function isAvailable(): bool
    {
        return $this->pdo !== null;
    }

    public function getError(): string
    {
        return $this->initError;
    }

    public function getDbPath(): string
    {
        return $this->dbPath;
    }

    /**
     * @return array{
     *   total: int,
     *   swasta: int,
     *   negeri: int,
     *   with_wa: int,
     *   with_email: int,
     *   with_any_contact: int,
     *   swasta_with_wa: int,
     *   swasta_with_email: int,
     *   with_students: int
     * }
     */
    public function getStats(?string $jenjang = null): array
    {
        $empty = [
            'total'             => 0,
            'swasta'            => 0,
            'negeri'            => 0,
            'with_wa'           => 0,
            'with_email'        => 0,
            'with_any_contact'  => 0,
            'swasta_with_wa'    => 0,
            'swasta_with_email' => 0,
            'with_students'     => 0,
        ];
        if (! $this->pdo) {
            return $empty;
        }

        $selectExpr = "COUNT(*) AS total,
                       SUM(CASE WHEN status_code = 'S' THEN 1 ELSE 0 END) AS swasta,
                       SUM(CASE WHEN status_code = 'N' THEN 1 ELSE 0 END) AS negeri,
                       SUM(CASE WHEN TRIM(COALESCE(telepon_wa, '')) != '' THEN 1 ELSE 0 END) AS with_wa,
                       SUM(CASE WHEN TRIM(COALESCE(email, '')) != '' THEN 1 ELSE 0 END) AS with_email,
                       SUM(CASE WHEN TRIM(COALESCE(telepon_wa, '')) != '' OR TRIM(COALESCE(email, '')) != '' THEN 1 ELSE 0 END) AS with_any_contact,
                       SUM(CASE WHEN status_code = 'S' AND TRIM(COALESCE(telepon_wa, '')) != '' THEN 1 ELSE 0 END) AS swasta_with_wa,
                       SUM(CASE WHEN status_code = 'S' AND TRIM(COALESCE(email, '')) != '' THEN 1 ELSE 0 END) AS swasta_with_email,
                       SUM(CASE WHEN COALESCE(jumlah_siswa, 0) > 0 THEN 1 ELSE 0 END) AS with_students";

        $normJenjang = strtoupper(trim((string) $jenjang));
        if ($normJenjang !== '' && $normJenjang !== 'ALL') {
            $stmt = $this->pdo->prepare("SELECT {$selectExpr} FROM schools_master WHERE jenjang = :jenjang");
            $stmt->execute([':jenjang' => $normJenjang]);
            $row = $stmt->fetch() ?: [];
        } else {
            $row = $this->pdo->query("SELECT {$selectExpr} FROM schools_master")->fetch() ?: [];
        }

        return [
            'total'             => (int) ($row['total'] ?? 0),
            'swasta'            => (int) ($row['swasta'] ?? 0),
            'negeri'            => (int) ($row['negeri'] ?? 0),
            'with_wa'           => (int) ($row['with_wa'] ?? 0),
            'with_email'        => (int) ($row['with_email'] ?? 0),
            'with_any_contact'  => (int) ($row['with_any_contact'] ?? 0),
            'swasta_with_wa'    => (int) ($row['swasta_with_wa'] ?? 0),
            'swasta_with_email' => (int) ($row['swasta_with_email'] ?? 0),
            'with_students'     => (int) ($row['with_students'] ?? 0),
        ];
    }

    /**
     * @return list<string>
     */
    public function getProvinces(): array
    {
        if (! $this->pdo) {
            return [];
        }

        $rows = $this->pdo->query(
            "SELECT DISTINCT propinsi FROM schools_master WHERE propinsi != '' ORDER BY propinsi ASC"
        )->fetchAll();

        return array_values(array_map(static fn (array $r): string => (string) $r['propinsi'], $rows));
    }

    /**
     * @param array<string, string> $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function search(array $filters, int $page = 1, int $perPage = 25): array
    {
        $page    = max(1, $page);
        $perPage = max(10, min(100, $perPage));

        if (! $this->pdo) {
            return ['rows' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage, 'total_pages' => 1];
        }

        [$whereSql, $params] = $this->buildWhere($filters);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM schools_master {$whereSql}");
        $countStmt->execute($params);
        $total      = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page       = min($page, $totalPages);
        $offset     = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare(
            "SELECT npsn, external_id, nama_sekolah, jenjang, status_code, status_label,
                    propinsi, kabupaten_kota, kecamatan, alamat_jalan,
                    jumlah_siswa, nama_kontak, jabatan, telepon_wa, email, catatan_pain
             FROM schools_master
             {$whereSql}
             ORDER BY (CASE WHEN telepon_wa != '' OR email != '' THEN 0 ELSE 1 END) ASC,
                      propinsi ASC, kabupaten_kota ASC, jenjang ASC, nama_sekolah ASC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'rows'        => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * @param list<string> $npsns
     *
     * @return list<array<string, mixed>>
     */
    public function findByNpsns(array $npsns): array
    {
        if (! $this->pdo) {
            return [];
        }

        $clean = array_values(array_unique(array_filter(array_map(
            static fn ($n): string => trim((string) $n),
            $npsns
        ))));
        if ($clean === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        $stmt         = $this->pdo->prepare(
            "SELECT npsn, external_id, nama_sekolah, jenjang, status_label, propinsi, kabupaten_kota, kecamatan, alamat_jalan,
                    jumlah_siswa, nama_kontak, jabatan, telepon_wa, email, catatan_pain
             FROM schools_master
             WHERE npsn IN ({$placeholders})"
        );
        $stmt->execute($clean);

        return $stmt->fetchAll();
    }

    /**
     * Ambil seluruh sekolah yang sudah memiliki telepon/WA atau email di SQLite.
     *
     * @param array<string, string> $filters
     *
     * @return list<array<string, mixed>>
     */
    public function findAllContacted(array $filters = [], int $limit = 1000): array
    {
        if (! $this->pdo) {
            return [];
        }

        $filters['has_contact'] = '1';
        [$whereSql, $params]    = $this->buildWhere($filters);
        $limitVal               = max(1, min(5000, $limit));

        $stmt = $this->pdo->prepare(
            "SELECT npsn, external_id, nama_sekolah, jenjang, status_label, propinsi, kabupaten_kota, kecamatan, alamat_jalan,
                    jumlah_siswa, nama_kontak, jabatan, telepon_wa, email, catatan_pain
             FROM schools_master
             {$whereSql}
             ORDER BY propinsi ASC, kabupaten_kota ASC, nama_sekolah ASC
             LIMIT :limit"
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limitVal, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, string> $filters
     *
     * @return array{0: string, 1: array<string, string>}
     */
    private function buildWhere(array $filters): array
    {
        $clauses = [];
        $params  = [];

        $status = strtoupper(trim((string) ($filters['status'] ?? 'S')));
        if (in_array($status, ['S', 'N'], true)) {
            $clauses[]         = 'status_code = :status';
            $params[':status'] = $status;
        }

        $jenjang = strtoupper(trim((string) ($filters['jenjang'] ?? 'ALL')));
        if ($jenjang !== '' && $jenjang !== 'ALL') {
            $clauses[]          = 'jenjang = :jenjang';
            $params[':jenjang'] = $jenjang;
        }

        $prov = trim((string) ($filters['provinsi'] ?? ''));
        if ($prov !== '') {
            $clauses[]           = 'propinsi = :provinsi';
            $params[':provinsi'] = $prov;
        }

        $kota = mb_strtolower(trim((string) ($filters['kota'] ?? '')));
        if ($kota !== '') {
            $clauses[]       = 'LOWER(kabupaten_kota) LIKE :kota';
            $params[':kota'] = '%' . $kota . '%';
        }

        $q = mb_strtolower(trim((string) ($filters['q'] ?? '')));
        if ($q !== '') {
            $clauses[]    = '(LOWER(nama_sekolah) LIKE :q OR npsn LIKE :q)';
            $params[':q'] = '%' . $q . '%';
        }

        if (($filters['has_contact'] ?? '') === '1') {
            $clauses[] = "(TRIM(COALESCE(telepon_wa, '')) != '' OR TRIM(COALESCE(email, '')) != '')";
        }

        $whereSql = $clauses !== [] ? 'WHERE ' . implode(' AND ', $clauses) : '';

        return [$whereSql, $params];
    }

    /**
     * Memperbarui data kontak & jumlah siswa suatu sekolah di SQLite berdasarkan NPSN.
     *
     * @param array<string, mixed> $data
     */
    public function updateContactByNpsn(string $npsn, array $data): bool
    {
        $npsn = trim($npsn);
        if (! $this->pdo || $npsn === '') {
            return false;
        }

        $students = isset($data['jumlah_siswa']) && (int) $data['jumlah_siswa'] > 0
            ? (int) $data['jumlah_siswa']
            : null;

        $stmt = $this->pdo->prepare(
            'UPDATE schools_master
             SET jumlah_siswa = :jumlah_siswa,
                 nama_kontak  = :nama_kontak,
                 jabatan      = :jabatan,
                 telepon_wa   = :telepon_wa,
                 email        = :email,
                 updated_at   = CURRENT_TIMESTAMP
             WHERE npsn = :npsn'
        );

        return $stmt->execute([
            ':jumlah_siswa' => $students,
            ':nama_kontak'  => trim((string) ($data['nama_kontak'] ?? '')),
            ':jabatan'      => trim((string) ($data['jabatan'] ?? '')),
            ':telepon_wa'   => trim((string) ($data['telepon_wa'] ?? '')),
            ':email'        => strtolower(trim((string) ($data['email'] ?? ''))),
            ':npsn'         => $npsn,
        ]);
    }

    /**
     * Update massal data kontak & jumlah_siswa di SQLite dari daftar baris CSV.
     * Hanya menimpa kolom yang tidak kosong pada baris CSV.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return array{updated: int, skipped: int, matched_npsns: list<string>}
     */
    public function bulkEnrichRows(array $rows): array
    {
        if (! $this->pdo || $rows === []) {
            return ['updated' => 0, 'skipped' => count($rows), 'matched_npsns' => []];
        }

        $findByNpsn   = $this->pdo->prepare('SELECT npsn, jumlah_siswa, nama_kontak, jabatan, telepon_wa, email FROM schools_master WHERE npsn = ? LIMIT 1');
        $findByName   = $this->pdo->prepare('SELECT npsn, jumlah_siswa, nama_kontak, jabatan, telepon_wa, email FROM schools_master WHERE LOWER(nama_sekolah) = ? LIMIT 1');
        $findNameCity = $this->pdo->prepare('SELECT npsn, jumlah_siswa, nama_kontak, jabatan, telepon_wa, email FROM schools_master WHERE LOWER(nama_sekolah) = ? AND LOWER(kabupaten_kota) LIKE ? LIMIT 1');

        $updStmt = $this->pdo->prepare(
            'UPDATE schools_master
             SET jumlah_siswa = :jumlah_siswa,
                 nama_kontak  = :nama_kontak,
                 jabatan      = :jabatan,
                 telepon_wa   = :telepon_wa,
                 email        = :email,
                 updated_at   = CURRENT_TIMESTAMP
             WHERE npsn = :npsn'
        );

        $updated      = 0;
        $skipped      = 0;
        $matchedNpsns = [];

        $this->pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                $npsn   = trim((string) ($row['npsn'] ?? ''));
                $school = mb_strtolower(trim((string) ($row['nama_sekolah'] ?? '')));
                $kota   = mb_strtolower(trim((string) ($row['kota'] ?? '')));

                $existing = null;
                if ($npsn !== '') {
                    $findByNpsn->execute([$npsn]);
                    $existing = $findByNpsn->fetch() ?: null;
                }
                if ($existing === null && $school !== '') {
                    if ($kota !== '') {
                        $findNameCity->execute([$school, '%' . $kota . '%']);
                        $existing = $findNameCity->fetch() ?: null;
                    }
                    if ($existing === null) {
                        $findByName->execute([$school]);
                        $existing = $findByName->fetch() ?: null;
                    }
                }

                if ($existing === null) {
                    $skipped++;
                    continue;
                }

                $newStudents = isset($row['jumlah_siswa']) && (int) $row['jumlah_siswa'] > 0
                    ? (int) $row['jumlah_siswa']
                    : ($existing['jumlah_siswa'] ?: null);
                $newKontak = trim((string) ($row['nama_kontak'] ?? '')) !== ''
                    ? trim((string) $row['nama_kontak'])
                    : (string) ($existing['nama_kontak'] ?? '');
                $newJabatan = trim((string) ($row['jabatan'] ?? '')) !== ''
                    ? trim((string) $row['jabatan'])
                    : (string) ($existing['jabatan'] ?? '');
                $newPhone = trim((string) ($row['telepon_wa'] ?? '')) !== ''
                    ? trim((string) $row['telepon_wa'])
                    : (string) ($existing['telepon_wa'] ?? '');
                $newEmail = trim((string) ($row['email'] ?? '')) !== ''
                    ? strtolower(trim((string) $row['email']))
                    : (string) ($existing['email'] ?? '');

                $updStmt->execute([
                    ':jumlah_siswa' => $newStudents,
                    ':nama_kontak'  => $newKontak,
                    ':jabatan'      => $newJabatan,
                    ':telepon_wa'   => $newPhone,
                    ':email'        => $newEmail,
                    ':npsn'         => (string) $existing['npsn'],
                ]);

                $updated++;
                $matchedNpsns[] = (string) $existing['npsn'];
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return [
            'updated'       => $updated,
            'skipped'       => $skipped,
            'matched_npsns' => array_values(array_unique($matchedNpsns)),
        ];
    }
}
