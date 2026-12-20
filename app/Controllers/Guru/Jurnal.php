<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class Jurnal extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $guru       = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $pengajaranList = [];
        $entries        = [];

        if ($guru && $taId > 0) {
            $guruId         = (int) $guru['id'];
            $pengajaranList = $db->table('pengajaran p')
                ->select('p.id, p.kelas_id, p.mapel_id, k.nama_kelas, m.nama_mapel')
                ->join('kelas k', 'k.id = p.kelas_id', 'inner')
                ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                ->where('p.school_id', $schoolId)
                ->where('p.tahun_ajaran_id', $taId)
                ->where('p.guru_id', $guruId)
                ->orderBy('k.nama_kelas', 'ASC')
                ->orderBy('m.nama_mapel', 'ASC')
                ->get()
                ->getResultArray();

            $entries = $db->table('jurnal_mengajar j')
                ->select('j.*, k.nama_kelas, m.nama_mapel')
                ->join('kelas k', 'k.id = j.kelas_id', 'inner')
                ->join('mata_pelajaran m', 'm.id = j.mapel_id', 'inner')
                ->where('j.school_id', $schoolId)
                ->where('j.guru_id', $guruId)
                ->orderBy('j.tanggal', 'DESC')
                ->orderBy('j.id', 'DESC')
                ->limit(40)
                ->get()
                ->getResultArray();
        }

        return view('guru/jurnal/index', [
            'title'          => 'Jurnal Mengajar Harian Guru',
            'activeMenu'     => 'jurnal',
            'guru'           => $guru,
            'tahunAktif'     => $tahunAktif,
            'pengajaranList' => $pengajaranList,
            'entries'        => $entries,
        ]);
    }

    public function store()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru       = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        if (! $guru || ! $tahunAktif) {
            return redirect()->to(site_url('guru/jurnal'))->with('error', 'Profil guru atau tahun ajaran aktif tidak ditemukan.');
        }

        $pengajaranId = (int) ($this->request->getPost('pengajaran_id') ?? 0);
        $pengajaran   = $db->table('pengajaran')
            ->where('id', $pengajaranId)
            ->where('school_id', $schoolId)
            ->where('guru_id', (int) $guru['id'])
            ->get()
            ->getRowArray();

        if (! $pengajaran) {
            return redirect()->back()->withInput()->with('error', 'Kelas & mata pelajaran yang diampu tidak valid.');
        }

        $tanggalRaw = trim((string) ($this->request->getPost('tanggal') ?? date('Y-m-d')));
        $tanggal    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) === 1 ? $tanggalRaw : date('Y-m-d');
        $materi     = mb_substr(trim((string) ($this->request->getPost('materi_pokok') ?? '')), 0, 255);
        if ($materi === '') {
            return redirect()->back()->withInput()->with('error', 'Materi pokok pembelajaran wajib diisi.');
        }

        $jamKe      = mb_substr(trim((string) ($this->request->getPost('jam_ke') ?? '')), 0, 30);
        $catatan    = trim((string) ($this->request->getPost('kegiatan_catatan') ?? ''));
        $jmlHadir   = $this->request->getPost('jumlah_hadir') !== '' ? max(0, (int) $this->request->getPost('jumlah_hadir')) : null;
        $jmlAbsen   = $this->request->getPost('jumlah_tidak_hadir') !== '' ? max(0, (int) $this->request->getPost('jumlah_tidak_hadir')) : null;
        $now        = date('Y-m-d H:i:s');

        $db->table('jurnal_mengajar')->insert([
            'school_id'          => $schoolId,
            'tahun_ajaran_id'    => (int) $tahunAktif['id'],
            'pengajaran_id'      => $pengajaranId,
            'guru_id'            => (int) $guru['id'],
            'kelas_id'           => (int) $pengajaran['kelas_id'],
            'mapel_id'           => (int) $pengajaran['mapel_id'],
            'tanggal'            => $tanggal,
            'jam_ke'             => $jamKe !== '' ? $jamKe : null,
            'materi_pokok'       => $materi,
            'kegiatan_catatan'   => $catatan !== '' ? $catatan : null,
            'jumlah_hadir'       => $jmlHadir,
            'jumlah_tidak_hadir' => $jmlAbsen,
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        return redirect()->to(site_url('guru/jurnal'))->with('success', 'Jurnal mengajar berhasil dicatat.');
    }

    public function delete(int $id)
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();
        $guru     = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        if (! $guru) {
            return redirect()->to(site_url('guru/jurnal'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $db->table('jurnal_mengajar')
            ->where('id', $id)
            ->where('school_id', $schoolId)
            ->where('guru_id', (int) $guru['id'])
            ->delete();

        return redirect()->to(site_url('guru/jurnal'))->with('success', 'Entri jurnal mengajar dihapus.');
    }
}
