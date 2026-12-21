<?php

namespace App\Controllers\Admin;

use App\Libraries\StudentAttendanceService;
use App\Libraries\StudentLeaveService;

class PresensiSiswa extends BaseAdminController
{
    public function index()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $kelasList = $taId > 0
            ? $this->db->table('kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];

        $selectedKelasId = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $tanggalRaw      = trim((string) ($this->request->getGet('tanggal') ?? date('Y-m-d')));
        $tanggal         = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1 ? $tanggalRaw : date('Y-m-d');

        $data = StudentAttendanceService::getClassAttendanceViewData($this->db, $this->schoolId, $taId, $selectedKelasId, $tanggal);

        return view('admin/presensi_siswa/index', [
            'title'           => 'Presensi Harian & Scan QR Siswa',
            'activeMenu'      => 'presensi-siswa',
            'tahunAktif'      => $tahunAktif,
            'kelasList'       => $kelasList,
            'selectedKelasId' => $selectedKelasId,
            'tanggal'         => $tanggal,
            'students'        => $data['students'],
            'counts'          => $data['counts'],
            'filterUrl'       => site_url('admin/presensi-siswa'),
            'saveUrl'           => site_url('admin/presensi-siswa/simpan'),
            'scanUrl'           => site_url('admin/presensi-siswa/scan'),
            'kartuUrl'          => site_url('admin/presensi-siswa/kartu?kelas_id=' . $selectedKelasId),
            'kartuUjianUrl'     => site_url('admin/presensi-siswa/kartu-ujian?kelas_id=' . $selectedKelasId),
            'rekapUrl'          => site_url('admin/presensi-siswa/rekap-bulanan?kelas_id=' . $selectedKelasId . '&bulan=' . substr($tanggal, 0, 7)),
            'izinQueue'         => StudentLeaveService::getPendingAndRecentForSchool($this->db, $this->schoolId, 25),
            'izinReviewBaseUrl' => site_url('admin/presensi-siswa/izin'),
        ]);
    }

    public function reviewLeave(int $izinId)
    {
        $decision = (string) ($this->request->getPost('decision') ?? '');
        $note     = trim((string) ($this->request->getPost('catatan_reviewer') ?? ''));
        $res      = StudentLeaveService::reviewLeave($this->db, $this->schoolId, $izinId, $decision, (int) session()->get('user_id'), $note);

        return redirect()->to(site_url('admin/presensi-siswa'))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function simpan()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $kelasId    = (int) ($this->request->getPost('kelas_id') ?? 0);
        $tanggal    = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $statuses   = (array) ($this->request->getPost('status') ?? []);
        $notes      = (array) ($this->request->getPost('catatan') ?? []);

        $saved = StudentAttendanceService::saveClassAttendance(
            $this->db,
            $this->schoolId,
            $taId,
            $kelasId,
            $tanggal,
            $statuses,
            $notes,
            (int) session()->get('user_id')
        );

        return redirect()->to(site_url('admin/presensi-siswa?kelas_id=' . $kelasId . '&tanggal=' . urlencode($tanggal)))
            ->with($saved > 0 ? 'success' : 'error', $saved > 0 ? "{$saved} presensi siswa berhasil disimpan." : 'Tidak ada data presensi valid untuk disimpan.');
    }

    public function scan()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $rawCode    = trim((string) ($this->request->getPost('code') ?? ''));
        $tanggalRaw = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $tanggal    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1 ? $tanggalRaw : date('Y-m-d');
        $profil     = profil_sekolah();
        $jamMasuk   = (string) ($profil['jam_masuk_guru'] ?? '07:15');

        $res              = StudentAttendanceService::recordQrCheckIn($this->db, $this->schoolId, $taId, $rawCode, $tanggal, (int) session()->get('user_id'), $jamMasuk);
        $res['csrf_hash'] = csrf_hash();

