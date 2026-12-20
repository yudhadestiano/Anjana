<?php

namespace App\Controllers\Wali;

use App\Controllers\BaseController;
use App\Libraries\PenilaianService;

/**
 * Portal Wali Murid Multi-Anak (mendukung anak kembar / kakak-adik dari 1 baris parents).
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $parent = $db->table('parents')
            ->where('school_id', $schoolId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        $children = [];
        if ($parent) {
            $children = $db->table('siswa')
                ->where('school_id', $schoolId)
                ->where('parent_id', (int) $parent['id'])
                ->orderBy('nama', 'ASC')
                ->get()
                ->getResultArray();
        }

        $selectedId = (int) ($this->request->getGet('siswa_id') ?? 0);
        $activeChild = null;
        foreach ($children as $c) {
            if ((int) $c['id'] === $selectedId) {
                $activeChild = $c;
                break;
            }
        }
        if (! $activeChild && $children !== []) {
            $activeChild = $children[0];
        }

        $tagihan   = [];
        $raporData = null;
        if ($activeChild) {
            $sid = (int) $activeChild['id'];
            if ($db->tableExists('tagihan_siswa')) {
                $tagihan = $db->table('tagihan_siswa')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $sid)
                    ->orderBy('id', 'DESC')
                    ->limit(15)
                    ->get()
                    ->getResultArray();
            }
            $taAktif   = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
            $taId      = $taAktif ? (int) $taAktif['id'] : 0;
            $raporData = (new PenilaianService($db))->buildRaporPayload($schoolId, $sid, $taId);
        }

        return view('wali/dashboard', [
            'title'       => 'Portal Orang Tua / Wali Murid',
            'activeMenu'  => 'dashboard',
            'parent'      => $parent,
            'children'    => $children,
            'activeChild' => $activeChild,
            'tagihan'     => $tagihan,
            'raporData'   => $raporData,
        ]);
    }
}
