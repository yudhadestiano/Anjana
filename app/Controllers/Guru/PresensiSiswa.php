<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Libraries\StudentAttendanceService;
use App\Libraries\StudentLeaveService;

class PresensiSiswa extends BaseController
{
    public function index()
    {
        $db         = \Config\Database::connect();
        $schoolId   = $this->currentSchoolId();
        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $kelasList = $taId > 0
            ? $db->table('kelas')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];

        $selectedKelasId = (int) ($this->request->getGet('kelas_id') ?? ($kelasList[0]['id'] ?? 0));
        $tanggalRaw      = trim((string) ($this->request->getGet('tanggal') ?? date('Y-m-d')));
        $tanggal         = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1 ? $tanggalRaw : date('Y-m-d');

        $data = StudentAttendanceService::getClassAttendanceViewData($db, $schoolId, $taId, $selectedKelasId, $tanggal);

        return view('admin/presensi_siswa/index', [
            'title'           => 'Presensi Siswa & Scan QR Piket',
            'activeMenu'      => 'presensi-siswa',
            'tahunAktif'      => $tahunAktif,
            'kelasList'       => $kelasList,
            'selectedKelasId' => $selectedKelasId,
            'tanggal'         => $tanggal,
            'students'        => $data['students'],
            'counts'          => $data['counts'],
            'filterUrl'       => site_url('guru/presensi-siswa'),
            'saveUrl'           => site_url('guru/presensi-siswa/simpan'),
            'scanUrl'           => site_url('guru/presensi-siswa/scan'),
            'kartuUrl'          => '',
            'izinQueue'         => StudentLeaveService::getPendingAndRecentForSchool($db, $schoolId, 25),
            'izinReviewBaseUrl' => site_url('guru/presensi-siswa/izin'),
        ]);
    }

    public function reviewLeave(int $izinId)
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $decision = (string) ($this->request->getPost('decision') ?? '');
        $note     = trim((string) ($this->request->getPost('catatan_reviewer') ?? ''));
        $res      = StudentLeaveService::reviewLeave($db, $schoolId, $izinId, $decision, (int) session()->get('user_id'), $note);

        return redirect()->to(site_url('guru/presensi-siswa'))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function simpan()
    {
        $db         = \Config\Database::connect();
        $schoolId   = $this->currentSchoolId();
        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $kelasId    = (int) ($this->request->getPost('kelas_id') ?? 0);
        $tanggal    = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $statuses   = (array) ($this->request->getPost('status') ?? []);
        $notes      = (array) ($this->request->getPost('catatan') ?? []);

        $saved = StudentAttendanceService::saveClassAttendance(
            $db,
            $schoolId,
            $taId,
            $kelasId,
            $tanggal,
            $statuses,
            $notes,
            (int) session()->get('user_id')
        );

        return redirect()->to(site_url('guru/presensi-siswa?kelas_id=' . $kelasId . '&tanggal=' . urlencode($tanggal)))
            ->with($saved > 0 ? 'success' : 'error', $saved > 0 ? "{$saved} presensi siswa berhasil disimpan." : 'Tidak ada data presensi valid.');
    }

    public function scan()
    {
        $db         = \Config\Database::connect();
        $schoolId   = $this->currentSchoolId();
        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $rawCode    = trim((string) ($this->request->getPost('code') ?? ''));
        $tanggalRaw = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $tanggal    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1 ? $tanggalRaw : date('Y-m-d');
        $profil     = profil_sekolah();
        $jamMasuk   = (string) ($profil['jam_masuk_guru'] ?? '07:15');

        $res              = StudentAttendanceService::recordQrCheckIn($db, $schoolId, $taId, $rawCode, $tanggal, (int) session()->get('user_id'), $jamMasuk);
        $res['csrf_hash'] = csrf_hash();

        return $this->response->setJSON($res);
    }
}
