<?php

namespace App\Controllers\Admin;

class Pengajaran extends BaseAdminController
{
    public function index()
    {
        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);
        $guruId     = (int) ($this->request->getGet('guru_id') ?? 0);

        $builder = $this->db->table('pengajaran p')
            ->select('p.*, ta.nama as ta_nama, ta.semester as ta_semester, k.nama_kelas, m.kode_mapel, m.nama_mapel, g.nama as nama_guru, g.nip')
            ->join('tahun_ajaran ta', 'ta.id = p.tahun_ajaran_id', 'inner')
            ->join('kelas k', 'k.id = p.kelas_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
            ->join('guru g', 'g.id = p.guru_id', 'inner')
            ->where('p.school_id', $this->schoolId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('k.nama_kelas', 'ASC')
            ->orderBy('m.nama_mapel', 'ASC');

        if ($selectedTa > 0) {
            $builder->where('p.tahun_ajaran_id', $selectedTa);
        }
        if ($kelasId > 0) {
            $builder->where('p.kelas_id', $kelasId);
        }
        if ($guruId > 0) {
            $builder->where('p.guru_id', $guruId);
        }

        $items = $builder->get()->getResultArray();

        $kelasAll = $this->db->table('kelas k')
            ->select('k.id, k.tahun_ajaran_id, k.nama_kelas, ta.nama as ta_nama, ta.semester as ta_semester')
            ->join('tahun_ajaran ta', 'ta.id = k.tahun_ajaran_id', 'inner')
            ->where('k.school_id', $this->schoolId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('k.nama_kelas', 'ASC')
            ->get()
            ->getResultArray();

        $mapelAktif = $this->db->table('mata_pelajaran')
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama_mapel', 'ASC')
            ->get()
            ->getResultArray();

        $guruAktif = $this->db->table('guru')
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/pengajaran/index', [
            'title'           => 'Penugasan Guru Mata Pelajaran',
            'activeMenu'      => 'pengajaran',
            'items'           => $items,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAktif'      => $tahunAktif,
            'selectedTa'      => $selectedTa,
            'kelasId'         => $kelasId,
            'guruId'          => $guruId,
            'kelasAll'        => $kelasAll,
            'mapelAktif'      => $mapelAktif,
            'guruAktif'       => $guruAktif,
        ]);
    }

    public function store()
    {
        $rules = [
            'tahun_ajaran_id' => 'required|is_natural_no_zero',
            'kelas_id'        => 'required|is_natural_no_zero',
            'mapel_id'        => 'required|is_natural_no_zero',
            'guru_id'         => 'required|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $taId    = (int) $this->request->getPost('tahun_ajaran_id');
        $kelasId = (int) $this->request->getPost('kelas_id');
        $mapelId = (int) $this->request->getPost('mapel_id');
        $guruId  = (int) $this->request->getPost('guru_id');

        $kelasValid = $this->db->table('kelas')
            ->where('id', $kelasId)
            ->where('school_id', $this->schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->countAllResults();
        if ($kelasValid === 0) {
            return redirect()->back()->with('error', 'Kelas tidak sesuai dengan tahun ajaran atau sekolah aktif.');
        }

        if ($this->db->table('mata_pelajaran')->where('id', $mapelId)->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults() === 0) {
            return redirect()->back()->with('error', 'Mata pelajaran tidak valid atau nonaktif.');
        }

        if ($this->db->table('guru')->where('id', $guruId)->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults() === 0) {
            return redirect()->back()->with('error', 'Guru tidak valid atau nonaktif.');
        }

        $dup = $this->db->table('pengajaran')
            ->where('school_id', $this->schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('kelas_id', $kelasId)
            ->where('mapel_id', $mapelId)
            ->countAllResults();
        if ($dup > 0) {
            return redirect()->back()->with('error', 'Mata pelajaran tersebut sudah memiliki guru pengampu di kelas & tahun ajaran ini.');
        }

        $this->db->table('pengajaran')->insert([
            'school_id'       => $this->schoolId,
            'tahun_ajaran_id' => $taId,
            'kelas_id'        => $kelasId,
            'mapel_id'        => $mapelId,
            'guru_id'         => $guruId,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/pengajaran?tahun_ajaran_id=' . $taId))
            ->with('success', 'Penugasan guru mata pelajaran berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('pengajaran', $id);
        if (! $existing) {
            return redirect()->to(site_url('admin/pengajaran'))->with('error', 'Data penugasan tidak ditemukan.');
        }

        $guruId = (int) $this->request->getPost('guru_id');
        if ($guruId <= 0 || $this->db->table('guru')->where('id', $guruId)->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults() === 0) {
            return redirect()->back()->with('error', 'Guru pengampu tidak valid atau nonaktif.');
        }

        $this->db->table('pengajaran')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'guru_id' => $guruId,
        ]);

        return redirect()->to(site_url('admin/pengajaran?tahun_ajaran_id=' . (int) $existing['tahun_ajaran_id']))
            ->with('success', 'Guru pengampu berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $existing = $this->findOwned('pengajaran', $id);
        if (! $existing) {
            return redirect()->to(site_url('admin/pengajaran'))->with('error', 'Data penugasan tidak ditemukan.');
        }

        $hasNilai = $this->db->table('nilai_siswa')
            ->where('school_id', $this->schoolId)
            ->where('tahun_ajaran_id', (int) $existing['tahun_ajaran_id'])
            ->where('kelas_id', (int) $existing['kelas_id'])
            ->where('mapel_id', (int) $existing['mapel_id'])
            ->countAllResults();

        if ($hasNilai > 0) {
            return redirect()->back()->with('error', 'Penugasan tidak dapat dihapus karena sudah ada data nilai siswa terkait. Gunakan Edit untuk mengganti guru pengampu.');
        }

        $this->db->table('pengajaran')->where('id', $id)->where('school_id', $this->schoolId)->delete();

        return redirect()->to(site_url('admin/pengajaran?tahun_ajaran_id=' . (int) $existing['tahun_ajaran_id']))
            ->with('success', 'Penugasan guru mata pelajaran berhasil dihapus.');
    }
}
