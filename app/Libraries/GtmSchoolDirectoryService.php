<?php

namespace App\Libraries;

use PDO;
use Throwable;

/**
 * Layanan pembacaan Database Nasional Sekolah Indonesia (SQLite 215k+ data)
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

        $rawEnv  = function_exists('env') ? (string) env('GTM_SCHOOL_DB_PATH', '') : (string) ($_ENV['GTM_SCHOOL_DB_PATH'] ?? '');
        $envPath = trim($rawEnv, " \t\n\r\0\x0B'\"");
        if ($envPath !== '') {
            $candidates[] = $envPath;
        }

        $candidates[] = WRITEPATH . 'gtm' . DIRECTORY_SEPARATOR . 'sekolah_indonesia.db';
        $candidates[] = WRITEPATH . 'gtm' . DIRECTORY_SEPARATOR . 'sekolah_indonesia_db' . DIRECTORY_SEPARATOR . 'sekolah_indonesia.db';
        $candidates[] = WRITEPATH . 'gtm' . DIRECTORY_SEPARATOR . 'sekolah_indonesia' . DIRECTORY_SEPARATOR . 'sekolah_indonesia.db';

        foreach ($candidates as $path) {
            if ($path !== '' && is_file($path)) {
                $this->dbPath = $path;
                break;
            }
        }

        if ($this->dbPath === '') {
            $this->initError = 'File database SQLite nasional (sekolah_indonesia.db) belum ditemukan. Letakkan di writable/gtm/ atau atur GTM_SCHOOL_DB_PATH di .env.';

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
                PDO::ATTR_TIMEOUT            => 5,
            ]);
            $this->pdo->exec('PRAGMA busy_timeout = 5000');
            $this->ensureDataSourceColumn();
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
            'from_python'       => 0,
            'from_maps'         => 0,
            'from_python_maps'  => 0,
        ];
        if (! $this->pdo) {
            return $empty;
        }

        $normJenjang = strtoupper(trim((string) $jenjang));
        $cacheKey    = 'gtm_dir_stats_' . ($normJenjang !== '' && $normJenjang !== 'ALL' ? $normJenjang : 'ALL');
        $cache       = \Config\Services::cache();
        $cached      = $cache->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $selectExpr = "COUNT(*) AS total,
                       SUM(CASE WHEN status_code = 'S' THEN 1 ELSE 0 END) AS swasta,
                       SUM(CASE WHEN status_code = 'N' THEN 1 ELSE 0 END) AS negeri,
                       SUM(CASE WHEN telepon_wa IS NOT NULL AND TRIM(telepon_wa) != '' THEN 1 ELSE 0 END) AS with_wa,
                       SUM(CASE WHEN email IS NOT NULL AND TRIM(email) != '' THEN 1 ELSE 0 END) AS with_email,
                       SUM(CASE WHEN (telepon_wa IS NOT NULL AND TRIM(telepon_wa) != '') OR (email IS NOT NULL AND TRIM(email) != '') THEN 1 ELSE 0 END) AS with_any_contact,
                       SUM(CASE WHEN status_code = 'S' AND telepon_wa IS NOT NULL AND TRIM(telepon_wa) != '' THEN 1 ELSE 0 END) AS swasta_with_wa,
                       SUM(CASE WHEN status_code = 'S' AND email IS NOT NULL AND TRIM(email) != '' THEN 1 ELSE 0 END) AS swasta_with_email,
                       SUM(CASE WHEN COALESCE(jumlah_siswa, 0) > 0 THEN 1 ELSE 0 END) AS with_students,
                       SUM(CASE WHEN COALESCE(NULLIF(TRIM(data_source), ''), 'python_scraper') = 'python_scraper' THEN 1 ELSE 0 END) AS from_python,
                       SUM(CASE WHEN data_source = 'google_maps' THEN 1 ELSE 0 END) AS from_maps,
                       SUM(CASE WHEN data_source = 'python_maps' THEN 1 ELSE 0 END) AS from_python_maps";

        if ($normJenjang !== '' && $normJenjang !== 'ALL') {
            $stmt = $this->pdo->prepare("SELECT {$selectExpr} FROM schools_master WHERE jenjang = :jenjang");
            $stmt->execute([':jenjang' => $normJenjang]);
            $row = $stmt->fetch() ?: [];
        } else {
            $row = $this->pdo->query("SELECT {$selectExpr} FROM schools_master")->fetch() ?: [];
        }

        $stats = [
            'total'             => (int) ($row['total'] ?? 0),
            'swasta'            => (int) ($row['swasta'] ?? 0),
            'negeri'            => (int) ($row['negeri'] ?? 0),
            'with_wa'           => (int) ($row['with_wa'] ?? 0),
            'with_email'        => (int) ($row['with_email'] ?? 0),
            'with_any_contact'  => (int) ($row['with_any_contact'] ?? 0),
            'swasta_with_wa'    => (int) ($row['swasta_with_wa'] ?? 0),
            'swasta_with_email' => (int) ($row['swasta_with_email'] ?? 0),
            'with_students'     => (int) ($row['with_students'] ?? 0),
            'from_python'       => (int) ($row['from_python'] ?? 0),
            'from_maps'         => (int) ($row['from_maps'] ?? 0),
            'from_python_maps'  => (int) ($row['from_python_maps'] ?? 0),
        ];

        $cache->save($cacheKey, $stats, 600);

        return $stats;
    }

    public function clearStatsCache(): void
    {
        $cache = \Config\Services::cache();
        foreach (['ALL', 'SD', 'SMP', 'SMA', 'SMK'] as $k) {
            $cache->delete('gtm_dir_stats_' . $k);
        }
    }

    /**
     * @return list<string>
     */
    public function getProvinces(): array
    {
        if (! $this->pdo) {
            return [];
        }

        $cache  = \Config\Services::cache();
        $cached = $cache->get('gtm_dir_provinces');
        if (is_array($cached)) {
            return $cached;
        }

        $rows = $this->pdo->query(
            "SELECT DISTINCT propinsi FROM schools_master WHERE propinsi != '' ORDER BY propinsi ASC"
        )->fetchAll();

        $provs = array_values(array_map(static fn (array $r): string => (string) $r['propinsi'], $rows));
        $cache->save('gtm_dir_provinces', $provs, 3600);

        return $provs;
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
                    jumlah_siswa, nama_kontak, jabatan, telepon_wa, email, catatan_pain,
                    COALESCE(NULLIF(TRIM(data_source), ''), 'python_scraper') AS data_source
             FROM schools_master
             {$whereSql}
             ORDER BY (CASE WHEN (telepon_wa IS NOT NULL AND telepon_wa != '') OR (email IS NOT NULL AND email != '') THEN 0 ELSE 1 END) ASC,
                      (CASE WHEN data_source IN ('google_maps', 'python_maps') THEN 0 ELSE 1 END) ASC,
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

        // Chunk max 500 parameter agar tidak melanggar SQLITE_MAX_VARIABLE_NUMBER (999).
        $all = [];
        foreach (array_chunk($clean, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmt         = $this->pdo->prepare(
                "SELECT npsn, external_id, nama_sekolah, jenjang, status_code, status_label, propinsi, kabupaten_kota, kecamatan, alamat_jalan,
                        jumlah_siswa, nama_kontak, jabatan, telepon_wa, email, catatan_pain
                 FROM schools_master
                 WHERE npsn IN ({$placeholders})"
            );
            $stmt->execute($chunk);
            foreach ($stmt->fetchAll() as $row) {
                $all[] = $row;
            }
        }

        return $all;
    }

    /**
     * Ambil batch sekolah yang sudah memiliki telepon/WA atau email di SQLite dengan dukungan offset.
     *
     * @param array<string, string> $filters
     *
     * @return list<array<string, mixed>>
     */
    public function findAllContacted(array $filters = [], int $limit = 1000, int $offset = 0): array
    {
        if (! $this->pdo) {
            return [];
        }

        $filters['has_contact'] = '1';
        [$whereSql, $params]    = $this->buildWhere($filters);
        $limitVal               = max(1, min(5000, $limit));
        $offsetVal              = max(0, $offset);

        $stmt = $this->pdo->prepare(
            "SELECT npsn, external_id, nama_sekolah, jenjang, status_code, status_label, propinsi, kabupaten_kota, kecamatan, alamat_jalan,
                    jumlah_siswa, nama_kontak, jabatan, telepon_wa, email, catatan_pain
             FROM schools_master
             {$whereSql}
             ORDER BY propinsi ASC, kabupaten_kota ASC, nama_sekolah ASC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limitVal, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offsetVal, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, string> $filters
     */
    public function countContacted(array $filters = []): int
    {
        if (! $this->pdo) {
            return 0;
        }

        $filters['has_contact'] = '1';
        [$whereSql, $params]    = $this->buildWhere($filters);
        $stmt                   = $this->pdo->prepare("SELECT COUNT(*) FROM schools_master {$whereSql}");
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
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
            if (preg_match('/^\d{6,12}$/', $q) === 1) {
                $clauses[]    = 'npsn LIKE :q_prefix';
                $params[':q_prefix'] = $q . '%';
            } else {
                $clauses[]    = '(LOWER(nama_sekolah) LIKE :q OR npsn LIKE :q)';
                $params[':q'] = '%' . $q . '%';
            }
        }

        if (($filters['has_contact'] ?? '') === '1') {
            $clauses[] = "((telepon_wa IS NOT NULL AND TRIM(telepon_wa) != '') OR (email IS NOT NULL AND TRIM(email) != ''))";
        }

        $dataSource = strtolower(trim((string) ($filters['data_source'] ?? '')));
        if ($dataSource === 'python_scraper') {
            $clauses[] = "COALESCE(NULLIF(TRIM(data_source), ''), 'python_scraper') = 'python_scraper'";
        } elseif ($dataSource === 'google_maps') {
            $clauses[] = "data_source = 'google_maps'";
        } elseif ($dataSource === 'python_maps') {
            $clauses[] = "data_source = 'python_maps'";
        } elseif ($dataSource === 'maps_any') {
            $clauses[] = "data_source IN ('google_maps', 'python_maps')";
        }

        $whereSql = $clauses !== [] ? 'WHERE ' . implode(' AND ', $clauses) : '';

        return [$whereSql, $params];
    }

    /**
     * Memperbarui data kontak & jumlah siswa suatu sekolah di SQLite berdasarkan NPSN
     * tanpa menimpa field yang sudah terisi dengan nilai kosong jika tidak diubah secara eksplisit.
     *
     * @param array<string, mixed> $data
     */
    public function updateContactByNpsn(string $npsn, array $data): bool
    {
        $npsn = trim($npsn);
        if (! $this->pdo || $npsn === '') {
            return false;
        }

        $find = $this->pdo->prepare('SELECT npsn, jumlah_siswa, nama_kontak, jabatan, telepon_wa, email FROM schools_master WHERE npsn = ? LIMIT 1');
        $find->execute([$npsn]);
        $existing = $find->fetch();
        if (! $existing) {
            return false;
        }

        $students = isset($data['jumlah_siswa']) && (int) $data['jumlah_siswa'] > 0
            ? (int) $data['jumlah_siswa']
            : ($existing['jumlah_siswa'] ?: null);
        $kontak  = trim((string) ($data['nama_kontak'] ?? ''));
        $jabatan = trim((string) ($data['jabatan'] ?? ''));
        $phone   = trim((string) ($data['telepon_wa'] ?? ''));
        $email   = strtolower(trim((string) ($data['email'] ?? '')));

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

        $ok = $stmt->execute([
            ':jumlah_siswa' => $students,
            ':nama_kontak'  => $kontak !== '' ? $kontak : (string) ($existing['nama_kontak'] ?? ''),
            ':jabatan'      => $jabatan !== '' ? $jabatan : (string) ($existing['jabatan'] ?? ''),
            ':telepon_wa'   => $phone !== '' ? $phone : (string) ($existing['telepon_wa'] ?? ''),
            ':email'        => $email !== '' ? $email : (string) ($existing['email'] ?? ''),
            ':npsn'         => $npsn,
        ]);

        if ($ok) {
            $this->clearStatsCache();
        }

        return $ok && $stmt->rowCount() >= 0;
    }

    /**
     * Update massal data kontak & jumlah_siswa di SQLite dari daftar baris CSV.
     * Hanya menimpa kolom yang tidak kosong pada baris CSV dan mencegah salah cocok nama sekolah ambigu.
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
        $findNameCity = $this->pdo->prepare('SELECT npsn, jumlah_siswa, nama_kontak, jabatan, telepon_wa, email FROM schools_master WHERE LOWER(nama_sekolah) = ? AND LOWER(kabupaten_kota) LIKE ? LIMIT 2');
        $findByName   = $this->pdo->prepare('SELECT npsn, jumlah_siswa, nama_kontak, jabatan, telepon_wa, email FROM schools_master WHERE LOWER(nama_sekolah) = ? LIMIT 2');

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
                        $matches = $findNameCity->fetchAll();
                        if (count($matches) === 1) {
                            $existing = $matches[0];
                        }
                    } elseif ($school !== '') {
                        // Hanya cocokkan tanpa kota jika nama sekolah benar-benar unik (1 hasil).
                        $findByName->execute([$school]);
                        $matches = $findByName->fetchAll();
                        if (count($matches) === 1) {
                            $existing = $matches[0];
                        }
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

        if ($updated > 0) {
            $this->clearStatsCache();
        }

        return [
            'updated'       => $updated,
            'skipped'       => $skipped,
            'matched_npsns' => array_values(array_unique($matchedNpsns)),
        ];
    }

    /**
     * Memastikan kolom `data_source` tersedia di tabel SQLite `schools_master`
     * untuk membedakan data dari `python_scraper`, `google_maps`, atau `python_maps` (diperkaya dari Maps).
     */
    private function ensureDataSourceColumn(): void
    {
        if (! $this->pdo) {
            return;
        }

        try {
            $cols = $this->pdo->query('PRAGMA table_info(schools_master)')->fetchAll();
            $has  = false;
            foreach ($cols as $c) {
                if (strtolower((string) ($c['name'] ?? '')) === 'data_source') {
                    $has = true;
                    break;
                }
            }
            if (! $has) {
                $this->pdo->exec("ALTER TABLE schools_master ADD COLUMN data_source TEXT DEFAULT 'python_scraper'");
                $this->pdo->exec('CREATE INDEX IF NOT EXISTS idx_schools_data_source ON schools_master(data_source)');
                $this->clearStatsCache();
            }
        } catch (Throwable $e) {
            // Best-effort schema guard
        }
    }

    /**
     * Memasukkan atau memperkaya baris sekolah hasil Google Maps ke tabel master `schools_master`
     * (Database Semua Jenjang) dengan flag sumber data:
     * - `google_maps` : sekolah baru yang berasal dari pencarian Maps
     * - `python_maps` : sekolah eksisting dari Scraper Python yang diperkaya kontak/Maps-nya
     *
     * @param array<string, mixed> $item
     *
     * @return array{ok:bool, action:string, npsn:string, data_source:string}
     */
    public function upsertFromMaps(array $item): array
    {
        if (! $this->pdo) {
            return ['ok' => false, 'action' => 'unavailable', 'npsn' => '', 'data_source' => ''];
        }

        $name = trim((string) ($item['nama_sekolah'] ?? ''));
        if ($name === '') {
            return ['ok' => false, 'action' => 'skipped', 'npsn' => '', 'data_source' => ''];
        }

        $kota      = trim((string) ($item['kota'] ?? ''));
        $alamat    = trim((string) ($item['alamat'] ?? ''));
        $jenjang   = strtoupper(trim((string) ($item['jenjang'] ?? 'SMA'))) ?: 'SMA';
        $statusLbl = ucfirst(strtolower(trim((string) ($item['status_sekolah'] ?? 'Swasta'))));
        $statusCd  = $statusLbl === 'Negeri' ? 'N' : 'S';
        $statusLbl = $statusCd === 'N' ? 'Negeri' : 'Swasta';
        $phone     = trim((string) ($item['telepon_norm'] ?? ($item['telepon_raw'] ?? '')));
        $placeId   = trim((string) ($item['place_id'] ?? ''));

        $noteParts = [];
        if (! empty($item['website'])) {
            $noteParts[] = 'Web: ' . trim((string) $item['website']);
        }
        if (! empty($item['rating'])) {
            $noteParts[] = 'Rating Maps: ' . $item['rating'] . ' (' . (int) ($item['review_count'] ?? 0) . ' ulasan)';
        }
        if (! empty($item['maps_url'])) {
            $noteParts[] = 'Maps: ' . trim((string) $item['maps_url']);
        }
        if (! empty($item['skor'])) {
            $noteParts[] = 'Skor Maps: ' . (int) $item['skor'] . '/100';
        }
        $mapsNote = implode(' | ', $noteParts);

        // 1. Cek apakah sudah ada berdasarkan external_id (place_id) atau nama + kota
        $existing = null;
        if ($placeId !== '') {
            $st = $this->pdo->prepare('SELECT npsn, telepon_wa, catatan_pain, alamat_jalan, data_source FROM schools_master WHERE external_id = ? LIMIT 1');
            $st->execute([$placeId]);
            $existing = $st->fetch() ?: null;
        }

        if ($existing === null && $kota !== '') {
            $st = $this->pdo->prepare('SELECT npsn, telepon_wa, catatan_pain, alamat_jalan, data_source FROM schools_master WHERE LOWER(nama_sekolah) = ? AND LOWER(kabupaten_kota) LIKE ? LIMIT 1');
            $st->execute([mb_strtolower($name), '%' . mb_strtolower($kota) . '%']);
            $existing = $st->fetch() ?: null;
        }

        if ($existing === null) {
            $st = $this->pdo->prepare('SELECT npsn, telepon_wa, catatan_pain, alamat_jalan, data_source FROM schools_master WHERE LOWER(nama_sekolah) = ? LIMIT 2');
            $st->execute([mb_strtolower($name)]);
            $rows = $st->fetchAll();
            if (count($rows) === 1) {
                $existing = $rows[0];
            }
        }

        if ($existing !== null) {
            $prevSource = trim((string) ($existing['data_source'] ?? ''));
            if ($prevSource === '') {
                $prevSource = 'python_scraper';
            }
            $newSource = $prevSource === 'google_maps' ? 'google_maps' : 'python_maps';
            $newPhone  = $phone !== '' ? $phone : (string) ($existing['telepon_wa'] ?? '');
            $oldNote   = trim((string) ($existing['catatan_pain'] ?? ''));
            $newNote   = $mapsNote !== ''
                ? ($oldNote !== '' && ! str_contains($oldNote, $mapsNote) ? $oldNote . ' | ' . $mapsNote : $mapsNote)
                : $oldNote;
            $newAddr   = trim((string) ($existing['alamat_jalan'] ?? '')) !== '' ? (string) $existing['alamat_jalan'] : $alamat;

            $upd = $this->pdo->prepare(
                'UPDATE schools_master
                 SET telepon_wa   = :phone,
                     alamat_jalan = :addr,
                     catatan_pain = :note,
                     data_source  = :src,
                     updated_at   = CURRENT_TIMESTAMP
                 WHERE npsn = :npsn'
            );
            $upd->execute([
                ':phone' => $newPhone,
                ':addr'  => $newAddr,
                ':note'  => $newNote,
                ':src'   => $newSource,
                ':npsn'  => (string) $existing['npsn'],
            ]);
            $this->clearStatsCache();

            return [
                'ok'          => true,
                'action'      => 'enriched',
                'npsn'        => (string) $existing['npsn'],
                'data_source' => $newSource,
            ];
        }

        // 2. Insert baru sebagai data dari Google Maps dengan NPSN sintetis MAPS-XXXXXXXXXX
        $seedKey = $placeId !== '' ? $placeId : (mb_strtolower($name) . '|' . mb_strtolower($kota));
        $npsnKey = 'MAPS-' . strtoupper(substr(md5($seedKey), 0, 10));
        $propinsi = $this->inferProvinceByCity($kota);
        $kabKota  = $kota !== '' ? $kota : 'Indonesia';

        $ins = $this->pdo->prepare(
            'INSERT OR REPLACE INTO schools_master
             (npsn, external_id, nama_sekolah, jenjang, status_code, status_label,
              kode_prop, propinsi, kode_kab_kota, kabupaten_kota, kode_kec, kecamatan,
              alamat_jalan, telepon_wa, email, nama_kontak, jabatan, catatan_pain, crm_status, data_source, updated_at)
             VALUES
             (:npsn, :ext_id, :nama, :jenjang, :status_code, :status_label,
              "", :propinsi, "", :kab_kota, "", "",
              :alamat, :phone, "", "", "", :note, "BELUM_DIHUBUNGI", "google_maps", CURRENT_TIMESTAMP)'
        );
        $ins->execute([
            ':npsn'         => $npsnKey,
            ':ext_id'       => $placeId,
            ':nama'         => $name,
            ':jenjang'      => $jenjang,
            ':status_code'  => $statusCd,
            ':status_label' => $statusLbl,
            ':propinsi'     => $propinsi,
            ':kab_kota'     => $kabKota,
            ':alamat'       => $alamat,
            ':phone'        => $phone,
            ':note'         => $mapsNote,
        ]);
        $this->clearStatsCache();

        return [
            'ok'          => true,
            'action'      => 'inserted',
            'npsn'        => $npsnKey,
            'data_source' => 'google_maps',
        ];
    }

    private function inferProvinceByCity(string $kota): string
    {
        $clean = mb_strtolower(trim($kota));
        if (! $this->pdo || $clean === '') {
            return '';
        }

        try {
            $st = $this->pdo->prepare(
                "SELECT propinsi FROM schools_master WHERE LOWER(kabupaten_kota) LIKE ? AND propinsi != '' LIMIT 1"
            );
            $st->execute(['%' . $clean . '%']);
            $prov = $st->fetchColumn();

            return is_string($prov) ? trim($prov) : '';
        } catch (Throwable $e) {
            return '';
        }
    }
}
