<?php

namespace App\Controllers\Admin;

class TahunAjaran extends BaseAdminController
{
    public function index()
    {
        $items = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/tahun_ajaran/index', [
            'title'      => 'Master Tahun Ajaran',
            'activeMenu' => 'tahun-ajaran',
            'items'      => $items,
        ]);
    }

    public function store()
    {
        $rules = [
            'nama'     => 'required|max_length[20]',
            'semester' => 'required|in_list[ganjil,genap]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $nama     = trim((string) $this->request->getPost('nama'));
        $semester = (string) $this->request->getPost('semester');
        $setAktif = $this->request->getPost('is_aktif') === '1';

        if ($nama === '') {
            return redirect()->back()->withInput()->with('error', 'Nama tahun ajaran tidak boleh kosong.');
        }

        $exists = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->where('nama', $nama)
            ->where('semester', $semester)
            ->countAllResults();

        if ($exists > 0) {
            return redirect()->back()->withInput()->with('error', 'Tahun ajaran dan semester tersebut sudah terdaftar.');
        }

        $this->db->transBegin();

        if ($setAktif) {
            $this->db->table('tahun_ajaran')->where('school_id', $this->schoolId)->update(['is_aktif' => 0]);
        }

        $this->db->table('tahun_ajaran')->insert([
            'school_id'  => $this->schoolId,
            'nama'       => $nama,
            'semester'   => $semester,
            'is_aktif'   => $setAktif ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan tahun ajaran.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/tahun-ajaran'))->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('tahun_ajaran', $id);
        if (! $existing) {
            return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Data tahun ajaran tidak ditemukan.');
        }

        $rules = [
            'nama'     => 'required|max_length[20]',
            'semester' => 'required|in_list[ganjil,genap]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $nama     = trim((string) $this->request->getPost('nama'));
        $semester = (string) $this->request->getPost('semester');

        if ($nama === '') {
            return redirect()->back()->with('error', 'Nama tahun ajaran tidak boleh kosong.');
        }

        $dup = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->where('nama', $nama)
            ->where('semester', $semester)
            ->where('id !=', $id)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->back()->with('error', 'Kombinasi tahun ajaran dan semester sudah digunakan.');
        }

        $this->db->table('tahun_ajaran')
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->update([
                'nama'     => $nama,
                'semester' => $semester,
            ]);

        return redirect()->to(site_url('admin/tahun-ajaran'))->with('success', 'Tahun ajaran berhasil diperbarui.');
    }

    public function activate(int $id)
    {
        $target = $this->findOwned('tahun_ajaran', $id);
        if (! $target) {
            return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Data tahun ajaran tidak ditemukan.');
        }

        $this->db->transBegin();
        $this->db->table('tahun_ajaran')->where('school_id', $this->schoolId)->update(['is_aktif' => 0]);
        $this->db->table('tahun_ajaran')->where('id', $id)->where('school_id', $this->schoolId)->update(['is_aktif' => 1]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Gagal mengaktifkan tahun ajaran.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/tahun-ajaran'))
            ->with('success', 'Tahun ajaran ' . $target['nama'] . ' (' . $target['semester'] . ') sekarang aktif.');
    }
}
