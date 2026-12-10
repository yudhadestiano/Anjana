<?php

namespace App\Controllers\Guru;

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

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $items        = [];
        $groupedByDay = [];
        foreach (array_keys(daftar_hari_jadwal()) as $dayNum) {
            $groupedByDay[$dayNum] = [];
        }

        $totalMenit = 0;

        if ($guru && $selectedTa > 0) {
            $builder = $db->table('jadwal_pelajaran jp')
                ->select('jp.*, k.nama_kelas, m.kode_mapel, m.nama_mapel')
                ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
                ->join('kelas k', 'k.id = p.kelas_id', 'inner')
                ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                ->where('jp.school_id', $schoolId)
                ->where('p.guru_id', (int) $guru['id'])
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
                $startTs = strtotime('1970-01-01 ' . $item['jam_mulai']);
                $endTs   = strtotime('1970-01-01 ' . $item['jam_selesai']);
                if ($startTs !== false && $endTs !== false && $endTs > $startTs) {
                    $totalMenit += (int) round(($endTs - $startTs) / 60);
                }
            }
        }

        return view('guru/jadwal/index', [
            'title'           => 'Jadwal Mengajar Saya',
            'activeMenu'      => 'jadwal',
            'guru'            => $guru,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'hari'            => $hari,
            'items'           => $items,
            'groupedByDay'    => $groupedByDay,
            'totalMenit'      => $totalMenit,
            'todayNum'        => (int) date('N'),
        ]);
    }
}
