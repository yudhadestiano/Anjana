<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $siswa      = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $kelasAktif  = null;
        $jadwalKelas = [];
        if ($siswa && $tahunAktif) {
            $kelasAktif = $db->table('penempatan_kelas pk')
                ->select('pk.kelas_id, k.nama_kelas, g.nama as wali_kelas')
                ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
                ->where('pk.school_id', $schoolId)
                ->where('pk.siswa_id', (int) $siswa['id'])
                ->where('pk.tahun_ajaran_id', (int) $tahunAktif['id'])
                ->get()
                ->getRowArray();

            if ($kelasAktif) {
                $jadwalKelas = $db->table('jadwal_pelajaran jp')
                    ->select('jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan, m.nama_mapel, g.nama as nama_guru')
                    ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
                    ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                    ->join('guru g', 'g.id = p.guru_id', 'inner')
                    ->where('jp.school_id', $schoolId)
                    ->where('p.kelas_id', (int) $kelasAktif['kelas_id'])
                    ->where('p.tahun_ajaran_id', (int) $tahunAktif['id'])
                    ->orderBy('jp.hari', 'ASC')
                    ->orderBy('jp.jam_mulai', 'ASC')
                    ->limit(8)
                    ->get()
                    ->getResultArray();
            }
        }

        return view('siswa/dashboard', [
            'title'       => 'Dashboard Siswa',
            'activeMenu'  => 'dashboard',
            'tahunAktif'  => $tahunAktif,
            'siswa'       => $siswa,
            'kelasAktif'  => $kelasAktif,
            'jadwalKelas' => $jadwalKelas,
        ]);
    }
}
