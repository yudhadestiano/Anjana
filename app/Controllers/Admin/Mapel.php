<?php

namespace App\Controllers\Admin;

class Mapel extends BaseAdminController
{
    public function index()
    {
        $q      = trim((string) ($this->request->getGet('q') ?? ''));
        $status = (string) ($this->request->getGet('status') ?? 'semua');

        $builder = $this->db->table('mata_pelajaran')->where('school_id', $this->schoolId);

        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $builder->where('status', $status);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('kode_mapel', $q)
                ->orLike('nama_mapel', $q)
                ->groupEnd();
        }

        $items = $builder->orderBy('kode_mapel', 'ASC')->get()->getResultArray();

        return view('admin/mapel/index', [
            'title'      => 'Master Mata Pelajaran',
            'activeMenu' => 'mapel',
            'items'      => $items,
            'q'          => $q,
            'status'     => $status,
        ]);
    }

    public function store()
    {
        $rules = [
            'kode_mapel' => 'required|max_length[20]',
            'nama_mapel' => 'required|max_length[100]',
            'status'     => 'required|in_list[aktif,nonaktif]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $kode     = strtoupper(trim((string) $this->request->getPost('kode_mapel')));
        $nama     = trim((string) $this->request->getPost('nama_mapel'));
        $kategori = strtolower(trim((string) ($this->request->getPost('kategori') ?? 'wajib')));
        if (! in_array($kategori, ['wajib', 'pilihan'], true)) {
            $kategori = 'wajib';
        }
        $status   = (string) $this->request->getPost('status');

        if ($kode === '' || $nama === '') {
            return redirect()->back()->withInput()->with('error', 'Kode dan nama mata pelajaran wajib diisi.');
        }

        if ($this->db->table('mata_pelajaran')->where('school_id', $this->schoolId)->where('kode_mapel', $kode)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Kode mata pelajaran sudah terdaftar.');
        }

        $this->db->table('mata_pelajaran')->insert([
            'school_id'  => $this->schoolId,
            'kode_mapel' => $kode,
            'nama_mapel' => $nama,
            'kategori'   => $kategori,
            'status'     => $status,
        ]);

        return redirect()->to(site_url('admin/mapel'))->with('success', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('mata_pelajaran', $id);
        if (! $existing) {
            return redirect()->to(site_url('admin/mapel'))->with('error', 'Mata pelajaran tidak ditemukan.');
        }

        $rules = [
            'kode_mapel' => 'required|max_length[20]',
            'nama_mapel' => 'required|max_length[100]',
            'status'     => 'required|in_list[aktif,nonaktif]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $kode     = strtoupper(trim((string) $this->request->getPost('kode_mapel')));
        $nama     = trim((string) $this->request->getPost('nama_mapel'));
        $kategori = strtolower(trim((string) ($this->request->getPost('kategori') ?? 'wajib')));
        if (! in_array($kategori, ['wajib', 'pilihan'], true)) {
            $kategori = 'wajib';
        }
        $status   = (string) $this->request->getPost('status');

        if ($kode === '' || $nama === '') {
            return redirect()->back()->with('error', 'Kode dan nama mata pelajaran wajib diisi.');
        }

        if ($this->db->table('mata_pelajaran')->where('school_id', $this->schoolId)->where('kode_mapel', $kode)->where('id !=', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kode mata pelajaran sudah digunakan.');
        }

        $this->db->table('mata_pelajaran')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'kode_mapel' => $kode,
            'nama_mapel' => $nama,
            'kategori'   => $kategori,
            'status'     => $status,
        ]);

        return redirect()->to(site_url('admin/mapel'))->with('success', 'Mata pelajaran berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        $mapel = $this->findOwned('mata_pelajaran', $id);
        if (! $mapel) {
            return redirect()->to(site_url('admin/mapel'))->with('error', 'Mata pelajaran tidak ditemukan.');
        }

        $newStatus = $mapel['status'] === 'aktif' ? 'nonaktif' : 'aktif';

        $this->db->table('mata_pelajaran')
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->update(['status' => $newStatus]);

        return redirect()->to(site_url('admin/mapel'))
            ->with('success', 'Status mata pelajaran "' . $mapel['nama_mapel'] . '" diubah menjadi ' . $newStatus . '.');
    }
}
