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
}
