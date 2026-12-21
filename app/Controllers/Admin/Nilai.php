<?php

namespace App\Controllers\Admin;

use App\Libraries\PenilaianService;

class Nilai extends BaseAdminController
{
    public function index()
    {
        $svc = new PenilaianService($this->db);

        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif  = $this->getActiveTahunAjaran();
        $selectedTa  = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));
        $isSelectedTaAktif = ($tahunAktif && (int) $tahunAktif['id'] === $selectedTa);
        $kelasId     = (int) ($this->request->getGet('kelas_id') ?? 0);
        $q           = trim((string) ($this->request->getGet('q') ?? ''));
        $page        = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit       = 20;
        $offset      = ($page - 1) * $limit;

        $builder = $this->db->table('siswa s')
            ->select(
                's.id as siswa_id, s.nis, s.nama as nama_siswa, s.status as status_siswa, s.updated_at, k.nama_kelas, '
                . 'COUNT(n.id) as jumlah_mapel, '
                . 'SUM(CASE WHEN n.id IS NOT NULL AND n.is_lengkap = 0 THEN 1 ELSE 0 END) as jumlah_belum_lengkap, '
                . 'AVG(n.nilai_akhir) as rata_rata, MAX(n.nilai_akhir) as nilai_tertinggi'
            )
            ->join(
                'penempatan_kelas pk',
                'pk.siswa_id = s.id AND pk.school_id = s.school_id' . ($selectedTa > 0 ? ' AND pk.tahun_ajaran_id = ' . (int) $selectedTa : ''),
                'left'
            )
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->join(
                'nilai_siswa n',
                'n.siswa_id = s.id AND n.school_id = s.school_id' . ($selectedTa > 0 ? ' AND n.tahun_ajaran_id = ' . (int) $selectedTa : ''),
                'left'
            )
            ->where('s.school_id', $this->schoolId);

        if ($isSelectedTaAktif) {
            $builder->where('s.status', 'aktif');
        } else {
            $builder->groupStart()
                ->where('s.status', 'aktif')
                ->orWhere('pk.id IS NOT NULL', null, false)
                ->orWhere('n.id IS NOT NULL', null, false)
                ->groupEnd();
        }
        $builder->groupBy('s.id, s.nis, s.nama, s.status, s.updated_at, k.nama_kelas');

        if ($kelasId > 0) {
            $builder->where('pk.kelas_id', $kelasId);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('s.nis', $q)
                ->orLike('s.nama', $q)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('k.nama_kelas', 'ASC')
            ->orderBy('s.nama', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $kelasBuilder = $this->db->table('kelas')->where('school_id', $this->schoolId)->orderBy('nama_kelas', 'ASC');
        if ($selectedTa > 0) {
            $kelasBuilder->where('tahun_ajaran_id', $selectedTa);
        }
        $kelasList = $kelasBuilder->get()->getResultArray();

        $mapelList = $this->db->table('mata_pelajaran')
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama_mapel', 'ASC')
            ->get()
            ->getResultArray();

        $allConfigs   = $svc->getAllConfigsIndexed($this->schoolId);
        $schoolConfig = $svc->getSchoolDefaultConfig($this->schoolId);
        $periodStatus = $selectedTa > 0
            ? $svc->getPeriodStatus($this->schoolId, $selectedTa)
            : ['status' => 'draft', 'is_locked' => false, 'locked_at' => null, 'locked_by_name' => null, 'catatan_kunci' => null];

        $incompleteTotal = 0;
        if ($selectedTa > 0) {
            $incompleteTotal = (int) $this->db->table('nilai_siswa')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $selectedTa)
                ->where('is_lengkap', 0)
                ->countAllResults();
        }

        $totalPages = max(1, (int) ceil($total / $limit));

        return view('admin/nilai/index', [
            'title'           => 'Penilaian Siswa & Pengaturan Rapor',
            'activeMenu'      => 'nilai',
            'items'           => $items,
            'tahunAjaranList' => $tahunAjaranList,
            'kelasList'       => $kelasList,
            'mapelList'       => $mapelList,
            'selectedTa'      => $selectedTa,
            'kelasId'         => $kelasId,
            'q'               => $q,
            'page'            => $page,
            'totalPages'      => $totalPages,
            'total'           => $total,
            'schoolConfig'    => $schoolConfig,
            'allConfigs'      => $allConfigs,
            'periodStatus'    => $periodStatus,
            'incompleteTotal' => $incompleteTotal,
            'roundingModes'   => PenilaianService::ROUNDING_MODES,
            'predicateStyles' => PenilaianService::PREDICATE_STYLES,
        ]);
    }

    public function saveConfig()
    {
        $svc        = new PenilaianService($this->db);
        $action     = (string) ($this->request->getPost('action') ?? 'save');
        $selectedTa = (int) ($this->request->getPost('tahun_ajaran_id') ?? 0);
        $mapelId    = (int) ($this->request->getPost('mapel_id') ?? 0);
        $backUrl    = site_url('admin/nilai' . ($selectedTa > 0 ? '?tahun_ajaran_id=' . $selectedTa : ''));

        if ($selectedTa > 0 && $svc->getPeriodStatus($this->schoolId, $selectedTa)['is_locked']) {
            return redirect()->to($backUrl)->with('error', 'Periode penilaian sedang terkunci (Final). Buka kunci periode dahulu sebelum mengubah bobot/KKTP.');
        }

        if ($action === 'reset_mapel' && $mapelId > 0) {
            $svc->deleteMapelOverride($this->schoolId, $mapelId);

            return redirect()->to($backUrl)->with('success', 'Override bobot mata pelajaran dihapus. Kembali mengikuti standar sekolah.');
        }

        $fRaw = trim((string) ($this->request->getPost('bobot_formatif') ?? '40'));
        $sRaw = trim((string) ($this->request->getPost('bobot_sumatif') ?? '40'));
        $pRaw = trim((string) ($this->request->getPost('bobot_proyek') ?? '20'));
        $kRaw = trim((string) ($this->request->getPost('kkm') ?? '75'));
        if (! ctype_digit($fRaw) || ! ctype_digit($sRaw) || ! ctype_digit($pRaw) || ! ctype_digit($kRaw)) {
            return redirect()->to($backUrl)->with('error', 'Bobot komponen dan nilai KKTP wajib berupa angka bulat.');
        }

        $bobotFormatif = (int) $fRaw;
        $bobotSumatif  = (int) $sRaw;
        $bobotProyek   = (int) $pRaw;
        $kkm           = (int) $kRaw;
        $pembulatan    = (string) ($this->request->getPost('pembulatan') ?? 'bulat');
        $gayaPredikat  = (string) ($this->request->getPost('gaya_predikat') ?? 'keduanya');

        $res = $svc->saveConfig(
            $this->schoolId,
            $mapelId > 0 ? $mapelId : null,
            $bobotFormatif,
            $bobotSumatif,
            $bobotProyek,
            $kkm,
            $pembulatan,
            $gayaPredikat,
            $selectedTa > 0 ? $selectedTa : null
        );

        if (! $res['ok']) {
            return redirect()->to($backUrl)->with('error', $res['error'] ?? 'Gagal menyimpan konfigurasi bobot.');
        }

        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'akademik',
            'penilaian_konfigurasi',
            $mapelId > 0 ? $mapelId : $selectedTa,
            'save_config',
            'Ubah bobot/KKTP penilaian (TA #' . $selectedTa . ', F=' . $bobotFormatif . ' S=' . $bobotSumatif . ' P=' . $bobotProyek . ' KKM=' . $kkm . ')',
            null,
            ['kkm' => $kkm, 'formatif' => $bobotFormatif, 'sumatif' => $bobotSumatif, 'proyek' => $bobotProyek],
            null,
            null,
            $this->db
        );

        $scopeText = $mapelId > 0 ? 'mata pelajaran terpilih' : 'standar default sekolah';

        return redirect()->to($backUrl)->with('success', 'Konfigurasi bobot penilaian & KKTP (' . $scopeText . ') berhasil disimpan.');
    }

    public function updatePeriodStatus()
    {
        $svc             = new PenilaianService($this->db);
        $taId            = (int) ($this->request->getPost('tahun_ajaran_id') ?? 0);
        $targetStatus    = (string) ($this->request->getPost('status') ?? 'draft');
        $catatan         = trim((string) ($this->request->getPost('catatan_kunci') ?? ''));
        $allowIncomplete = $this->request->getPost('allow_incomplete') === '1';
        $backUrl         = site_url('admin/nilai?tahun_ajaran_id=' . $taId);

        if ($taId <= 0) {
            return redirect()->to(site_url('admin/nilai'))->with('error', 'Pilih tahun ajaran terlebih dahulu.');
        }

        $res = $svc->setPeriodStatus(
            $this->schoolId,
            $taId,
            $targetStatus,
            (int) session()->get('user_id'),
            $catatan !== '' ? $catatan : null,
            $allowIncomplete
        );

        if (! $res['ok']) {
            return redirect()->to($backUrl)->with('error', $res['error'] ?? 'Gagal mengubah status periode.');
        }

        $msg = $targetStatus === 'final'
            ? 'Periode penilaian berhasil difinalisasi & dikunci. Guru tidak dapat mengubah nilai sampai kunci dibuka oleh Admin.'
            : 'Kunci periode dibuka kembali ke status Draft. Guru dapat memperbarui nilai.';

        return redirect()->to($backUrl)->with('success', $msg);
    }

    public function updateKkm()
    {
        $svc        = new PenilaianService($this->db);
        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getPost('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        if ($selectedTa > 0 && $svc->getPeriodStatus($this->schoolId, $selectedTa)['is_locked']) {
            return redirect()->back()->with('error', 'Periode penilaian aktif sudah terkunci (Final). Tidak dapat mengubah master KKM.');
        }

        $kkmMap    = $this->request->getPost('kkm');
        $kkmMassal = trim((string) ($this->request->getPost('kkm_massal') ?? ''));

        if ($kkmMassal !== '') {
            if (! ctype_digit($kkmMassal) || (int) $kkmMassal < 0 || (int) $kkmMassal > 100) {
                return redirect()->back()->with('error', 'Nilai KKM standar massal harus berupa angka 0–100.');
            }
            $this->db->table('mata_pelajaran')
                ->where('school_id', $this->schoolId)
                ->update(['kkm' => (int) $kkmMassal]);

            return redirect()->to(site_url('admin/nilai'))->with('success', 'Master KKM seluruh mata pelajaran berhasil diset ke ' . (int) $kkmMassal . '.');
        }

        if (! is_array($kkmMap) || $kkmMap === []) {
            return redirect()->back()->with('error', 'Tidak ada data KKM yang dikirim.');
        }

        $this->db->transBegin();
        foreach ($kkmMap as $mapelId => $val) {
            $id  = (int) $mapelId;
            $str = trim((string) $val);
            if ($id <= 0 || ! ctype_digit($str) || (int) $str < 0 || (int) $str > 100) {
                $this->db->transRollback();

                return redirect()->back()->with('error', 'Setiap nilai KKM mata pelajaran wajib berupa angka bulat 0–100.');
            }
            $this->db->table('mata_pelajaran')
                ->where('id', $id)
                ->where('school_id', $this->schoolId)
                ->update(['kkm' => (int) $str]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Gagal menyimpan master KKM mata pelajaran.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/nilai'))->with('success', 'Master KKM standar nilai berhasil diperbarui.');
    }

    public function sikapAbsensi()
    {
        $svc = new PenilaianService($this->db);

        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));

        $kelasList = $this->db->table('kelas')
            ->where('school_id', $this->schoolId)
            ->where('tahun_ajaran_id', $selectedTa)
            ->orderBy('nama_kelas', 'ASC')
            ->get()
            ->getResultArray();

        $selectedKelasId = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $siswaList       = [];
        $recapMap        = [];

        if ($selectedTa > 0 && $selectedKelasId > 0) {
            $siswaList = $this->db->table('penempatan_kelas pk')
                ->select('s.id as siswa_id, s.nis, s.nama as nama_siswa')
                ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
                ->where('pk.school_id', $this->schoolId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->where('pk.kelas_id', $selectedKelasId)
                ->where('s.status', 'aktif')
                ->orderBy('s.nama', 'ASC')
                ->get()
                ->getResultArray();

            $siswaIds = array_map(static fn ($r) => (int) $r['siswa_id'], $siswaList);
            $recapMap = $svc->getKelasPeriodeRecaps($this->schoolId, $selectedTa, $siswaIds);
        }

        $taRow        = $selectedTa > 0 ? $this->findOwned('tahun_ajaran', $selectedTa) : null;
        $periodStatus = $svc->getPeriodStatus($this->schoolId, $selectedTa);
        $isReadOnly   = ! $taRow || (int) $taRow['is_aktif'] !== 1 || $periodStatus['is_locked'];

        return view('admin/nilai/sikap_absensi', [
            'title'           => 'Rekap Sikap, Kehadiran & Ekstrakurikuler',
            'activeMenu'      => 'nilai',
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'kelasList'       => $kelasList,
            'selectedKelasId' => $selectedKelasId,
            'siswaList'       => $siswaList,
            'recapMap'        => $recapMap,
            'periodStatus'    => $periodStatus,
            'isReadOnly'      => $isReadOnly,
            'saveActionUrl'   => site_url('admin/nilai/sikap-absensi/simpan'),
            'filterActionUrl' => site_url('admin/nilai/sikap-absensi'),
            'backUrl'         => site_url('admin/nilai?tahun_ajaran_id=' . $selectedTa),
        ]);
    }

    public function saveSikapAbsensi()
    {
        $svc     = new PenilaianService($this->db);
        $taId    = (int) ($this->request->getPost('tahun_ajaran_id') ?? 0);
        $kelasId = (int) ($this->request->getPost('kelas_id') ?? 0);
        $backUrl = site_url('admin/nilai/sikap-absensi?tahun_ajaran_id=' . $taId . '&kelas_id=' . $kelasId);

        $taRow = $this->findOwned('tahun_ajaran', $taId);
        if (! $taRow || (int) $taRow['is_aktif'] !== 1) {
            return redirect()->to($backUrl)->with('error', 'Tahun ajaran ini bersifat arsip (tidak aktif).');
        }

        if ($svc->getPeriodStatus($this->schoolId, $taId)['is_locked']) {
            return redirect()->to($backUrl)->with('error', 'Periode penilaian sudah berstatus Final/Terkunci. Buka kunci terlebih dahulu jika ingin mengubah.');
        }

        $recapInput = $this->request->getPost('recap');
        if (! is_array($recapInput) || $recapInput === []) {
            return redirect()->to($backUrl)->with('error', 'Tidak ada data rekap yang dikirim.');
        }

        $validRows = $this->db->table('penempatan_kelas')
            ->select('siswa_id')
            ->where('school_id', $this->schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('kelas_id', $kelasId)
            ->get()
            ->getResultArray();
        $allowedSiswa = [];
        foreach ($validRows as $vr) {
            $allowedSiswa[(int) $vr['siswa_id']] = true;
        }

        $saved  = 0;
        $userId = (int) session()->get('user_id');

        foreach ($recapInput as $rawSiswaId => $payload) {
            $siswaId = (int) $rawSiswaId;
            if (! isset($allowedSiswa[$siswaId]) || ! is_array($payload)) {
                continue;
            }
            $res = $svc->saveSiswaPeriodeRecap($this->schoolId, $taId, $siswaId, $kelasId, $payload, $userId);
            if ($res['ok']) {
                $saved++;
            }
        }

        return redirect()->to($backUrl)->with('success', "Berhasil menyimpan rekap kehadiran, sikap, & ekstrakurikuler untuk {$saved} siswa.");
    }

    public function detail(int $siswaId)
    {
        $siswa = $this->findOwned('siswa', $siswaId);
        if (! $siswa) {
            return redirect()->to(site_url('admin/nilai'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $svc = new PenilaianService($this->db);

        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));

        $kelasAktif = null;
        if ($selectedTa > 0) {
            $kelasAktif = $this->db->table('penempatan_kelas pk')
                ->select('pk.kelas_id, k.nama_kelas, g.id as wali_guru_id, g.nama as wali_kelas, g.nip as wali_nip, g.ttd_digital as wali_ttd')
                ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
                ->where('pk.school_id', $this->schoolId)
                ->where('pk.siswa_id', $siswaId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->get()
                ->getRowArray();
        }

        $nilaiBuilder = $this->db->table('nilai_siswa n')
            ->select('n.*, m.kode_mapel, m.nama_mapel, m.kkm, g.nama as nama_guru, ta.nama as ta_nama, ta.semester as ta_semester')
            ->join('mata_pelajaran m', 'm.id = n.mapel_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = n.tahun_ajaran_id', 'inner')
            ->join('guru g', 'g.id = n.guru_id', 'left')
            ->where('n.school_id', $this->schoolId)
            ->where('n.siswa_id', $siswaId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('m.nama_mapel', 'ASC');

        if ($selectedTa > 0) {
            $nilaiBuilder->where('n.tahun_ajaran_id', $selectedTa);
        }

        $rawNilai   = $nilaiBuilder->get()->getResultArray();
        $allConfigs = $svc->getAllConfigsIndexed($this->schoolId);
        $nilaiList  = [];

        foreach ($rawNilai as $row) {
            $cfg = $svc->getEffectiveConfig($this->schoolId, (int) $row['mapel_id'], $allConfigs, $row['kkm'] !== null ? (int) $row['kkm'] : null);
            $f   = $row['nilai_formatif'] !== null ? (float) $row['nilai_formatif'] : ($row['nilai_tugas'] !== null ? (float) $row['nilai_tugas'] : null);
            $s   = $row['nilai_sumatif'] !== null ? (float) $row['nilai_sumatif'] : ($row['nilai_uas'] !== null ? (float) $row['nilai_uas'] : ($row['nilai_uts'] !== null ? (float) $row['nilai_uts'] : null));
            $p   = $row['nilai_proyek'] !== null ? (float) $row['nilai_proyek'] : null;

            $calc                        = $svc->calculateFinalScore($f, $s, $p, $cfg);
            $row['missing_components']   = $calc['missing_components'];
            $row['is_lengkap']           = $calc['is_lengkap'] ? 1 : 0;
            if ($row['nilai_akhir'] !== null) {
                $dynPred               = $svc->determinePredicate((float) $row['nilai_akhir'], (int) $cfg['kkm']);
                $row['predikat']       = $dynPred['huruf'];
                $row['predikat_label'] = $dynPred['label'];
            }
            $nilaiList[] = $row;
        }

        $nilaiAkhirs = [];
        foreach ($nilaiList as $row) {
            if ($row['nilai_akhir'] !== null) {
                $nilaiAkhirs[] = (float) $row['nilai_akhir'];
            }
        }
        $jumlahMapel = count($nilaiAkhirs);
        $rataRata    = $jumlahMapel > 0 ? round(array_sum($nilaiAkhirs) / $jumlahMapel, 2) : null;
        $tertinggi   = $jumlahMapel > 0 ? max($nilaiAkhirs) : null;

        $recap        = $selectedTa > 0 ? $svc->getSiswaPeriodeRecap($this->schoolId, $siswaId, $selectedTa) : null;
        $periodStatus = $selectedTa > 0 ? $svc->getPeriodStatus($this->schoolId, $selectedTa) : ['status' => 'draft', 'is_locked' => false];

        return view('admin/nilai/detail', [
            'title'           => 'Detail Nilai — ' . $siswa['nama'],
            'activeMenu'      => 'nilai',
            'siswa'           => $siswa,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'kelasAktif'      => $kelasAktif,
            'nilaiList'       => $nilaiList,
            'jumlahMapel'     => $jumlahMapel,
            'rataRata'        => $rataRata,
            'tertinggi'       => $tertinggi,
            'recap'           => $recap,
            'periodStatus'    => $periodStatus,
        ]);
    }

    public function saveSiswaRecap(int $siswaId)
    {
        $siswa = $this->findOwned('siswa', $siswaId);
        if (! $siswa) {
            return redirect()->to(site_url('admin/nilai'))->with('error', 'Siswa tidak ditemukan.');
        }

        $svc     = new PenilaianService($this->db);
        $taId    = (int) ($this->request->getPost('tahun_ajaran_id') ?? 0);
        $kelasId = (int) ($this->request->getPost('kelas_id') ?? 0) ?: null;
        $backUrl = site_url('admin/nilai/siswa/' . $siswaId . '?tahun_ajaran_id=' . $taId);

        if ($taId <= 0) {
            return redirect()->to($backUrl)->with('error', 'Pilih tahun ajaran terlebih dahulu untuk menyimpan rekap.');
        }
        $taRow = $this->findOwned('tahun_ajaran', $taId);
        if (! $taRow || (int) ($taRow['is_aktif'] ?? 0) !== 1) {
            return redirect()->to($backUrl)->with('error', 'Hanya tahun ajaran aktif yang dapat diubah rekapnya.');
        }
        if ($svc->getPeriodStatus($this->schoolId, $taId)['is_locked']) {
            return redirect()->to($backUrl)->with('error', 'Periode penilaian sedang terkunci (Final). Buka kunci periode dahulu jika ingin mengedit.');
        }

        $payload = [
            'sakit'              => $this->request->getPost('sakit'),
            'izin'               => $this->request->getPost('izin'),
            'tanpa_keterangan'   => $this->request->getPost('tanpa_keterangan'),
            'sikap_spiritual'    => $this->request->getPost('sikap_spiritual'),
            'sikap_sosial'       => $this->request->getPost('sikap_sosial'),
            'catatan_sikap'      => $this->request->getPost('catatan_sikap'),
            'kokurikuler'        => $this->request->getPost('kokurikuler'),
            'catatan_wali_kelas' => $this->request->getPost('catatan_wali_kelas'),
            'keputusan_periode'  => $this->request->getPost('keputusan_periode'),
            'tanggapan_ortu'     => $this->request->getPost('tanggapan_ortu'),
            'ekstrakurikuler'    => $this->request->getPost('ekstrakurikuler') ?? [],
        ];

        $res = $svc->saveSiswaPeriodeRecap($this->schoolId, $taId, $siswaId, $kelasId, $payload, (int) session()->get('user_id'));
        if (! $res['ok']) {
            return redirect()->to($backUrl)->with('error', $res['error'] ?? 'Gagal menyimpan rekap.');
        }

        return redirect()->to($backUrl)->with('success', 'Rekap kehadiran, sikap, ekstrakurikuler & catatan wali kelas berhasil diperbarui.');
    }

    public function cetak(int $siswaId)
    {
        $siswa = $this->findOwned('siswa', $siswaId);
        if (! $siswa) {
            return redirect()->to(site_url('admin/nilai'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $svc        = new PenilaianService($this->db);
        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));

        $rapor = $svc->buildRaporPayload($this->schoolId, $siswaId, $selectedTa);
        if (! $rapor) {
            return redirect()->to(site_url('admin/nilai'))->with('error', 'Data rapor siswa tidak tersedia.');
        }

        $effectiveTa = (int) ($rapor['tahun_ajaran']['id'] ?? $selectedTa);
        $tanggalRaw  = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $tanggalCetak = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) ? $tanggalRaw : date('Y-m-d');

        $kelasAktif = $rapor['kelas'];
        $signer     = [
            'id'          => $kelasAktif['wali_guru_id'] ?? null,
            'nama'        => $kelasAktif['wali_kelas'] ?? '-',
            'nip'         => $kelasAktif['wali_nip'] ?? '-',
            'ttd_digital' => $kelasAktif['wali_ttd'] ?? null,
            'updated_at'  => $kelasAktif['wali_updated_at'] ?? null,
        ];

        $jabatanSigner = 'Wali Kelas ' . ($kelasAktif['nama_kelas'] ?? '');

        return view('rapor/cetak', [
            'rapor'         => $rapor,
            'siswa'         => $rapor['siswa'],
            'kelasAktif'    => $kelasAktif,
            'tahunCetak'    => $rapor['tahun_ajaran'],
            'selectedTa'    => $effectiveTa,
            'nilaiList'     => $rapor['nilai_mapel'],
            'tanggalCetak'  => $tanggalCetak,
            'signer'        => $signer,
            'jabatanSigner' => trim($jabatanSigner),
            'backUrl'       => site_url('admin/nilai/siswa/' . $siswaId . '?tahun_ajaran_id=' . $effectiveTa),
        ]);
    }

    public function leger()
    {
        $svc             = new PenilaianService($this->db);
        $tahunAjaranList = $this->db->table('tahun_ajaran')->where('school_id', $this->schoolId)->orderBy('is_aktif', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        $tahunAktif      = $this->getActiveTahunAjaran();
        $selectedTa      = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));

        $kelasList = $selectedTa > 0
            ? $this->db->table('kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $selectedTa)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];

        $selectedKelasId = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $ledger          = $svc->getClassLedger($this->schoolId, $selectedTa, $selectedKelasId);

        return view('nilai/leger', [
            'title'           => 'Leger Nilai Kelas',
            'activeMenu'      => 'nilai',
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'kelasList'       => $kelasList,
            'selectedKelasId' => $selectedKelasId,
            'ledger'          => $ledger,
            'baseUrl'         => site_url('admin/nilai/leger'),
            'exportUrl'       => site_url('admin/nilai/leger/export'),
            'cetakKelasUrl'   => site_url('admin/nilai/cetak-kelas'),
            'backUrl'         => site_url('admin/nilai?tahun_ajaran_id=' . $selectedTa),
        ]);
    }

    public function exportLegerCsv()
    {
        $svc        = new PenilaianService($this->db);
        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);

        $ledger = $svc->getClassLedger($this->schoolId, $selectedTa, $kelasId);
        if (! $ledger['kelas']) {
            return redirect()->to(site_url('admin/nilai/leger'))->with('error', 'Data kelas tidak ditemukan.');
        }

        $safeKelas = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $ledger['kelas']['nama_kelas']);
        $csv       = $svc->buildLedgerCsv($ledger);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="leger_nilai_' . $safeKelas . '.csv"')
            ->setBody($csv);
    }

    public function cetakKelas()
    {
        $svc        = new PenilaianService($this->db);
        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);

        $kelas = $this->db->table('kelas')->where('id', $kelasId)->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $selectedTa)->get()->getRowArray();
        if (! $kelas) {
            return redirect()->to(site_url('admin/nilai/leger?tahun_ajaran_id=' . $selectedTa))->with('error', 'Kelas tidak ditemukan.');
        }

        $tanggalRaw   = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $tanggalCetak = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1 ? $tanggalRaw : date('Y-m-d');

        return view('rapor/cetak_kelas', [
            'kelas'           => $kelas,
            'selectedTa'      => $selectedTa,
            'selectedKelasId' => $kelasId,
            'tanggalCetak'    => $tanggalCetak,
            'periodStatus'    => $svc->getPeriodStatus($this->schoolId, $selectedTa),
            'raporItems'      => $svc->buildBatchRaporPayloads($this->schoolId, $selectedTa, $kelasId),
            'backUrl'         => site_url('admin/nilai/leger?tahun_ajaran_id=' . $selectedTa . '&kelas_id=' . $kelasId),
        ]);
    }
}
