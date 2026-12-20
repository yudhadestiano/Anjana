<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Layanan Buku Saku Kesiswaan & BK: poin pelanggaran, poin prestasi,
 * status pembinaan, serta generator data Surat Panggilan Orang Tua PDF A4.
 */
class KesiswaanService
{
    public static function seedDefaultsIfEmpty(BaseConnection $db, int $schoolId): void
    {
        if ($schoolId <= 0 || ! $db->tableExists('kesiswaan_kategori')) {
            return;
        }

        $count = (int) $db->table('kesiswaan_kategori')->where('school_id', $schoolId)->countAllResults();
        if ($count > 0) {
            return;
        }

        $now  = date('Y-m-d H:i:s');
        $rows = [
            ['jenis' => 'pelanggaran', 'nama_kategori' => 'Terlambat Masuk Sekolah', 'poin' => 5],
            ['jenis' => 'pelanggaran', 'nama_kategori' => 'Atribut / Seragam Tidak Lengkap', 'poin' => 5],
            ['jenis' => 'pelanggaran', 'nama_kategori' => 'Tidak Mengerjakan Tugas / PR', 'poin' => 5],
            ['jenis' => 'pelanggaran', 'nama_kategori' => 'Membolos / Tanpa Keterangan', 'poin' => 15],
            ['jenis' => 'pelanggaran', 'nama_kategori' => 'Merusak Sarana Sekolah', 'poin' => 25],
            ['jenis' => 'pelanggaran', 'nama_kategori' => 'Perkelahian / Perundungan (Bullying)', 'poin' => 50],
            ['jenis' => 'prestasi', 'nama_kategori' => 'Juara Lomba Akademik / Olimpiade', 'poin' => 25],
            ['jenis' => 'prestasi', 'nama_kategori' => 'Juara Olahraga / Seni / Keagamaan', 'poin' => 20],
            ['jenis' => 'prestasi', 'nama_kategori' => 'Petugas Upacara / Pengurus OSIS Aktif', 'poin' => 10],
            ['jenis' => 'prestasi', 'nama_kategori' => 'Kehadiran Penuh Tanpa Terlambat 1 Bulan', 'poin' => 15],
        ];

        foreach ($rows as $r) {
            $db->table('kesiswaan_kategori')->insert([
                'school_id'     => $schoolId,
                'jenis'         => $r['jenis'],
                'nama_kategori' => $r['nama_kategori'],
                'poin'          => $r['poin'],
                'is_aktif'      => 1,
                'created_at'    => $now,
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function getCategories(BaseConnection $db, int $schoolId, ?string $jenis = null): array
    {
        if (! $db->tableExists('kesiswaan_kategori')) {
            return [];
        }

        self::seedDefaultsIfEmpty($db, $schoolId);

        $builder = $db->table('kesiswaan_kategori')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1);

        if ($jenis !== null && in_array($jenis, ['pelanggaran', 'prestasi'], true)) {
            $builder->where('jenis', $jenis);
        }

        return $builder->orderBy('jenis', 'ASC')->orderBy('poin', 'ASC')->get()->getResultArray();
    }

    /**
     * @return array<string, mixed>
     */
    public static function addCategory(BaseConnection $db, int $schoolId, string $jenis, string $nama, int $poin): array
    {
        if (! $db->tableExists('kesiswaan_kategori')) {
            return ['ok' => false, 'message' => 'Tabel kategori kesiswaan belum tersedia.'];
        }

        $jenis = $jenis === 'prestasi' ? 'prestasi' : 'pelanggaran';
        $nama  = mb_substr(trim($nama), 0, 140);
        if (mb_strlen($nama) < 3) {
            return ['ok' => false, 'message' => 'Nama kategori minimal 3 karakter.'];
        }
        $poin = max(1, min(200, $poin));

        $db->table('kesiswaan_kategori')->insert([
            'school_id'     => $schoolId,
            'jenis'         => $jenis,
            'nama_kategori' => $nama,
            'poin'          => $poin,
            'is_aktif'      => 1,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'message' => 'Kategori "' . $nama . '" (' . $poin . ' poin) berhasil ditambahkan.'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function recordEntry(
        BaseConnection $db,
        int $schoolId,
        int $taId,
        int $siswaId,
        ?int $kategoriId,
        string $jenis,
        string $judul,
        int $poin,
        string $tanggal,
        string $keterangan,
        string $tindakLanjut,
        int $actorUserId,
        string $actorName
    ): array {
        if (! $db->tableExists('kesiswaan_catatan')) {
            return ['ok' => false, 'message' => 'Tabel catatan kesiswaan belum tersedia.'];
        }

        $siswa = $db->table('siswa')
            ->where('id', $siswaId)
            ->where('school_id', $schoolId)
            ->where('status', 'aktif')
            ->get()
            ->getRowArray();
        if (! $siswa) {
            return ['ok' => false, 'message' => 'Siswa tidak ditemukan atau tidak aktif di sekolah ini.'];
        }

        $jenis = $jenis === 'prestasi' ? 'prestasi' : 'pelanggaran';
        if ($kategoriId !== null && $kategoriId > 0) {
            $kat = $db->table('kesiswaan_kategori')
                ->where('id', $kategoriId)
                ->where('school_id', $schoolId)
                ->get()
                ->getRowArray();
            if ($kat) {
                $jenis = (string) $kat['jenis'];
                if (trim($judul) === '') {
                    $judul = (string) $kat['nama_kategori'];
                }
                if ($poin <= 0) {
                    $poin = (int) $kat['poin'];
                }
            } else {
                $kategoriId = null;
            }
        } else {
            $kategoriId = null;
        }

        $judulClean = mb_substr(trim($judul), 0, 160);
        if (mb_strlen($judulClean) < 3) {
            return ['ok' => false, 'message' => 'Judul catatan pelanggaran / prestasi wajib diisi minimal 3 karakter.'];
        }
        $poin = max(1, min(200, $poin));

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) !== 1) {
            $tanggal = date('Y-m-d');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('kesiswaan_catatan')->insert([
            'school_id'            => $schoolId,
            'tahun_ajaran_id'      => $taId,
            'siswa_id'             => $siswaId,
            'kategori_id'          => $kategoriId,
            'jenis'                => $jenis,
            'judul'                => $judulClean,
            'poin'                 => $poin,
            'tanggal'              => $tanggal,
            'keterangan'           => trim($keterangan) !== '' ? trim($keterangan) : null,
            'tindak_lanjut'        => trim($tindakLanjut) !== '' ? mb_substr(trim($tindakLanjut), 0, 255) : null,
            'dicatat_oleh_user_id' => $actorUserId,
            'dicatat_oleh_nama'    => mb_substr(trim($actorName), 0, 120) ?: 'Petugas BK',
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $entryId = (int) $db->insertID();

        ActivityAuditService::log(
            $schoolId,
            'kesiswaan',
            'kesiswaan_catatan',
            $entryId,
            'record_' . $jenis,
            strtoupper($jenis) . ' siswa ' . ($siswa['nama'] ?? '') . ': ' . $judulClean . ' (' . $poin . ' poin)',
            null,
            ['siswa_id' => $siswaId, 'jenis' => $jenis, 'poin' => $poin],
            $actorUserId,
            (string) (session()->get('role') ?? 'admin'),
            $db
        );

        return ['ok' => true, 'entry_id' => $entryId, 'message' => 'Catatan ' . $jenis . ' (' . $poin . ' poin) berhasil disimpan.'];
    }

    public static function deleteEntry(BaseConnection $db, int $schoolId, int $catatanId): bool
    {
        if (! $db->tableExists('kesiswaan_catatan')) {
            return false;
        }

        $db->table('kesiswaan_catatan')
            ->where('id', $catatanId)
            ->where('school_id', $schoolId)
            ->delete();

        return $db->affectedRows() === 1;
    }

    /**
     * @return array{stage: string, badge: string}
     */
    public static function evaluateDisciplineStage(int $poinPelanggaran): array
    {
        return match (true) {
            $poinPelanggaran >= 100 => ['stage' => 'Panggilan Yayasan / Skorsing', 'badge' => 'badge-danger'],
            $poinPelanggaran >= 75  => ['stage' => 'Surat Peringatan 2 (SP-2)', 'badge' => 'badge-danger'],
            $poinPelanggaran >= 50  => ['stage' => 'Surat Peringatan 1 (SP-1)', 'badge' => 'badge-warning'],
            $poinPelanggaran >= 25  => ['stage' => 'Pembinaan Wali Kelas / BK', 'badge' => 'badge-warning'],
            default                 => ['stage' => 'Tertib / Aman', 'badge' => 'badge-success'],
        };
    }

    /**
     * Ringkasan poin BK untuk 1 siswa (ditampilkan di Portal Siswa, Portal Wali, & Surat A4).
     *
     * @return array<string, mixed>
     */
    public static function getStudentPointsSummary(BaseConnection $db, int $schoolId, int $siswaId, ?int $taId = null): array
    {
        $empty = [
            'poin_pelanggaran' => 0,
            'poin_prestasi'    => 0,
            'stage'            => 'Tertib / Aman',
            'badge'            => 'badge-success',
            'recent'           => [],
        ];
        if ($siswaId <= 0 || ! $db->tableExists('kesiswaan_catatan')) {
            return $empty;
        }

        $aggBuilder = $db->table('kesiswaan_catatan')
            ->select('jenis, SUM(poin) as total_poin')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->groupBy('jenis');
        if ($taId !== null && $taId > 0) {
            $aggBuilder->where('tahun_ajaran_id', $taId);
        }
        $agg = $aggBuilder->get()->getResultArray();

        $poinPelanggaran = 0;
        $poinPrestasi    = 0;
        foreach ($agg as $r) {
            if (($r['jenis'] ?? '') === 'prestasi') {
                $poinPrestasi = (int) $r['total_poin'];
            } else {
                $poinPelanggaran = (int) $r['total_poin'];
            }
        }

        $eval = self::evaluateDisciplineStage($poinPelanggaran);

        $recBuilder = $db->table('kesiswaan_catatan')
            ->where('school_id', $schoolId)
            ->where('siswa_id', $siswaId)
            ->orderBy('tanggal', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(10);
        if ($taId !== null && $taId > 0) {
            $recBuilder->where('tahun_ajaran_id', $taId);
        }

        return [
            'poin_pelanggaran' => $poinPelanggaran,
            'poin_prestasi'    => $poinPrestasi,
            'stage'            => $eval['stage'],
            'badge'            => $eval['badge'],
            'recent'           => $recBuilder->get()->getResultArray(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getDashboardData(BaseConnection $db, int $schoolId, int $taId, ?string $jenisFilter = null): array
    {
        if (! $db->tableExists('kesiswaan_catatan')) {
            return [
                'kpis'         => ['pelanggaran_bulan' => 0, 'prestasi_bulan' => 0, 'perlu_pembinaan' => 0, 'sp_siap_cetak' => 0],
                'studentBoard' => [],
                'records'      => [],
            ];
        }

        $startMonth = date('Y-m-01');
        $endMonth   = date('Y-m-t');

        $pelBulan = (int) $db->table('kesiswaan_catatan')
            ->where('school_id', $schoolId)
            ->where('jenis', 'pelanggaran')
            ->where('tanggal >=', $startMonth)
            ->where('tanggal <=', $endMonth)
            ->countAllResults();

        $presBulan = (int) $db->table('kesiswaan_catatan')
            ->where('school_id', $schoolId)
            ->where('jenis', 'prestasi')
            ->where('tanggal >=', $startMonth)
            ->where('tanggal <=', $endMonth)
            ->countAllResults();

        // Rekap poin per siswa aktif
        $boardSql = $db->table('kesiswaan_catatan c')
            ->select("c.siswa_id, s.nama, s.nis, s.nama_ortu, s.no_hp_ortu,
                SUM(CASE WHEN c.jenis = 'pelanggaran' THEN c.poin ELSE 0 END) as total_pelanggaran,
                SUM(CASE WHEN c.jenis = 'prestasi' THEN c.poin ELSE 0 END) as total_prestasi,
                COUNT(c.id) as jumlah_catatan", false)
            ->join('siswa s', 's.id = c.siswa_id AND s.school_id = c.school_id', 'inner')
            ->where('c.school_id', $schoolId);
        if ($taId > 0) {
            $boardSql->where('c.tahun_ajaran_id', $taId);
        }
        $studentBoard = $boardSql
            ->groupBy('c.siswa_id, s.nama, s.nis, s.nama_ortu, s.no_hp_ortu')
            ->orderBy('total_pelanggaran', 'DESC')
            ->orderBy('total_prestasi', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        $perluPembinaan = 0;
        $spSiapCetak    = 0;
        foreach ($studentBoard as &$row) {
            $pel  = (int) ($row['total_pelanggaran'] ?? 0);
            $eval = self::evaluateDisciplineStage($pel);
            $row['stage'] = $eval['stage'];
            $row['badge'] = $eval['badge'];
            if ($pel >= 25) {
                $perluPembinaan++;
            }
            if ($pel >= 50) {
                $spSiapCetak++;
            }
        }
        unset($row);

        $recBuilder = $db->table('kesiswaan_catatan c')
            ->select('c.*, s.nama as nama_siswa, s.nis')
            ->join('siswa s', 's.id = c.siswa_id AND s.school_id = c.school_id', 'inner')
            ->where('c.school_id', $schoolId);
        if ($taId > 0) {
            $recBuilder->where('c.tahun_ajaran_id', $taId);
        }
        if ($jenisFilter !== null && in_array($jenisFilter, ['pelanggaran', 'prestasi'], true)) {
            $recBuilder->where('c.jenis', $jenisFilter);
        }
        $records = $recBuilder
            ->orderBy('c.tanggal', 'DESC')
            ->orderBy('c.id', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();

        return [
            'kpis' => [
                'pelanggaran_bulan' => $pelBulan,
                'prestasi_bulan'    => $presBulan,
                'perlu_pembinaan'   => $perluPembinaan,
                'sp_siap_cetak'     => $spSiapCetak,
            ],
            'studentBoard' => $studentBoard,
            'records'      => $records,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function buildSuratPanggilanPayload(BaseConnection $db, int $schoolId, int $siswaId, int $taId): ?array
    {
        $siswa = $db->table('siswa')
            ->where('id', $siswaId)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();
        if (! $siswa) {
            return null;
        }

        $kelas = $taId > 0
            ? $db->table('penempatan_kelas pk')
                ->select('k.nama_kelas, g.nama as wali_kelas, g.nip as wali_nip, g.ttd_digital as wali_ttd')
                ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = pk.school_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id AND g.school_id = k.school_id', 'left')
                ->where('pk.school_id', $schoolId)
                ->where('pk.tahun_ajaran_id', $taId)
                ->where('pk.siswa_id', $siswaId)
                ->get()
                ->getRowArray()
            : null;

        $summary = self::getStudentPointsSummary($db, $schoolId, $siswaId, $taId > 0 ? $taId : null);
        $violations = array_values(array_filter(
            $summary['recent'] ?? [],
            static fn (array $r): bool => ($r['jenis'] ?? '') === 'pelanggaran'
        ));

        return [
            'siswa'      => $siswa,
            'kelas'      => $kelas,
            'summary'    => $summary,
            'violations' => $violations,
        ];
    }
}
