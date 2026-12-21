<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Layanan presensi harian siswa (input per kelas & scan QR Kartu Pelajar tanpa biaya API eksternal).
 */
class StudentAttendanceService
{
    public const VALID_STATUSES = ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'];

    public static function makeQrToken(int $schoolId, int $siswaId): string
    {
        $secret = trim((string) (getenv('encryption.key') ?: ($_ENV['encryption.key'] ?? 'anjana-qr-default-key')));
        $sig    = substr(hash_hmac('sha256', $schoolId . ':' . $siswaId, $secret), 0, 10);

        return "ANJANA-STD-{$schoolId}-{$siswaId}-{$sig}";
    }

    /**
     * Resolusi token QR kartu pelajar atau NIS menjadi baris siswa aktif pada tenant terkait.
     *
     * @return array<string, mixed>|null
     */
    public static function resolveQrStudent(BaseConnection $db, int $schoolId, string $rawCode): ?array
    {
        $code = trim($rawCode);
        if ($code === '') {
            return null;
        }

        if (preg_match('/^ANJANA-STD-(\d+)-(\d+)-([a-f0-9]{10})$/i', $code, $m) === 1) {
            $parsedSchoolId = (int) $m[1];
            $parsedSiswaId  = (int) $m[2];
            $expected       = self::makeQrToken($schoolId, $parsedSiswaId);

            if ($parsedSchoolId !== $schoolId || ! hash_equals(strtolower($expected), strtolower($code))) {
                return null;
            }

            return $db->table('siswa')
                ->where('id', $parsedSiswaId)
                ->where('school_id', $schoolId)
                ->where('status', 'aktif')
                ->get()
                ->getRowArray() ?: null;
        }

        // Fallback: baca tepat berdasarkan NIS siswa aktif di sekolah ini
        return $db->table('siswa')
            ->where('nis', $code)
            ->where('school_id', $schoolId)
            ->where('status', 'aktif')
            ->get()
            ->getRowArray() ?: null;
    }

