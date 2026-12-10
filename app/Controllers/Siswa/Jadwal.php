<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;

class Jadwal extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $tahunAjaranList = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        $hari       = (int) ($this->request->getGet('hari') ?? 0);
        if ($hari < 0 || $hari > 5) {
            $hari = 0;
        }

        $siswa      = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $kelasAktif = null;
        $items      = [];

        $groupedByDay = [];
        foreach (array_keys(daftar_hari_jadwal()) as $dayNum) {
            $groupedByDay[$dayNum] = [];
        }

        if ($siswa && $selectedTa > 0) {
            $kelasAktif = $db->table('penempatan_kelas pk')
                ->select('pk.kelas_id, k.nama_kelas, g.nama as wali_kelas')
                ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
                ->where('pk.school_id', $schoolId)
                ->where('pk.siswa_id', (int) $siswa['id'])
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->get()
                ->getRowArray();

            if ($kelasAktif) {
                $builder = $db->table('jadwal_pelajaran jp')
                    ->select('jp.*, m.kode_mapel, m.nama_mapel, g.nama as nama_guru')
                    ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
                    ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                    ->join('guru g', 'g.id = p.guru_id', 'inner')
                    ->where('jp.school_id', $schoolId)
                    ->where('p.kelas_id', (int) $kelasAktif['kelas_id'])
                    ->where('p.tahun_ajaran_id', $selectedTa)
                    ->orderBy('jp.hari', 'ASC')
                    ->orderBy('jp.jam_mulai', 'ASC');

                if ($hari > 0) {
                    $builder->where('jp.hari', $hari);
                }

                $items = $builder->get()->getResultArray();

                foreach ($items as $item) {
                    $d = (int) $item['hari'];
                    if (isset($groupedByDay[$d])) {
                        $groupedByDay[$d][] = $item;
                    }
                }
            }
        }

        return view('siswa/jadwal/index', [
            'title'           => 'Jadwal Pelajaran Kelas',
            'activeMenu'      => 'jadwal',
            'siswa'           => $siswa,
            'kelasAktif'      => $kelasAktif,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'hari'            => $hari,
            'items'           => $items,
            'groupedByDay'    => $groupedByDay,
            'todayNum'        => (int) date('N'),
        ]);
    }
}
