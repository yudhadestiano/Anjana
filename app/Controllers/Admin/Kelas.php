<?php

namespace App\Controllers\Admin;

class Kelas extends BaseAdminController
{
    public function index()
    {
        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif  = $this->getActiveTahunAjaran();
        $selectedTa  = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));

        $builder = $this->db->table('kelas k')
            ->select('k.id, k.tahun_ajaran_id, k.nama_kelas, k.fase, k.wali_kelas_guru_id, ta.nama as ta_nama, ta.semester as ta_semester, g.nama as wali_kelas_nama, COUNT(pk.id) as jumlah_siswa')
            ->join('tahun_ajaran ta', 'ta.id = k.tahun_ajaran_id', 'inner')
            ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
            ->join('penempatan_kelas pk', 'pk.kelas_id = k.id AND pk.school_id = k.school_id', 'left')
            ->where('k.school_id', $this->schoolId)
            ->groupBy('k.id, k.tahun_ajaran_id, k.nama_kelas, k.fase, k.wali_kelas_guru_id, ta.nama, ta.semester, g.nama')
            ->orderBy('ta.id', 'DESC')
            ->orderBy('k.nama_kelas', 'ASC');

        if ($selectedTa > 0) {
            $builder->where('k.tahun_ajaran_id', $selectedTa);
        }

        $items = $builder->get()->getResultArray();

        $guruAktif = $this->db->table('guru')
            ->select('id, nip, nama')
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/kelas/index', [
            'title'           => 'Master Kelas & Wali Kelas',
            'activeMenu'      => 'kelas',
            'items'           => $items,
            'tahunAjaranList' => $tahunAjaranList,
            'tahunAktif'      => $tahunAktif,
            'selectedTa'      => $selectedTa,
            'guruAktif'       => $guruAktif,
        ]);
    }

    public function store()
    {
        $rules = [
            'tahun_ajaran_id' => 'required|is_natural_no_zero',
            'nama_kelas'      => 'required|max_length[50]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $taId      = (int) $this->request->getPost('tahun_ajaran_id');
        $namaKelas = trim((string) $this->request->getPost('nama_kelas'));
        $fase      = trim((string) ($this->request->getPost('fase') ?? ''));
        $waliRaw   = trim((string) $this->request->getPost('wali_kelas_guru_id'));
        $waliId    = $waliRaw !== '' ? (int) $waliRaw : null;

        if ($namaKelas === '') {
            return redirect()->back()->withInput()->with('error', 'Nama kelas tidak boleh kosong.');
        }

        if (! $this->existsOwned('tahun_ajaran', $taId)) {
            return redirect()->back()->withInput()->with('error', 'Tahun ajaran tidak ditemukan.');
        }

        if ($waliId !== null && $this->db->table('guru')->where('id', $waliId)->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults() === 0) {
            return redirect()->back()->withInput()->with('error', 'Wali kelas yang dipilih tidak valid atau nonaktif.');
        }

        $dup = $this->db->table('kelas')
            ->where('school_id', $this->schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('nama_kelas', $namaKelas)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->back()->withInput()->with('error', 'Nama kelas tersebut sudah ada pada tahun ajaran yang dipilih.');
        }

        $this->db->table('kelas')->insert([
            'school_id'          => $this->schoolId,
            'tahun_ajaran_id'    => $taId,
            'nama_kelas'         => $namaKelas,
            'fase'               => $fase !== '' ? mb_substr($fase, 0, 20) : null,
            'wali_kelas_guru_id' => $waliId,
        ]);

        return redirect()->to(site_url('admin/kelas?tahun_ajaran_id=' . $taId))
            ->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('kelas', $id);
        if (! $existing) {
            return redirect()->to(site_url('admin/kelas'))->with('error', 'Data kelas tidak ditemukan.');
        }

        $rules = [
            'tahun_ajaran_id' => 'required|is_natural_no_zero',
            'nama_kelas'      => 'required|max_length[50]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $taId      = (int) $this->request->getPost('tahun_ajaran_id');
        $namaKelas = trim((string) $this->request->getPost('nama_kelas'));
        $fase      = trim((string) ($this->request->getPost('fase') ?? ''));
        $waliRaw   = trim((string) $this->request->getPost('wali_kelas_guru_id'));
        $waliId    = $waliRaw !== '' ? (int) $waliRaw : null;

        if ($namaKelas === '') {
            return redirect()->back()->with('error', 'Nama kelas tidak boleh kosong.');
        }

        if (! $this->existsOwned('tahun_ajaran', $taId)) {
            return redirect()->back()->with('error', 'Tahun ajaran tidak ditemukan.');
        }

        if ($waliId !== null && ! $this->existsOwned('guru', $waliId)) {
            return redirect()->back()->with('error', 'Data wali kelas tidak ditemukan.');
        }

        $dup = $this->db->table('kelas')
            ->where('school_id', $this->schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('nama_kelas', $namaKelas)
            ->where('id !=', $id)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->back()->with('error', 'Nama kelas sudah digunakan pada tahun ajaran tersebut.');
        }

        $this->db->table('kelas')
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->update([
                'tahun_ajaran_id'    => $taId,
                'nama_kelas'         => $namaKelas,
                'fase'               => $fase !== '' ? mb_substr($fase, 0, 20) : null,
                'wali_kelas_guru_id' => $waliId,
            ]);

        return redirect()->to(site_url('admin/kelas?tahun_ajaran_id=' . $taId))
            ->with('success', 'Data kelas berhasil diperbarui.');
    }
}
