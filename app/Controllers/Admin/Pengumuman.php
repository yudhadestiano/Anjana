<?php

namespace App\Controllers\Admin;

class Pengumuman extends BaseAdminController
{
    public function index()
    {
        $items = $this->db->table('pengumuman_sekolah p')
            ->select('p.*, u.username as author_nama')
            ->join('users u', 'u.id = p.created_by_user_id', 'left')
            ->where('p.school_id', $this->schoolId)
            ->orderBy('p.is_pinned', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        return view('admin/pengumuman/index', [
            'title'      => 'Papan Pengumuman Resmi Sekolah',
            'activeMenu' => 'pengumuman',
            'items'      => $items,
        ]);
    }

    public function store()
    {
        $judul      = mb_substr(trim((string) ($this->request->getPost('judul') ?? '')), 0, 180);
        $isi        = trim((string) ($this->request->getPost('isi') ?? ''));
        $targetRole = trim((string) ($this->request->getPost('target_role') ?? 'semua'));
        $isPinned   = $this->request->getPost('is_pinned') === '1' ? 1 : 0;

        if ($judul === '' || $isi === '') {
            return redirect()->back()->withInput()->with('error', 'Judul dan isi pengumuman wajib diisi.');
        }
        if (! in_array($targetRole, ['semua', 'guru', 'siswa', 'wali_murid'], true)) {
            $targetRole = 'semua';
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('pengumuman_sekolah')->insert([
            'school_id'          => $this->schoolId,
            'judul'              => $judul,
            'isi'                => $isi,
            'target_role'        => $targetRole,
            'is_pinned'          => $isPinned,
            'is_aktif'           => 1,
            'created_by_user_id' => (int) session()->get('user_id'),
            'created_at'         => $now,
            'updated_at'         => $now,
        ]);

        return redirect()->to(site_url('admin/pengumuman'))->with('success', 'Pengumuman "' . $judul . '" diterbitkan ke portal terkait.');
    }

    public function toggle(int $id)
    {
        $row = $this->findOwned('pengumuman_sekolah', $id);
        if (! $row) {
            return redirect()->to(site_url('admin/pengumuman'))->with('error', 'Pengumuman tidak ditemukan.');
        }
        $next = ((int) $row['is_aktif'] === 1) ? 0 : 1;
        $this->db->table('pengumuman_sekolah')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'is_aktif'   => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/pengumuman'))->with('success', 'Status pengumuman diperbarui.');
    }

    public function delete(int $id)
    {
        $this->db->table('pengumuman_sekolah')->where('id', $id)->where('school_id', $this->schoolId)->delete();

        return redirect()->to(site_url('admin/pengumuman'))->with('success', 'Pengumuman dihapus.');
    }
}