        return $this->response->setJSON($res);
    }

    public function kartu()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $kelasList  = $taId > 0
            ? $this->db->table('kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];
        $kelasId = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));

        $students = [];
        $kelasRow = null;
        if ($taId > 0 && $kelasId > 0) {
            $kelasRow = $this->db->table('kelas')->where('school_id', $this->schoolId)->where('id', $kelasId)->get()->getRowArray();
            $students = $this->db->table('penempatan_kelas pk')
                ->select('s.id as siswa_id, s.nis, s.nisn, s.nama, s.jenis_kelamin')
                ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
                ->where('pk.school_id', $this->schoolId)
                ->where('pk.tahun_ajaran_id', $taId)
                ->where('pk.kelas_id', $kelasId)
                ->where('s.status', 'aktif')
                ->orderBy('s.nama', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($students as &$st) {
                $st['qr_token'] = StudentAttendanceService::makeQrToken($this->schoolId, (int) $st['siswa_id']);
            }
            unset($st);
        }

        return view('admin/presensi_siswa/kartu', [
            'title'      => 'Cetak Kartu Pelajar Ber-QR Code',
            'activeMenu' => 'presensi-siswa',
            'profil'     => profil_sekolah(),
            'tahunAktif' => $tahunAktif,
            'kelasList'  => $kelasList,
            'kelasRow'   => $kelasRow,
            'kelasId'    => $kelasId,
            'students'   => $students,
        ]);
    }

    public function rekapBulanan()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $kelasList  = $taId > 0
            ? $this->db->table('kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];
        $selectedKelasId = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $bulanRaw        = trim((string) ($this->request->getGet('bulan') ?? date('Y-m')));
        $bulan           = preg_match('/^\d{4}-\d{2}$/', $bulanRaw) === 1 ? $bulanRaw : date('Y-m');

        $matrix = StudentAttendanceService::getMonthlyClassMatrix($this->db, $this->schoolId, $taId, $selectedKelasId, $bulan);

        return view('presensi_siswa/rekap_bulanan', [
            'title'           => 'Rekap Kehadiran Siswa Bulanan',
            'activeMenu'      => 'presensi-siswa',
            'tahunAktif'      => $tahunAktif,
            'kelasList'       => $kelasList,
            'selectedKelasId' => $selectedKelasId,
            'bulan'           => $matrix['month'],
            'matrix'          => $matrix,
            'filterUrl'       => site_url('admin/presensi-siswa/rekap-bulanan'),
            'exportUrl'       => site_url('admin/presensi-siswa/rekap-bulanan/export'),
            'backUrl'         => site_url('admin/presensi-siswa?kelas_id=' . $selectedKelasId),
        ]);
    }

    public function kartuUjian()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $kelasList  = $taId > 0
            ? $this->db->table('kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];
        $kelasId     = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $jenisUjian  = strtoupper(trim((string) ($this->request->getGet('jenis') ?? 'PAS')));
        if (! in_array($jenisUjian, ['PTS', 'PAS', 'PAT', 'US'], true)) {
            $jenisUjian = 'PAS';
        }
        $ruang       = trim((string) ($this->request->getGet('ruang') ?? 'Ruang 01'));
        $filterLunas = (string) ($this->request->getGet('filter_lunas') ?? 'all');

        $students = [];
        $kelasRow = null;
        if ($taId > 0 && $kelasId > 0) {
            $kelasRow = $this->db->table('kelas')->where('school_id', $this->schoolId)->where('id', $kelasId)->get()->getRowArray();
            $rows     = $this->db->table('penempatan_kelas pk')
                ->select('s.id as siswa_id, s.nis, s.nisn, s.nama, s.jenis_kelamin, s.updated_at')
                ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
                ->where('pk.school_id', $this->schoolId)
                ->where('pk.tahun_ajaran_id', $taId)
                ->where('pk.kelas_id', $kelasId)
                ->where('s.status', 'aktif')
                ->orderBy('s.nama', 'ASC')
                ->get()
                ->getResultArray();

            $arrearsMap = [];
            if ($rows !== [] && $this->db->tableExists('tagihan_siswa')) {
                $siswaIds = array_map(static fn (array $r): int => (int) $r['siswa_id'], $rows);
                $agg      = $this->db->table('tagihan_siswa')
                    ->select('siswa_id, SUM(GREATEST(0, nominal_tagihan - total_terbayar)) as sisa')
                    ->where('school_id', $this->schoolId)
                    ->whereIn('siswa_id', $siswaIds)
                    ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
                    ->groupBy('siswa_id')
                    ->get()
                    ->getResultArray();
                foreach ($agg as $a) {
                    $arrearsMap[(int) $a['siswa_id']] = round((float) ($a['sisa'] ?? 0), 2);
                }
            }

            foreach ($rows as $idx => $st) {
                $sid            = (int) $st['siswa_id'];
                $sisa           = (float) ($arrearsMap[$sid] ?? 0.0);
                $bebasTunggakan = $sisa <= 0.01;
                if ($filterLunas === 'lunas_only' && ! $bebasTunggakan) {
                    continue;
                }
                $st['nomor_peserta']   = sprintf('%s-%03d-%04d', date('y'), $kelasId, $idx + 1);
                $st['qr_token']        = StudentAttendanceService::makeQrToken($this->schoolId, $sid);
                $st['total_tunggakan'] = $sisa;
                $st['bebas_tunggakan'] = $bebasTunggakan;
                $students[]            = $st;
            }
        }

        return view('admin/presensi_siswa/kartu_ujian', [
            'title'       => 'Cetak Kartu Ujian Siswa (' . $jenisUjian . ')',
            'profil'      => profil_sekolah(),
            'capUrl'      => sekolah_cap_url(),
            'tahunAktif'  => $tahunAktif,
            'kelasList'   => $kelasList,
            'kelasRow'    => $kelasRow,
            'kelasId'     => $kelasId,
            'jenisUjian'  => $jenisUjian,
            'ruang'       => $ruang !== '' ? $ruang : 'Ruang 01',
            'filterLunas' => $filterLunas,
            'students'    => $students,
        ]);
    }

    public function exportRekapBulananCsv()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);
        $bulanRaw   = trim((string) ($this->request->getGet('bulan') ?? date('Y-m')));
        $bulan      = preg_match('/^\d{4}-\d{2}$/', $bulanRaw) === 1 ? $bulanRaw : date('Y-m');

        $matrix = StudentAttendanceService::getMonthlyClassMatrix($this->db, $this->schoolId, $taId, $kelasId, $bulan);
        if (! $matrix['kelas']) {
            return redirect()->to(site_url('admin/presensi-siswa/rekap-bulanan'))->with('error', 'Data kelas tidak ditemukan.');
        }

        $safeKelas = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $matrix['kelas']['nama_kelas']);
        $csv       = StudentAttendanceService::buildMonthlyMatrixCsv($matrix);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="absensi_' . $safeKelas . '_' . $matrix['month'] . '.csv"')
            ->setBody($csv);
    }
}
