<?php

namespace App\Controllers\Admin;

use App\Libraries\ActivityAuditService;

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

        $kelasList = $this->db->table('kelas k')
            ->select('k.id, k.nama_kelas, k.tahun_ajaran_id, ta.nama as tahun_nama, ta.semester')
            ->join('tahun_ajaran ta', 'ta.id = k.tahun_ajaran_id AND ta.school_id = k.school_id', 'inner')
            ->where('k.school_id', $this->schoolId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('k.nama_kelas', 'ASC')
            ->get()
            ->getResultArray();

        $recentMutasiLogs = [];
        if ($this->db->tableExists('penempatan_kelas_logs')) {
            $recentMutasiLogs = $this->db->table('penempatan_kelas_logs pkl')
                ->select('pkl.*, s.nama as nama_siswa, s.nis, fk.nama_kelas as kelas_asal, tk.nama_kelas as kelas_tujuan')
                ->join('siswa s', 's.id = pkl.siswa_id AND s.school_id = pkl.school_id', 'left')
                ->join('kelas fk', 'fk.id = pkl.from_kelas_id', 'left')
                ->join('kelas tk', 'tk.id = pkl.to_kelas_id', 'left')
                ->where('pkl.school_id', $this->schoolId)
                ->orderBy('pkl.id', 'DESC')
                ->limit(15)
                ->get()
                ->getResultArray();
        }

        return view('admin/tahun_ajaran/index', [
            'title'            => 'Master Tahun Ajaran & Kenaikan Kelas',
            'activeMenu'       => 'tahun-ajaran',
            'items'            => $items,
            'kelasList'        => $kelasList,
            'recentMutasiLogs' => $recentMutasiLogs,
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

    /**
     * Kenaikan Kelas Massal atau Kelulusan Massal dari satu kelas di TA asal ke kelas di TA tujuan.
     */
    public function promoteMassal()
    {
        $actionMode  = (string) ($this->request->getPost('action_mode') ?? 'promote');
        $fromKelasId = (int) ($this->request->getPost('from_kelas_id') ?? 0);
        $toKelasId   = (int) ($this->request->getPost('to_kelas_id') ?? 0);

        $fromKelas = $this->findOwned('kelas', $fromKelasId);
        if (! $fromKelas) {
            return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Kelas asal tidak ditemukan.');
        }
        $fromTaId = (int) $fromKelas['tahun_ajaran_id'];

        $students = $this->db->table('penempatan_kelas pk')
            ->select('s.id, s.nama, s.user_id, s.status')
            ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = pk.school_id', 'inner')
            ->where('pk.school_id', $this->schoolId)
            ->where('pk.tahun_ajaran_id', $fromTaId)
            ->where('pk.kelas_id', $fromKelasId)
            ->where('s.status', 'aktif')
            ->get()
            ->getResultArray();

        if ($students === []) {
            return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Tidak ada siswa aktif pada kelas asal tersebut.');
        }

        $now = date('Y-m-d H:i:s');
        $uid = (int) session()->get('user_id');
        $this->db->transBegin();

        if ($actionMode === 'graduate') {
            $count = 0;
            foreach ($students as $st) {
                $sid = (int) $st['id'];
                $this->db->table('siswa')->where('id', $sid)->where('school_id', $this->schoolId)->update([
                    'status'     => 'lulus',
                    'updated_at' => $now,
                ]);
                if (! empty($st['user_id'])) {
                    $this->db->table('users')->where('id', (int) $st['user_id'])->where('school_id', $this->schoolId)->update([
                        'is_active'  => 0,
                        'updated_at' => $now,
                    ]);
                }
                if ($this->db->tableExists('penempatan_kelas_logs')) {
                    $this->db->table('penempatan_kelas_logs')->insert([
                        'school_id'          => $this->schoolId,
                        'siswa_id'           => $sid,
                        'tahun_ajaran_id'    => $fromTaId,
                        'from_kelas_id'      => $fromKelasId,
                        'to_kelas_id'        => null,
                        'action_type'        => 'lulus',
                        'reason'             => 'Kelulusan massal kelas ' . $fromKelas['nama_kelas'],
                        'changed_by_user_id' => $uid,
                        'created_at'         => $now,
                    ]);
                }
                $count++;
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Gagal memproses kelulusan massal.');
            }
            $this->db->transCommit();
            ActivityAuditService::log($this->schoolId, 'akademik', 'siswa', $fromKelasId, 'graduate_massal', 'Meluluskan ' . $count . ' siswa dari ' . $fromKelas['nama_kelas'], null, ['count' => $count], $uid, null, $this->db);

            return redirect()->to(site_url('admin/tahun-ajaran'))->with('success', "Berhasil meluluskan {$count} siswa kelas {$fromKelas['nama_kelas']} menjadi Alumni.");
        }

        $toKelas = $this->findOwned('kelas', $toKelasId);
        if (! $toKelas || $toKelasId === $fromKelasId) {
            $this->db->transRollback();

            return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Pilih kelas tujuan yang valid dan berbeda dari kelas asal.');
        }

        $toTaId = (int) $toKelas['tahun_ajaran_id'];
        $moved  = 0;
        foreach ($students as $st) {
            $sid      = (int) $st['id'];
            $existing = $this->db->table('penempatan_kelas')
                ->where('school_id', $this->schoolId)
                ->where('siswa_id', $sid)
                ->where('tahun_ajaran_id', $toTaId)
                ->get()
                ->getRowArray();

            if ($existing) {
                $this->db->table('penempatan_kelas')
                    ->where('id', (int) $existing['id'])
                    ->where('school_id', $this->schoolId)
                    ->update(['kelas_id' => $toKelasId]);
            } else {
                $this->db->table('penempatan_kelas')->insert([
                    'school_id'       => $this->schoolId,
                    'siswa_id'        => $sid,
                    'kelas_id'        => $toKelasId,
                    'tahun_ajaran_id' => $toTaId,
                ]);
            }

            if ($this->db->tableExists('penempatan_kelas_logs')) {
                $this->db->table('penempatan_kelas_logs')->insert([
                    'school_id'          => $this->schoolId,
                    'siswa_id'           => $sid,
                    'tahun_ajaran_id'    => $toTaId,
                    'from_kelas_id'      => $fromKelasId,
                    'to_kelas_id'        => $toKelasId,
                    'action_type'        => $toTaId === $fromTaId ? 'mutasi_kelas' : 'naik_kelas',
                    'reason'             => 'Kenaikan/perpindahan massal dari ' . $fromKelas['nama_kelas'] . ' ke ' . $toKelas['nama_kelas'],
                    'changed_by_user_id' => $uid,
                    'created_at'         => $now,
                ]);
            }
            $moved++;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->to(site_url('admin/tahun-ajaran'))->with('error', 'Gagal memproses kenaikan kelas massal.');
        }

        $this->db->transCommit();
        ActivityAuditService::log($this->schoolId, 'akademik', 'penempatan_kelas', $toKelasId, 'promote_massal', "Memindahkan {$moved} siswa dari {$fromKelas['nama_kelas']} ke {$toKelas['nama_kelas']}", null, ['count' => $moved], $uid, null, $this->db);

        return redirect()->to(site_url('admin/tahun-ajaran'))
            ->with('success', "Berhasil memindahkan/menaikkan {$moved} siswa dari {$fromKelas['nama_kelas']} ke {$toKelas['nama_kelas']}.");
    }
}
