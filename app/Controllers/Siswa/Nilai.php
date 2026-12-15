<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Libraries\PenilaianService;

class Nilai extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $svc      = new PenilaianService($db);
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

        $items        = [];
        $kelasAktif   = null;
        $rataRata     = null;
        $tertinggi    = null;
        $jumlahMapel  = 0;
        $rapor        = null;

        if ($siswa && $selectedTa > 0) {
            $rapor = $svc->buildRaporPayload($schoolId, (int) $siswa['id'], $selectedTa);
            if ($rapor) {
                $items       = $rapor['nilai_mapel'];
                $kelasAktif  = $rapor['kelas'];
                $jumlahMapel = (int) ($rapor['ringkasan']['jumlah_dinilai'] ?? 0);
                $rataRata    = $rapor['ringkasan']['rata_rata'];

                $vals = [];
                foreach ($items as $row) {
                    if ($row['nilai_akhir'] !== null) {
                        $vals[] = (float) $row['nilai_akhir'];
                    }
                }
                $tertinggi = $vals !== [] ? max($vals) : null;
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
            'rapor'           => $rapor,
        ]);
    }
}
