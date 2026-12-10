<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;

class Nilai extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $siswa = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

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

        $items       = [];
        $kelasAktif  = null;
        $rataRata    = null;
        $tertinggi   = null;
        $jumlahMapel = 0;

        if ($siswa && $selectedTa > 0) {
            $siswaId = (int) $siswa['id'];

            $kelasAktif = $db->table('penempatan_kelas pk')
                ->select('k.nama_kelas, g.nama as wali_kelas')
                ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
                ->where('pk.school_id', $schoolId)
                ->where('pk.siswa_id', $siswaId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->get()
                ->getRowArray();

            // Anti-IDOR & Anti-Cross-Tenant: hanya ambil nilai milik siswa & school_id yang sedang login
            $items = $db->table('nilai_siswa n')
                ->select('n.*, m.kode_mapel, m.nama_mapel, g.nama as nama_guru, k.nama_kelas')
                ->join('mata_pelajaran m', 'm.id = n.mapel_id', 'inner')
                ->join('kelas k', 'k.id = n.kelas_id', 'inner')
                ->join('guru g', 'g.id = n.guru_id', 'left')
                ->where('n.school_id', $schoolId)
                ->where('n.siswa_id', $siswaId)
                ->where('n.tahun_ajaran_id', $selectedTa)
                ->orderBy('m.nama_mapel', 'ASC')
                ->get()
                ->getResultArray();

            $nilaiAkhirs = [];
            foreach ($items as $row) {
                if ($row['nilai_akhir'] !== null) {
                    $nilaiAkhirs[] = (float) $row['nilai_akhir'];
                }
            }
            $jumlahMapel = count($nilaiAkhirs);
            if ($jumlahMapel > 0) {
                $rataRata  = round(array_sum($nilaiAkhirs) / $jumlahMapel, 2);
                $tertinggi = max($nilaiAkhirs);
            }
        }

        return view('siswa/nilai/index', [
            'title'           => 'Nilai Akademik Saya',
            'activeMenu'      => 'nilai',
            'siswa'           => $siswa,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'kelasAktif'      => $kelasAktif,
            'items'           => $items,
            'rataRata'        => $rataRata,
            'tertinggi'       => $tertinggi,
            'jumlahMapel'     => $jumlahMapel,
        ]);
    }
}
