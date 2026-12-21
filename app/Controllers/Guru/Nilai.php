<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Libraries\GtmSpreadsheetReader;
use App\Libraries\PenilaianService;
use App\Libraries\SpreadsheetTemplateHelper;

class Nilai extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $tahunAjaranList = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['is_aktif'] === 1) {
                $tahunAktif = $ta;
                break;
            }
        }

        $selectedTa    = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));
        $selectedTaRow = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['id'] === $selectedTa) {
                $selectedTaRow = $ta;
                break;
            }
        }

        $pengajaranList     = [];
        $selectedPengajaran = null;
        $siswaNilai         = [];
        $effectiveConfig    = $svc->getSchoolDefaultConfig($schoolId);
        $waliKelasCount     = 0;

        if ($guru && $selectedTa > 0) {
            $waliKelasCount = (int) $db->table('kelas')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $selectedTa)
                ->where('wali_kelas_guru_id', (int) $guru['id'])
                ->countAllResults();

            $pengajaranList = $db->table('pengajaran p')
                ->select('p.*, k.nama_kelas, m.kode_mapel, m.nama_mapel, m.kkm')
                ->join('kelas k', 'k.id = p.kelas_id', 'inner')
                ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                ->where('p.school_id', $schoolId)
                ->where('p.guru_id', (int) $guru['id'])
                ->where('p.tahun_ajaran_id', $selectedTa)
                ->orderBy('k.nama_kelas', 'ASC')
                ->orderBy('m.nama_mapel', 'ASC')
                ->get()
                ->getResultArray();

            $reqPgId = (int) ($this->request->getGet('pengajaran_id') ?? 0);
            foreach ($pengajaranList as $pg) {
                if ((int) $pg['id'] === $reqPgId) {
                    $selectedPengajaran = $pg;
                    break;
                }
            }
            if (! $selectedPengajaran && $pengajaranList !== []) {
                $selectedPengajaran = $pengajaranList[0];
            }

            $selectedTaRow = null;
            foreach ($tahunAjaranList as $taRow) {
                if ((int) $taRow['id'] === $selectedTa) {
                    $selectedTaRow = $taRow;
                    break;
                }
            }
            $isTaActiveCheck = $selectedTaRow && (int) $selectedTaRow['is_aktif'] === 1;

            if ($selectedPengajaran) {
                $mapelId         = (int) $selectedPengajaran['mapel_id'];
                $kelasId         = (int) $selectedPengajaran['kelas_id'];
                $mapelKkm        = $selectedPengajaran['kkm'] !== null ? (int) $selectedPengajaran['kkm'] : null;
                $effectiveConfig = $svc->getEffectiveConfig($schoolId, $mapelId, null, $mapelKkm, $selectedTa);

                $rawQuery = $db->table('penempatan_kelas pk')
                    ->select(
                        's.id as siswa_id, s.nis, s.nama as nama_siswa, s.status as status_siswa, n.id as nilai_id, '
                        . 'n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_formatif, n.nilai_sumatif, n.nilai_proyek, '
                        . 'n.nilai_akhir, n.predikat, n.predikat_label, n.catatan, '
                        . 'n.deskripsi_keunggulan, n.deskripsi_peningkatan, n.is_lengkap, n.status_nilai'
                    )
                    ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
                    ->join(
                        'nilai_siswa n',
                        'n.siswa_id = s.id AND n.school_id = pk.school_id AND n.tahun_ajaran_id = ' . (int) $selectedTa . ' AND n.mapel_id = ' . (int) $mapelId,
                        'left'
                    )
                    ->where('pk.school_id', $schoolId)
                    ->where('pk.tahun_ajaran_id', $selectedTa)
                    ->where('pk.kelas_id', $kelasId);

                if ($isTaActiveCheck) {
                    $rawQuery->where('s.status', 'aktif');
                }

                $rawRows = $rawQuery
                    ->orderBy('s.nama', 'ASC')
                    ->get()
                    ->getResultArray();

                foreach ($rawRows as $r) {
                    $f = $r['nilai_formatif'] !== null ? (float) $r['nilai_formatif'] : ($r['nilai_tugas'] !== null ? (float) $r['nilai_tugas'] : null);
                    $s = $r['nilai_sumatif'] !== null ? (float) $r['nilai_sumatif'] : ($r['nilai_uas'] !== null ? (float) $r['nilai_uas'] : ($r['nilai_uts'] !== null ? (float) $r['nilai_uts'] : null));
                    $p = $r['nilai_proyek'] !== null ? (float) $r['nilai_proyek'] : null;

                    $calc                        = $svc->calculateFinalScore($f, $s, $p, $effectiveConfig);
                    $r['nilai_formatif']         = $f;
                    $r['nilai_sumatif']          = $s;
                    $r['nilai_proyek']           = $p;
                    $r['missing_components']     = $calc['missing_components'];
                    $r['status_kelengkapan']     = $calc['status_kelengkapan'];
                    $r['predikat_label_efektif'] = $r['predikat_label'] ?: $calc['predikat_label'];
                    $siswaNilai[]                = $r;
                }
            }
        }

        $periodStatus = $selectedTa > 0
            ? $svc->getPeriodStatus($schoolId, $selectedTa)
            : ['status' => 'draft', 'is_locked' => false, 'locked_at' => null, 'locked_by_name' => null, 'catatan_kunci' => null];

        $isTaActive = $selectedTaRow && (int) $selectedTaRow['is_aktif'] === 1;
        $isReadOnly = ! $isTaActive || $periodStatus['is_locked'];

        return view('guru/nilai/index', [
            'title'                => 'Input Nilai Siswa',
            'activeMenu'           => 'nilai',
            'guru'                 => $guru,
            'tahunAjaranList'      => $tahunAjaranList,
            'selectedTa'           => $selectedTa,
            'selectedTaRow'        => $selectedTaRow,
            'pengajaranList'       => $pengajaranList,
            'selectedPengajaran'   => $selectedPengajaran,
            'siswaNilai'           => $siswaNilai,
            'effectiveConfig'      => $effectiveConfig,
            'periodStatus'         => $periodStatus,
            'isTaActive'           => $isTaActive,
            'isReadOnly'           => $isReadOnly,
            'waliKelasCount'       => $waliKelasCount,
            'descriptionTemplates' => $svc->getDescriptionTemplates(),
        ]);
    }

    public function simpan()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru         = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $pengajaranId = (int) $this->request->getPost('pengajaran_id');

        $pengajaran = $db->table('pengajaran p')
            ->select('p.*, ta.is_aktif as ta_aktif, m.kkm')
            ->join('tahun_ajaran ta', 'ta.id = p.tahun_ajaran_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
            ->where('p.id', $pengajaranId)
            ->where('p.school_id', $schoolId)
            ->get()
            ->getRowArray();

        // Anti-IDOR: pastikan guru hanya bisa menyimpan nilai untuk pengajaran miliknya sendiri di tenantnya
        if (! $guru || ! $pengajaran || (int) $pengajaran['guru_id'] !== (int) $guru['id']) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        if ((int) $pengajaran['ta_aktif'] !== 1) {
            return redirect()->back()->with('error', 'Tahun ajaran ini sudah nonaktif (arsip). Nilai tidak dapat diubah.');
        }

        $taId = (int) $pengajaran['tahun_ajaran_id'];
        if ($svc->getPeriodStatus($schoolId, $taId)['is_locked']) {
            return redirect()->back()->with('error', 'Periode penilaian sudah berstatus Final/Terkunci oleh Admin. Hubungi Admin untuk membuka kunci bila perlu revisi.');
        }

        $nilaiInput = $this->request->getPost('nilai');
        if (! is_array($nilaiInput) || $nilaiInput === []) {
            return redirect()->back()->with('error', 'Tidak ada data nilai yang dikirim.');
        }

        $kelasId = (int) $pengajaran['kelas_id'];
        $mapelId = (int) $pengajaran['mapel_id'];
        $guruId  = (int) $guru['id'];
        $backUrl = site_url('guru/nilai?tahun_ajaran_id=' . $taId . '&pengajaran_id=' . $pengajaranId);

        $cfg = $svc->getEffectiveConfig($schoolId, $mapelId, null, $pengajaran['kkm'] !== null ? (int) $pengajaran['kkm'] : null, $taId);

        $validRows = $db->table('penempatan_kelas')
            ->select('siswa_id')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('kelas_id', $kelasId)
            ->get()
            ->getResultArray();

        $allowedSiswa = [];
        foreach ($validRows as $vr) {
            $allowedSiswa[(int) $vr['siswa_id']] = true;
        }

        $now        = date('Y-m-d H:i:s');
        $db->transBegin();
        $savedCount      = 0;
        $incompleteCount = 0;

        foreach ($nilaiInput as $rawSiswaId => $comp) {
            $siswaId = (int) $rawSiswaId;
            if (! isset($allowedSiswa[$siswaId]) || ! is_array($comp)) {
                continue;
            }

            $norm = $svc->normalizeIncomingComponents($comp, true);
            if (
                $norm['formatif'] === false
                || $norm['sumatif'] === false
                || $norm['proyek'] === false
                || $norm['tugas'] === false
                || $norm['uts'] === false
                || $norm['uas'] === false
            ) {
                $db->transRollback();

                return redirect()->to($backUrl)->with('error', 'Semua input nilai harus berupa angka antara 0 sampai 100.');
            }

            $calc = $svc->calculateFinalScore($norm['formatif'], $norm['sumatif'], $norm['proyek'], $cfg);
            if (! $calc['is_lengkap'] && $calc['status_kelengkapan'] !== 'kosong') {
                $incompleteCount++;
            }

            $keunggulan  = trim((string) ($comp['deskripsi_keunggulan'] ?? ''));
            $peningkatan = trim((string) ($comp['deskripsi_peningkatan'] ?? ''));
            $catatan     = $svc->buildCombinedCatatan($keunggulan, $peningkatan, (string) ($comp['catatan'] ?? ''));

            $rowData = [
                'school_id'               => $schoolId,
                'tahun_ajaran_id'         => $taId,
                'kelas_id'                => $kelasId,
                'mapel_id'                => $mapelId,
                'siswa_id'                => $siswaId,
                'guru_id'                 => $guruId,
                'nilai_tugas'             => $norm['tugas'],
                'nilai_uts'               => $norm['uts'],
                'nilai_uas'               => $norm['uas'],
                'nilai_formatif'          => $norm['formatif'],
                'nilai_sumatif'           => $norm['sumatif'],
                'nilai_proyek'            => $norm['proyek'],
                'nilai_akhir'             => $calc['nilai_akhir'],
                'predikat'                => $calc['predikat'],
                'predikat_label'          => $calc['predikat_label'],
                'snapshot_kkm'            => (int) $cfg['kkm'],
                'snapshot_bobot_formatif' => (int) $cfg['bobot_formatif'],
                'snapshot_bobot_sumatif'  => (int) $cfg['bobot_sumatif'],
                'snapshot_bobot_proyek'   => (int) $cfg['bobot_proyek'],
                'snapshot_gaya_predikat'  => (string) $cfg['gaya_predikat'],
                'updated_by_user_id'      => $userId,
                'catatan'                 => $catatan,
                'deskripsi_keunggulan'    => $keunggulan !== '' ? $keunggulan : null,
                'deskripsi_peningkatan'   => $peningkatan !== '' ? $peningkatan : null,
                'is_lengkap'              => $calc['is_lengkap'] ? 1 : 0,
                'status_nilai'            => 'draft',
                'updated_at'              => $now,
            ];

            $existing = $db->table('nilai_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('mapel_id', $mapelId)
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();

            if ($existing) {
                $db->table('nilai_siswa')
                    ->where('id', (int) $existing['id'])
                    ->where('school_id', $schoolId)
                    ->update($rowData);
                \App\Libraries\ActivityAuditService::log(
                    $schoolId,
                    'akademik',
                    'nilai_siswa',
                    (int) $existing['id'],
                    'update_nilai',
                    'Guru perbarui nilai siswa #' . $siswaId . ' mapel #' . $mapelId,
                    ['nilai_akhir' => $existing['nilai_akhir'], 'predikat' => $existing['predikat']],
                    ['nilai_akhir' => $calc['nilai_akhir'], 'predikat' => $calc['predikat']],
                    $userId,
                    'guru',
                    $db
                );
            } else {
                $rowData['created_at'] = $now;
                $db->table('nilai_siswa')->insert($rowData);
            }

            $savedCount++;
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to($backUrl)->with('error', 'Gagal menyimpan nilai siswa.');
        }

        $db->transCommit();
        $extraNote = $incompleteCount > 0 ? " ({$incompleteCount} siswa komponennya belum lengkap dan ditandai Sebagian)." : '';

        return redirect()->to($backUrl)->with('success', "Berhasil menyimpan nilai untuk {$savedCount} siswa." . $extraNote);
    }

    public function downloadTemplate()
    {
        $db           = \Config\Database::connect();
        $userId       = (int) session()->get('user_id');
        $schoolId     = $this->currentSchoolId();
        $pengajaranId = (int) ($this->request->getGet('pengajaran_id') ?? 0);
        $format       = strtolower((string) ($this->request->getGet('format') ?? 'xlsx'));

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $pg   = $db->table('pengajaran p')
            ->select('p.*, k.nama_kelas, m.kode_mapel, m.nama_mapel')
            ->join('kelas k', 'k.id = p.kelas_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
            ->where('p.id', $pengajaranId)
            ->where('p.school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $guru || ! $pg || (int) $pg['guru_id'] !== (int) $guru['id']) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        $rows = $db->table('penempatan_kelas pk')
            ->select('s.nis, s.nama as nama_siswa, n.nilai_formatif, n.nilai_sumatif, n.nilai_proyek, n.deskripsi_keunggulan, n.deskripsi_peningkatan')
            ->join('siswa s', 's.id = pk.siswa_id', 'inner')
            ->join(
                'nilai_siswa n',
                'n.siswa_id = s.id AND n.school_id = pk.school_id AND n.tahun_ajaran_id = ' . (int) $pg['tahun_ajaran_id'] . ' AND n.mapel_id = ' . (int) $pg['mapel_id'],
                'left'
            )
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', (int) $pg['tahun_ajaran_id'])
            ->where('pk.kelas_id', (int) $pg['kelas_id'])
            ->where('s.school_id', $schoolId)
            ->where('s.status', 'aktif')
            ->orderBy('s.nama', 'ASC')
            ->get()
            ->getResultArray();

        $matrix = [
            ['nis', 'nama_siswa', 'formatif', 'sumatif', 'proyek', 'deskripsi_keunggulan', 'deskripsi_peningkatan'],
        ];
        foreach ($rows as $r) {
            $matrix[] = [
                (string) $r['nis'],
                (string) $r['nama_siswa'],
                $r['nilai_formatif'] !== null ? (string) $r['nilai_formatif'] : '',
                $r['nilai_sumatif'] !== null ? (string) $r['nilai_sumatif'] : '',
                $r['nilai_proyek'] !== null ? (string) $r['nilai_proyek'] : '',
                (string) ($r['deskripsi_keunggulan'] ?? ''),
                (string) ($r['deskripsi_peningkatan'] ?? ''),
            ];
        }

        $safeSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $pg['nama_kelas'] . '_' . $pg['kode_mapel']);

        if ($format === 'csv') {
            $content = SpreadsheetTemplateHelper::buildCsvFromMatrix($matrix);

            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=utf-8')
                ->setHeader('Content-Disposition', 'attachment; filename="template_nilai_' . $safeSlug . '.csv"')
                ->setBody($content);
        }

        $content = SpreadsheetTemplateHelper::buildXlsxFromMatrix($matrix, 'Nilai_' . substr($safeSlug, 0, 20));

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="template_nilai_' . $safeSlug . '.xlsx"')
            ->setBody($content);
    }

    public function importScores()
    {
        $db           = \Config\Database::connect();
        $svc          = new PenilaianService($db);
        $userId       = (int) session()->get('user_id');
        $schoolId     = $this->currentSchoolId();
        $pengajaranId = (int) $this->request->getPost('pengajaran_id');

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $pg   = $db->table('pengajaran p')
            ->select('p.*, ta.is_aktif as ta_aktif, m.kkm')
            ->join('tahun_ajaran ta', 'ta.id = p.tahun_ajaran_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
            ->where('p.id', $pengajaranId)
            ->where('p.school_id', $schoolId)
            ->get()
            ->getRowArray();

        if (! $guru || ! $pg || (int) $pg['guru_id'] !== (int) $guru['id']) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        $taId    = (int) $pg['tahun_ajaran_id'];
        $kelasId = (int) $pg['kelas_id'];
        $mapelId = (int) $pg['mapel_id'];
        $backUrl = site_url('guru/nilai?tahun_ajaran_id=' . $taId . '&pengajaran_id=' . $pengajaranId);

        if ((int) $pg['ta_aktif'] !== 1) {
            return redirect()->to($backUrl)->with('error', 'Tahun ajaran ini sudah arsip. Impor dibatalkan.');
        }
        if ($svc->getPeriodStatus($schoolId, $taId)['is_locked']) {
            return redirect()->to($backUrl)->with('error', 'Periode penilaian sudah terkunci (Final).');
        }

        $file = $this->request->getFile('file_nilai');
        if (! $file || ! $file->isValid()) {
            return redirect()->to($backUrl)->with('error', 'Pilih file .xlsx, .xls, atau .csv yang valid terlebih dahulu.');
        }

        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return redirect()->to($backUrl)->with('error', 'Format file harus .xlsx, .xls, atau .csv.');
        }

        try {
            $parsed = GtmSpreadsheetReader::readAssoc($file->getTempName(), $ext, 500);
        } catch (\Throwable $e) {
            log_message('error', '[Guru\\Nilai::importScores] Gagal baca file: ' . $e->getMessage());

            return redirect()->to($backUrl)->with('error', 'Gagal membaca file nilai. Pastikan format .xlsx/.xls/.csv valid dan tidak rusak.');
        }

        $headers = $parsed['headers'] ?? [];
        $rows    = $parsed['rows'] ?? [];
        if ($rows === []) {
            return redirect()->to($backUrl)->with('error', 'File spreadsheet tidak berisi baris data.');
        }

        $importCols = ['nis', 'formatif', 'sumatif', 'proyek', 'deskripsi_keunggulan', 'deskripsi_peningkatan', 'catatan'];
        $importSyns = [
            'nis'                   => ['nis', 'nomorinduk', 'nomor_induk', 'no_induk'],
            'formatif'              => ['formatif', 'nilai_formatif', 'tugas', 'nilai_tugas'],
            'sumatif'               => ['sumatif', 'nilai_sumatif', 'uas', 'nilai_uas', 'uts', 'nilai_uts'],
            'proyek'                => ['proyek', 'nilai_proyek', 'praktik', 'nilai_praktik', 'project'],
            'deskripsi_keunggulan'  => ['deskripsi_keunggulan', 'keunggulan', 'capaian_unggul', 'catatan_keunggulan'],
            'deskripsi_peningkatan' => ['deskripsi_peningkatan', 'peningkatan', 'area_peningkatan', 'perlu_ditingkatkan'],
            'catatan'               => ['catatan', 'catatan_guru'],
        ];
        $detected = SpreadsheetTemplateHelper::detectColumnMapping(
            $importCols,
            $importSyns,
            $headers,
            [],
            static fn (): bool => false,
            'nis'
        );
        $mapping = $detected['mapping'];

        if (empty($mapping['nis'])) {
            return redirect()->to($backUrl)->with('error', 'Kolom wajib "nis" tidak ditemukan pada file unggahan. Gunakan template Excel/CSV yang tersedia.');
        }

        $classStudents = $db->table('penempatan_kelas pk')
            ->select('s.id, s.nis')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $schoolId)
            ->where('pk.tahun_ajaran_id', $taId)
            ->where('pk.kelas_id', $kelasId)
            ->where('s.status', 'aktif')
            ->get()
            ->getResultArray();

        $nisToSiswaId = [];
        foreach ($classStudents as $cs) {
            $nisToSiswaId[trim((string) $cs['nis'])] = (int) $cs['id'];
        }

        $cfg         = $svc->getEffectiveConfig($schoolId, $mapelId, null, $pg['kkm'] !== null ? (int) $pg['kkm'] : null, $taId);
        $now         = date('Y-m-d H:i:s');
        $imported    = 0;
        $skipped     = 0;
        $incomplete  = 0;

        $db->transBegin();
        foreach ($rows as $row) {
            $nisVal = trim((string) ($row[$mapping['nis']] ?? ''));
            if ($nisVal === '' || ! isset($nisToSiswaId[$nisVal])) {
                $skipped++;
                continue;
            }
            $siswaId = $nisToSiswaId[$nisVal];

            $compInput = [
                'formatif' => isset($mapping['formatif']) ? ($row[$mapping['formatif']] ?? null) : null,
                'sumatif'  => isset($mapping['sumatif']) ? ($row[$mapping['sumatif']] ?? null) : null,
                'proyek'   => isset($mapping['proyek']) ? ($row[$mapping['proyek']] ?? null) : null,
            ];
            $norm = $svc->normalizeIncomingComponents($compInput, false);
            if ($norm['formatif'] === false || $norm['sumatif'] === false || $norm['proyek'] === false) {
                $skipped++;
                continue;
            }

            $calc = $svc->calculateFinalScore($norm['formatif'], $norm['sumatif'], $norm['proyek'], $cfg);
            if (! $calc['is_lengkap'] && $calc['status_kelengkapan'] !== 'kosong') {
                $incomplete++;
            }

            $keunggulan  = isset($mapping['deskripsi_keunggulan']) ? trim((string) ($row[$mapping['deskripsi_keunggulan']] ?? '')) : '';
            $peningkatan = isset($mapping['deskripsi_peningkatan']) ? trim((string) ($row[$mapping['deskripsi_peningkatan']] ?? '')) : '';
            $manualCat   = isset($mapping['catatan']) ? trim((string) ($row[$mapping['catatan']] ?? '')) : '';
            $catatan     = $svc->buildCombinedCatatan($keunggulan, $peningkatan, $manualCat);

            $dataRow = [
                'school_id'               => $schoolId,
                'tahun_ajaran_id'         => $taId,
                'kelas_id'                => $kelasId,
                'mapel_id'                => $mapelId,
                'siswa_id'                => $siswaId,
                'guru_id'                 => (int) $guru['id'],
                'nilai_tugas'             => $norm['tugas'],
                'nilai_uts'               => $norm['uts'],
                'nilai_uas'               => $norm['uas'],
                'nilai_formatif'          => $norm['formatif'],
                'nilai_sumatif'           => $norm['sumatif'],
                'nilai_proyek'            => $norm['proyek'],
                'nilai_akhir'             => $calc['nilai_akhir'],
                'predikat'                => $calc['predikat'],
                'predikat_label'          => $calc['predikat_label'],
                'snapshot_kkm'            => (int) $cfg['kkm'],
                'snapshot_bobot_formatif' => (int) $cfg['bobot_formatif'],
                'snapshot_bobot_sumatif'  => (int) $cfg['bobot_sumatif'],
                'snapshot_bobot_proyek'   => (int) $cfg['bobot_proyek'],
                'snapshot_gaya_predikat'  => (string) $cfg['gaya_predikat'],
                'updated_by_user_id'      => $userId,
                'catatan'                 => $catatan,
                'deskripsi_keunggulan'    => $keunggulan !== '' ? $keunggulan : null,
                'deskripsi_peningkatan'   => $peningkatan !== '' ? $peningkatan : null,
                'is_lengkap'              => $calc['is_lengkap'] ? 1 : 0,
                'status_nilai'            => 'draft',
                'updated_at'              => $now,
            ];

            $existing = $db->table('nilai_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('mapel_id', $mapelId)
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();

            if ($existing) {
                $db->table('nilai_siswa')->where('id', (int) $existing['id'])->where('school_id', $schoolId)->update($dataRow);
            } else {
                $dataRow['created_at'] = $now;
                $db->table('nilai_siswa')->insert($dataRow);
            }
            $imported++;
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to($backUrl)->with('error', 'Terjadi kesalahan saat menyimpan impor nilai.');
        }
        $db->transCommit();

        return redirect()->to($backUrl)->with(
            'success',
            "Impor selesai: {$imported} baris diperbarui, {$skipped} baris dilewati (NIS tidak cocok di kelas/nilai tidak valid)"
            . ($incomplete > 0 ? ", {$incomplete} baris belum lengkap komponennya." : '.')
        );
    }

    public function waliKelas()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $tahunAjaranList = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['is_aktif'] === 1) {
                $tahunAktif = $ta;
                break;
            }
        }
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));

        $taRow = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['id'] === $selectedTa) {
                $taRow = $ta;
                break;
            }
        }

        $kelasList = [];
        if ($guru && $selectedTa > 0) {
            $kelasList = $db->table('kelas')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $selectedTa)
                ->where('wali_kelas_guru_id', (int) $guru['id'])
                ->orderBy('nama_kelas', 'ASC')
                ->get()
                ->getResultArray();
        }

        $selectedKelasId = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $siswaList       = [];
        $recapMap        = [];

        // Pastikan kelas terpilih benar milik wali kelas tersebut
        $validSelected = false;
        foreach ($kelasList as $k) {
            if ((int) $k['id'] === $selectedKelasId) {
                $validSelected = true;
                break;
            }
        }
        if (! $validSelected) {
            $selectedKelasId = (int) ($kelasList[0]['id'] ?? 0);
        }

        if ($selectedKelasId > 0) {
            $siswaList = $db->table('penempatan_kelas pk')
                ->select('s.id as siswa_id, s.nis, s.nama as nama_siswa')
                ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
                ->where('pk.school_id', $schoolId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->where('pk.kelas_id', $selectedKelasId)
                ->where('s.status', 'aktif')
                ->orderBy('s.nama', 'ASC')
                ->get()
                ->getResultArray();

            $siswaIds = array_map(static fn ($r) => (int) $r['siswa_id'], $siswaList);
            $recapMap = $svc->getKelasPeriodeRecaps($schoolId, $selectedTa, $siswaIds);
        }

        $periodStatus = $selectedTa > 0
            ? $svc->getPeriodStatus($schoolId, $selectedTa)
            : ['status' => 'draft', 'is_locked' => false, 'locked_at' => null, 'locked_by_name' => null, 'catatan_kunci' => null];
        $isReadOnly   = ! $taRow || (int) $taRow['is_aktif'] !== 1 || $periodStatus['is_locked'];

        return view('guru/nilai/wali_kelas', [
            'title'           => 'Rekap Wali Kelas: Sikap, Absensi & Ekstrakurikuler',
            'activeMenu'      => 'nilai',
            'guru'            => $guru,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'kelasList'       => $kelasList,
            'selectedKelasId' => $selectedKelasId,
            'siswaList'       => $siswaList,
            'recapMap'        => $recapMap,
            'periodStatus'    => $periodStatus,
            'isReadOnly'      => $isReadOnly,
            'saveActionUrl'   => site_url('guru/nilai/wali-kelas/simpan'),
            'filterActionUrl' => site_url('guru/nilai/wali-kelas'),
            'backUrl'         => site_url('guru/nilai?tahun_ajaran_id=' . $selectedTa),
        ]);
    }

    public function saveWaliKelas()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru    = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $taId    = (int) ($this->request->getPost('tahun_ajaran_id') ?? 0);
        $kelasId = (int) ($this->request->getPost('kelas_id') ?? 0);
        $backUrl = site_url('guru/nilai/wali-kelas?tahun_ajaran_id=' . $taId . '&kelas_id=' . $kelasId);

        $kelasOwned = $guru ? $db->table('kelas')
            ->where('id', $kelasId)
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('wali_kelas_guru_id', (int) $guru['id'])
            ->get()
            ->getRowArray() : null;

        if (! $kelasOwned) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        $taRow = $db->table('tahun_ajaran')->where('id', $taId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $taRow || (int) $taRow['is_aktif'] !== 1) {
            return redirect()->to($backUrl)->with('error', 'Tahun ajaran tidak aktif (arsip).');
        }
        if ($svc->getPeriodStatus($schoolId, $taId)['is_locked']) {
            return redirect()->to($backUrl)->with('error', 'Periode penilaian sudah berstatus Final/Terkunci.');
        }

        $recapInput = $this->request->getPost('recap');
        if (! is_array($recapInput) || $recapInput === []) {
            return redirect()->to($backUrl)->with('error', 'Tidak ada data rekap yang dikirim.');
        }

        $validRows = $db->table('penempatan_kelas')
            ->select('siswa_id')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('kelas_id', $kelasId)
            ->get()
            ->getResultArray();
        $allowedSiswa = [];
        foreach ($validRows as $vr) {
            $allowedSiswa[(int) $vr['siswa_id']] = true;
        }

        $saved = 0;
        foreach ($recapInput as $rawSiswaId => $payload) {
            $siswaId = (int) $rawSiswaId;
            if (! isset($allowedSiswa[$siswaId]) || ! is_array($payload)) {
                continue;
            }
            $res = $svc->saveSiswaPeriodeRecap($schoolId, $taId, $siswaId, $kelasId, $payload, $userId);
            if ($res['ok']) {
                $saved++;
            }
        }

        return redirect()->to($backUrl)->with('success', "Berhasil menyimpan rekap wali kelas untuk {$saved} siswa.");
    }

    public function cetakSiswa(int $siswaId)
    {
        $ctx = $this->authorizeRaporAccess($siswaId);
        if (isset($ctx['error_response'])) {
            return $ctx['error_response'];
        }
        if (isset($ctx['redirect'])) {
            return $ctx['redirect'];
        }

        $guru       = $ctx['guru'];
        $rapor      = $ctx['rapor'];
        $selectedTa = (int) ($rapor['tahun_ajaran']['id'] ?? $ctx['selectedTa']);
        $kelasAktif = $rapor['kelas'];

        $tanggalRaw   = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $tanggalCetak = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) ? $tanggalRaw : date('Y-m-d');

        // Penandatangan rapor SELALU Wali Kelas resmi (bukan guru mapel yang mengklik tombol cetak)
        $hasWali = $kelasAktif && ! empty($kelasAktif['wali_guru_id']);
        $signer  = $hasWali ? [
            'id'          => (int) $kelasAktif['wali_guru_id'],
            'nama'        => (string) ($kelasAktif['wali_kelas'] ?? '-'),
            'nip'         => (string) ($kelasAktif['wali_nip'] ?? '-'),
            'ttd_digital' => $kelasAktif['wali_ttd'] ?? null,
            'updated_at'  => $kelasAktif['wali_updated_at'] ?? null,
        ] : [
            'id'          => (int) $guru['id'],
            'nama'        => (string) $guru['nama'],
            'nip'         => (string) ($guru['nip'] ?? '-'),
            'ttd_digital' => $guru['ttd_digital'] ?? null,
            'updated_at'  => $guru['updated_at'] ?? null,
        ];
        $jabatanSigner = $hasWali
            ? 'Wali Kelas ' . ($kelasAktif['nama_kelas'] ?? '')
            : 'Wali Kelas / Penerbit (' . ($kelasAktif['nama_kelas'] ?? '') . ')';

        return view('rapor/cetak', [
            'rapor'         => $rapor,
            'siswa'         => $rapor['siswa'],
            'kelasAktif'    => $kelasAktif,
            'tahunCetak'    => $rapor['tahun_ajaran'],
            'selectedTa'    => $selectedTa,
            'nilaiList'     => $rapor['nilai_mapel'],
            'tanggalCetak'  => $tanggalCetak,
            'signer'        => $signer,
            'jabatanSigner' => trim($jabatanSigner),
            'backUrl'       => site_url('guru/nilai?tahun_ajaran_id=' . $selectedTa),
        ]);
    }

    private function authorizeRaporAccess(int $siswaId): array
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return ['redirect' => redirect()->to(site_url('guru/nilai'))->with('error', 'Profil guru tidak ditemukan.')];
        }

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));

        $rapor = $svc->buildRaporPayload($schoolId, $siswaId, $selectedTa);
        if (! $rapor) {
            return ['redirect' => redirect()->to(site_url('guru/nilai'))->with('error', 'Data siswa tidak ditemukan.')];
        }

        $effectiveTa = (int) ($rapor['tahun_ajaran']['id'] ?? $selectedTa);
        $kelasAktif  = $rapor['kelas'];
        $authorized  = false;

        if ($kelasAktif) {
            $guruId  = (int) $guru['id'];
            $kelasId = (int) $kelasAktif['kelas_id'];
            if ((int) ($kelasAktif['wali_guru_id'] ?? 0) === $guruId) {
                $authorized = true;
            } else {
                $teachesClass = $db->table('pengajaran')
                    ->where('school_id', $schoolId)
                    ->where('tahun_ajaran_id', $effectiveTa)
                    ->where('kelas_id', $kelasId)
                    ->where('guru_id', $guruId)
                    ->countAllResults();
                $authorized = $teachesClass > 0;
            }
        }

        if (! $authorized) {
            return [
                'error_response' => $this->response->setStatusCode(403)->setBody('Anda tidak berhak menerbitkan rekap nilai siswa ini.'),
            ];
        }

        return [
            'guru'       => $guru,
            'rapor'      => $rapor,
            'selectedTa' => $effectiveTa,
        ];
    }

    public function leger()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/nilai'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $tahunAjaranList = $db->table('tahun_ajaran')->where('school_id', $schoolId)->orderBy('is_aktif', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        $tahunAktif      = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['is_aktif'] === 1) {
                $tahunAktif = $ta;
                break;
            }
        }
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));

        $kelasList = $selectedTa > 0
            ? $db->table('kelas')->where('school_id', $schoolId)->where('tahun_ajaran_id', $selectedTa)->where('wali_kelas_guru_id', (int) $guru['id'])->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];

        if ($kelasList === []) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        $reqKelasId      = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $selectedKelasId = 0;
        foreach ($kelasList as $kl) {
            if ((int) $kl['id'] === $reqKelasId) {
                $selectedKelasId = (int) $kl['id'];
                break;
            }
        }
        if ($selectedKelasId <= 0) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        $ledger = $svc->getClassLedger($schoolId, $selectedTa, $selectedKelasId);

        return view('nilai/leger', [
            'title'           => 'Leger Nilai Wali Kelas',
            'activeMenu'      => 'nilai',
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'kelasList'       => $kelasList,
            'selectedKelasId' => $selectedKelasId,
            'ledger'          => $ledger,
            'baseUrl'         => site_url('guru/nilai/leger'),
            'exportUrl'       => site_url('guru/nilai/leger/export'),
            'cetakKelasUrl'   => site_url('guru/nilai/cetak-kelas'),
            'backUrl'         => site_url('guru/nilai?tahun_ajaran_id=' . $selectedTa),
        ]);
    }

    public function exportLegerCsv()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru       = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? 0);
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);

        $kelasOwned = $guru ? $db->table('kelas')->where('id', $kelasId)->where('school_id', $schoolId)->where('tahun_ajaran_id', $selectedTa)->where('wali_kelas_guru_id', (int) $guru['id'])->get()->getRowArray() : null;
        if (! $kelasOwned) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        $ledger    = $svc->getClassLedger($schoolId, $selectedTa, $kelasId);
        $safeKelas = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $kelasOwned['nama_kelas']);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="leger_nilai_' . $safeKelas . '.csv"')
            ->setBody($svc->buildLedgerCsv($ledger));
    }

    public function cetakKelas()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru       = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? 0);
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);

        $kelas = $guru ? $db->table('kelas')->where('id', $kelasId)->where('school_id', $schoolId)->where('tahun_ajaran_id', $selectedTa)->where('wali_kelas_guru_id', (int) $guru['id'])->get()->getRowArray() : null;
        if (! $kelas) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        $tanggalRaw   = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $tanggalCetak = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1 ? $tanggalRaw : date('Y-m-d');

        return view('rapor/cetak_kelas', [
            'kelas'           => $kelas,
            'selectedTa'      => $selectedTa,
            'selectedKelasId' => $kelasId,
            'tanggalCetak'    => $tanggalCetak,
            'periodStatus'    => $svc->getPeriodStatus($schoolId, $selectedTa),
            'raporItems'      => $svc->buildBatchRaporPayloads($schoolId, $selectedTa, $kelasId),
            'backUrl'         => site_url('guru/nilai/leger?tahun_ajaran_id=' . $selectedTa . '&kelas_id=' . $kelasId),
        ]);
    }
}