    /**
     * @return array{
     *     students: list<array<string, mixed>>,
     *     counts: array{total: int, hadir: int, terlambat: int, izin: int, sakit: int, alpa: int, belum: int}
     * }
     */
    public static function getClassAttendanceViewData(
        BaseConnection $db,
        int $schoolId,
        int $taId,
        int $kelasId,
        string $tanggal
    ): array {
        $counts = ['total' => 0, 'hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'belum' => 0];
        if ($taId <= 0 || $kelasId <= 0) {
            return ['students' => [], 'counts' => $counts];
        }

        $rows = $db->table('penempatan_kelas pk')
            ->select('s.id as siswa_id, s.nis, s.nisn, s.nama, s.jenis_kelamin, ps.status as presensi_status, ps.jam_masuk, ps.metode, ps.catatan')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->join(
                'presensi_siswa ps',
                'ps.siswa_id = s.id AND ps.school_id = s.school_id AND ps.tanggal = ' . $db->escape($tanggal),
                'left'
            )
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('pk.kelas_id', $kelasId)
            ->where('s.status', 'aktif')
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        $counts['total'] = count($rows);
        foreach ($rows as &$r) {
            $r['qr_token'] = self::makeQrToken($schoolId, (int) $r['siswa_id']);
            $st            = (string) ($r['presensi_status'] ?? '');
            if ($st !== '' && isset($counts[$st])) {
                $counts[$st]++;
            } else {
                $counts['belum']++;
            }
        }
        unset($r);

        return ['students' => $rows, 'counts' => $counts];
    }

    /**
     * Simpan presensi harian satu kelas secara massal (upsert aman per siswa & tanggal).
     *
     * @param array<int|string, string> $statusMap
     * @param array<int|string, string> $noteMap
     */
    public static function saveClassAttendance(
        BaseConnection $db,
        int $schoolId,
        int $taId,
        int $kelasId,
        string $tanggal,
        array $statusMap,
        array $noteMap,
        int $actorUserId
    ): int {
        if ($taId <= 0 || $kelasId <= 0 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) !== 1) {
            return 0;
        }

        $enrolled = $db->table('penempatan_kelas pk')
            ->select('s.id')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('pk.kelas_id', $kelasId)
            ->where('s.status', 'aktif')
            ->get()
            ->getResultArray();

        $allowedIds = array_flip(array_map(static fn ($r): int => (int) $r['id'], $enrolled));
        $now        = date('Y-m-d H:i:s');
        $jamNow     = date('H:i:s');
        $saved      = 0;

        $db->transBegin();
        foreach ($statusMap as $sidRaw => $stRaw) {
            $sid = (int) $sidRaw;
            if (! isset($allowedIds[$sid])) {
                continue;
            }
            $st = strtolower(trim((string) $stRaw));
            if (! in_array($st, self::VALID_STATUSES, true)) {
                continue;
            }

            $note = mb_substr(trim((string) ($noteMap[$sidRaw] ?? '')), 0, 255);
            $existing = $db->table('presensi_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $sid)
                ->where('tanggal', $tanggal)
                ->get()
                ->getRowArray();

            if ($existing) {
                $db->table('presensi_siswa')->where('id', (int) $existing['id'])->update([
                    'tahun_ajaran_id'     => $taId,
                    'kelas_id'            => $kelasId,
                    'status'              => $st,
                    'jam_masuk'           => in_array($st, ['hadir', 'terlambat'], true) ? ($existing['jam_masuk'] ?: $jamNow) : null,
                    'catatan'             => $note !== '' ? $note : null,
                    'recorded_by_user_id' => $actorUserId,
                    'updated_at'          => $now,
                ]);
            } else {
                $db->table('presensi_siswa')->insert([
                    'school_id'           => $schoolId,
                    'tahun_ajaran_id'     => $taId,
                    'kelas_id'            => $kelasId,
                    'siswa_id'            => $sid,
                    'tanggal'             => $tanggal,
                    'status'              => $st,
                    'jam_masuk'           => in_array($st, ['hadir', 'terlambat'], true) ? $jamNow : null,
                    'metode'              => 'manual',
                    'catatan'             => $note !== '' ? $note : null,
                    'recorded_by_user_id' => $actorUserId,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            }
            $saved++;
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return 0;
        }
        $db->transCommit();

        return $saved;
    }

    /**
     * Catat presensi siswa melalui scan QR Kartu Pelajar (atau NIS).
     *
     * @return array{ok:bool, message:string, duplicate?:bool, status?:string, jam_masuk?:string, siswa?:array<string, mixed>}
     */
    public static function recordQrCheckIn(
        BaseConnection $db,
        int $schoolId,
        int $taId,
        string $rawCode,
        string $tanggal,
        int $actorUserId,
        string $jamBatas = '07:15'
    ): array {
        $siswa = self::resolveQrStudent($db, $schoolId, $rawCode);
        if (! $siswa) {
            return ['ok' => false, 'message' => 'QR Code atau NIS siswa tidak ditemukan / tidak aktif di sekolah ini.'];
        }

        $siswaId = (int) $siswa['id'];
        $pk      = $taId > 0
            ? $db->table('penempatan_kelas pk')
                ->select('pk.kelas_id, k.nama_kelas')
                ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = pk.school_id', 'left')
                ->where('pk.school_id', $schoolId)
                ->where('pk.tahun_ajaran_id', $taId)
                ->where('pk.siswa_id', $siswaId)
                ->get()
                ->getRowArray()
            : null;
        $kelasId = $pk ? (int) $pk['kelas_id'] : null;

        $existing = $db->table('presensi_siswa')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->where('tanggal', $tanggal)
            ->get()
            ->getRowArray();

        if ($existing && in_array((string) $existing['status'], ['hadir', 'terlambat'], true)) {
            return [
                'ok'        => true,
                'duplicate' => true,
                'status'    => (string) $existing['status'],
                'jam_masuk' => (string) ($existing['jam_masuk'] ?? '-'),
                'siswa'     => [
                    'id'         => $siswaId,
                    'nis'        => (string) $siswa['nis'],
                    'nama'       => (string) $siswa['nama'],
                    'nama_kelas' => (string) ($pk['nama_kelas'] ?? '-'),
                ],
                'message'   => $siswa['nama'] . ' sudah tercatat ' . strtoupper((string) $existing['status']) . ' hari ini pukul ' . substr((string) ($existing['jam_masuk'] ?? ''), 0, 5) . '.',
            ];
        }

        $nowTime = date('H:i:s');
        $limit   = preg_match('/^\d{2}:\d{2}$/', $jamBatas) === 1 ? ($jamBatas . ':59') : '07:15:59';
        $status  = ($tanggal === date('Y-m-d') && $nowTime > $limit) ? 'terlambat' : 'hadir';
        $now     = date('Y-m-d H:i:s');

        if ($existing) {
            $db->table('presensi_siswa')->where('id', (int) $existing['id'])->update([
                'tahun_ajaran_id'     => $taId,
                'kelas_id'            => $kelasId,
                'status'              => $status,
                'jam_masuk'           => $nowTime,
                'metode'              => 'qr_scan',
                'recorded_by_user_id' => $actorUserId,
                'updated_at'          => $now,
            ]);
        } else {
            $db->table('presensi_siswa')->insert([
                'school_id'           => $schoolId,
                'tahun_ajaran_id'     => $taId,
                'kelas_id'            => $kelasId,
                'siswa_id'            => $siswaId,
                'tanggal'             => $tanggal,
                'status'              => $status,
                'jam_masuk'           => $nowTime,
                'metode'              => 'qr_scan',
                'recorded_by_user_id' => $actorUserId,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }

        return [
            'ok'        => true,
            'duplicate' => false,
            'status'    => $status,
            'jam_masuk' => substr($nowTime, 0, 5),
            'siswa'     => [
                'id'         => $siswaId,
                'nis'        => (string) $siswa['nis'],
                'nama'       => (string) $siswa['nama'],
                'nama_kelas' => (string) ($pk['nama_kelas'] ?? '-'),
            ],
            'message'   => $siswa['nama'] . ' (' . ($pk['nama_kelas'] ?? '-') . ') tercatat ' . strtoupper($status) . ' pukul ' . substr($nowTime, 0, 5) . '.',
        ];
    }

    /**
     * @return array{counts: array{hadir: int, terlambat: int, izin: int, sakit: int, alpa: int}, recent: list<array<string, mixed>>}
     */
    public static function getStudentAttendanceSummary(BaseConnection $db, int $schoolId, int $siswaId, int $limit = 15): array
    {
        $counts = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        if (! $db->tableExists('presensi_siswa') || $siswaId <= 0) {
            return ['counts' => $counts, 'recent' => []];
        }

        $grouped = $db->table('presensi_siswa')
            ->select('status, COUNT(*) AS cnt')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        foreach ($grouped as $g) {
            $st = (string) ($g['status'] ?? '');
            if (isset($counts[$st])) {
                $counts[$st] = (int) $g['cnt'];
            }
        }

        $recent = $db->table('presensi_siswa')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->orderBy('tanggal', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        return ['counts' => $counts, 'recent' => $recent];
    }

    /**
     * Rekap Matriks Presensi Bulanan 1 Kelas (hari 1..N + total H/T/I/S/A + % Hadir).
     *
     * @return array{
     *     month: string,
     *     month_label: string,
     *     days_in_month: int,
     *     kelas: array<string, mixed>|null,
     *     students: list<array<string, mixed>>,
     *     summary: array{hadir: int, terlambat: int, izin: int, sakit: int, alpa: int}
     * }
     */
    public static function getMonthlyClassMatrix(
        BaseConnection $db,
        int $schoolId,
        int $taId,
        int $kelasId,
        string $monthYm
    ): array {
        if (preg_match('/^\d{4}-\d{2}$/', $monthYm) !== 1) {
            $monthYm = date('Y-m');
        }
        $firstTs     = strtotime($monthYm . '-01');
        if ($firstTs === false) {
            $monthYm = date('Y-m');
            $firstTs = strtotime($monthYm . '-01');
        }
        $daysInMonth = (int) date('t', $firstTs);
        $startDate   = $monthYm . '-01';
        $endDate     = $monthYm . '-' . str_pad((string) $daysInMonth, 2, '0', STR_PAD_LEFT);

        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $mNum       = (int) date('n', $firstTs);
        $monthLabel = ($bulanIndo[$mNum] ?? date('F', $firstTs)) . ' ' . date('Y', $firstTs);

        $summary = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        if ($taId <= 0 || $kelasId <= 0) {
            return ['month' => $monthYm, 'month_label' => $monthLabel, 'days_in_month' => $daysInMonth, 'kelas' => null, 'students' => [], 'summary' => $summary];
        }

        $kelas = $db->table('kelas k')
            ->select('k.*, g.nama as wali_kelas')
            ->join('guru g', 'g.id = k.wali_kelas_guru_id AND g.school_id = k.school_id', 'left')
            ->where('k.id', $kelasId)
            ->where('k.school_id', $schoolId)
            ->get()
            ->getRowArray();

        $studentsRaw = $db->table('penempatan_kelas pk')
            ->select('s.id as siswa_id, s.nis, s.nama')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('pk.kelas_id', $kelasId)
            ->where('s.status', 'aktif')
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        $logMap = [];
        if ($studentsRaw !== [] && $db->tableExists('presensi_siswa')) {
            $siswaIds = array_map(static fn (array $r): int => (int) $r['siswa_id'], $studentsRaw);
            $logs     = $db->table('presensi_siswa')
                ->select('siswa_id, tanggal, status')
                ->where('school_id', $schoolId)
                ->whereIn('siswa_id', $siswaIds)
                ->where('tanggal >=', $startDate)
                ->where('tanggal <=', $endDate)
                ->get()
                ->getResultArray();

            foreach ($logs as $lg) {
                $dayNum = (int) substr((string) $lg['tanggal'], 8, 2);
                $logMap[(int) $lg['siswa_id']][$dayNum] = (string) $lg['status'];
            }
        }

        $codeMap  = ['hadir' => 'H', 'terlambat' => 'T', 'izin' => 'I', 'sakit' => 'S', 'alpa' => 'A'];
        $students = [];

        foreach ($studentsRaw as $sr) {
            $sid    = (int) $sr['siswa_id'];
            $days   = [];
            $counts = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $st = $logMap[$sid][$d] ?? '';
                $days[$d] = $codeMap[$st] ?? '-';
                if ($st !== '' && isset($counts[$st])) {
                    $counts[$st]++;
                    $summary[$st]++;
                }
            }

            $totalRecorded = $counts['hadir'] + $counts['terlambat'] + $counts['izin'] + $counts['sakit'] + $counts['alpa'];
            $pctHadir      = $totalRecorded > 0
                ? round((($counts['hadir'] + $counts['terlambat']) / $totalRecorded) * 100, 1)
                : null;

            $students[] = [
                'siswa_id' => $sid,
                'nis'      => $sr['nis'],
                'nama'     => $sr['nama'],
                'days'     => $days,
                'counts'   => $counts,
                'recorded' => $totalRecorded,
                'pct'      => $pctHadir,
            ];
        }

        return [
            'month'         => $monthYm,
            'month_label'   => $monthLabel,
            'days_in_month' => $daysInMonth,
            'kelas'         => $kelas,
            'students'      => $students,
            'summary'       => $summary,
        ];
    }

    public static function buildMonthlyMatrixCsv(array $matrix): string
    {
        $daysInMonth = (int) ($matrix['days_in_month'] ?? 30);
        $students    = $matrix['students'] ?? [];

        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return '';
        }
        fwrite($fh, "\xEF\xBB\xBF");

        $header = ['No', 'NIS', 'Nama Siswa'];
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $header[] = (string) $d;
        }
        array_push($header, 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', '% Hadir');
        fputcsv($fh, $header);

        foreach ($students as $i => $st) {
            $row = [$i + 1, (string) ($st['nis'] ?? ''), (string) ($st['nama'] ?? '')];
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $row[] = (string) ($st['days'][$d] ?? '-');
            }
            $c = $st['counts'];
            array_push($row, (int) $c['hadir'], (int) $c['terlambat'], (int) $c['izin'], (int) $c['sakit'], (int) $c['alpa']);
            $row[] = $st['pct'] !== null ? number_format((float) $st['pct'], 1, '.', '') . '%' : '-';
            fputcsv($fh, $row);
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }
}
