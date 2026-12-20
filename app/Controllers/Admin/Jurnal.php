<?php

namespace App\Controllers\Admin;

class Jurnal extends BaseAdminController
{
    public function index()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $guruId  = (int) ($this->request->getGet('guru_id') ?? 0);
        $kelasId = (int) ($this->request->getGet('kelas_id') ?? 0);
        $dari    = trim((string) ($this->request->getGet('dari') ?? date('Y-m-01')));
        $sampai  = trim((string) ($this->request->getGet('sampai') ?? date('Y-m-d')));

        $builder = $this->db->table('jurnal_mengajar j')
            ->select('j.*, g.nama as nama_guru, k.nama_kelas, m.nama_mapel')
            ->join('guru g', 'g.id = j.guru_id AND g.school_id = j.school_id', 'inner')
            ->join('kelas k', 'k.id = j.kelas_id AND k.school_id = j.school_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = j.mapel_id AND m.school_id = j.school_id', 'inner')
            ->where('j.school_id', $this->schoolId);

        if ($taId > 0) {
            $builder->where('j.tahun_ajaran_id', $taId);
        }
        if ($guruId > 0) {
            $builder->where('j.guru_id', $guruId);
        }
        if ($kelasId > 0) {
            $builder->where('j.kelas_id', $kelasId);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari) === 1) {
            $builder->where('j.tanggal >=', $dari);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai) === 1) {
            $builder->where('j.tanggal <=', $sampai);
        }

        $entries = $builder
            ->orderBy('j.tanggal', 'DESC')
            ->orderBy('j.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $guruList  = $this->db->table('guru')->select('id, nama')->where('school_id', $this->schoolId)->where('status', 'aktif')->orderBy('nama', 'ASC')->get()->getResultArray();
        $kelasList = $taId > 0
            ? $this->db->table('kelas')->select('id, nama_kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];

        return view('admin/jurnal/index', [
            'title'     => 'Monitoring Jurnal Mengajar Guru',
            'activeMenu'=> 'jurnal',
            'entries'   => $entries,
            'guruList'  => $guruList,
            'kelasList' => $kelasList,
            'filters'   => [
                'guru_id'  => $guruId,
                'kelas_id' => $kelasId,
                'dari'     => $dari,
                'sampai'   => $sampai,
            ],
        ]);
    }
}
