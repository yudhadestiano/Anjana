<?php

namespace App\Controllers\Admin;

class Jadwal extends BaseAdminController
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
        $hari       = (int) ($this->request->getGet('hari') ?? 0);

        if ($hari < 0 || $hari > 5) {
            $hari = 0;
        }

        $builder = $this->db->table('jadwal_pelajaran jp')
            ->select(
                'jp.*, p.tahun_ajaran_id, p.kelas_id, p.mapel_id, p.guru_id, '
                . 'ta.nama as ta_nama, ta.semester as ta_semester, '
                . 'k.nama_kelas, m.kode_mapel, m.nama_mapel, g.nama as nama_guru, g.nip'
            )
            ->join('pengajaran p', 'p.id = jp.pengajaran_id AND p.school_id = jp.school_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = p.tahun_ajaran_id', 'inner')
            ->join('kelas k', 'k.id = p.kelas_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
            ->join('guru g', 'g.id = p.guru_id', 'inner')
            ->where('jp.school_id', $this->schoolId)
            ->orderBy('jp.hari', 'ASC')
            ->orderBy('jp.jam_mulai', 'ASC')
            ->orderBy('k.nama_kelas', 'ASC');

        if ($selectedTa > 0) {
            $builder->where('p.tahun_ajaran_id', $selectedTa);
        }
        if ($kelasId > 0) {
            $builder->where('p.kelas_id', $kelasId);
        }
        if ($guruId > 0) {
            $builder->where('p.guru_id', $guruId);
        }
        if ($hari > 0) {
            $builder->where('jp.hari', $hari);
        }

        $items = $builder->get()->getResultArray();

        $groupedByDay = [];
        foreach (array_keys(daftar_hari_jadwal()) as $dayNum) {
            $groupedByDay[$dayNum] = [];
        }
        foreach ($items as $item) {
            $d = (int) $item['hari'];
            if (isset($groupedByDay[$d])) {
                $groupedByDay[$d][] = $item;
            }
        }

        $kelasAll = $this->db->table('kelas')
            ->where('school_id', $this->schoolId)
            ->orderBy('nama_kelas', 'ASC')
            ->get()
            ->getResultArray();

        $ruanganSeen    = [];
        $ruanganOptions = [];
        foreach ($kelasAll as $k) {
            if ($selectedTa > 0 && (int) $k['tahun_ajaran_id'] !== $selectedTa) {
                continue;
            }
            $rLabel = 'Ruang ' . trim((string) $k['nama_kelas']);
            if (! isset($ruanganSeen[$rLabel])) {
                $ruanganSeen[$rLabel] = true;
                $ruanganOptions[]     = $rLabel;
            }
        }
        if ($ruanganOptions === []) {
            foreach ($kelasAll as $k) {
                $rLabel = 'Ruang ' . trim((string) $k['nama_kelas']);
                if (! isset($ruanganSeen[$rLabel])) {
                    $ruanganSeen[$rLabel] = true;
                    $ruanganOptions[]     = $rLabel;
                }
            }
        }

        $guruAktif = $this->db->table('guru')
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        $pgBuilder = $this->db->table('pengajaran p')
            ->select('p.id, p.tahun_ajaran_id, k.nama_kelas, m.kode_mapel, m.nama_mapel, g.nama as nama_guru, ta.nama as ta_nama, ta.semester as ta_semester')
            ->join('kelas k', 'k.id = p.kelas_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
            ->join('guru g', 'g.id = p.guru_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = p.tahun_ajaran_id', 'inner')
            ->where('p.school_id', $this->schoolId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('k.nama_kelas', 'ASC')
            ->orderBy('m.nama_mapel', 'ASC');

        if ($selectedTa > 0) {
            $pgBuilder->where('p.tahun_ajaran_id', $selectedTa);
        }
        $pengajaranOptions = $pgBuilder->get()->getResultArray();

        return view('admin/jadwal/index', [
            'title'             => 'Schedule / Jadwal Pelajaran',
            'activeMenu'        => 'jadwal',
            'items'             => $items,
            'groupedByDay'      => $groupedByDay,
            'tahunAjaranList'   => $tahunAjaranList,
            'selectedTa'        => $selectedTa,
            'kelasId'           => $kelasId,
            'guruId'            => $guruId,
            'hari'              => $hari,
            'kelasAll'          => $kelasAll,
            'ruanganOptions'    => $ruanganOptions,
            'guruAktif'         => $guruAktif,
            'pengajaranOptions' => $pengajaranOptions,
        ]);
    }

    public function store()
    {
        return $this->saveSchedule(0);
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('jadwal_pelajaran', $id);
        if (! $existing) {
            return redirect()->back()->with('error', 'Data jadwal tidak ditemukan.');
        }

        return $this->saveSchedule($id);
    }

    public function delete(int $id)
    {
        $existing = $this->findOwned('jadwal_pelajaran', $id);
        if (! $existing) {
            return redirect()->back()->with('error', 'Data jadwal tidak ditemukan.');
        }

        $this->db->table('jadwal_pelajaran')->where('id', $id)->where('school_id', $this->schoolId)->delete();

        return redirect()->back()->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }

    private function saveSchedule(int $excludeId)
    {
        $rules = [
            'pengajaran_id' => 'required|is_natural_no_zero',
            'hari'          => [
                'rules'  => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[5]',
                'errors' => [
                    'greater_than_equal_to' => 'Hari hanya mendukung Senin s/d Jumat.',
                    'less_than_equal_to'    => 'Hari hanya mendukung Senin s/d Jumat.',
                ],
            ],
            'jam_mulai'     => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
            'jam_selesai'   => 'required|regex_match[/^([01]\d|2[0-3]):[0-5]\d$/]',
            'ruangan'       => 'permit_empty|max_length[60]',
            'catatan'       => 'permit_empty|max_length[200]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $pgId      = (int) $this->request->getPost('pengajaran_id');
        $hari      = (int) $this->request->getPost('hari');
        $mulai     = trim((string) $this->request->getPost('jam_mulai')) . ':00';
        $selesai   = trim((string) $this->request->getPost('jam_selesai')) . ':00';
        $ruangan   = trim((string) $this->request->getPost('ruangan'));
        $catatan   = trim((string) $this->request->getPost('catatan'));

        if ($selesai <= $mulai) {
            return redirect()->back()->withInput()->with('error', 'Jam selesai harus lebih besar daripada jam mulai.');
        }

        $pengajaran = $this->findOwned('pengajaran', $pgId);

        if (! $pengajaran) {
            return redirect()->back()->withInput()->with('error', 'Penugasan guru mapel tidak ditemukan.');
        }

        if ($ruangan !== '') {
            $validRooms = [];
            $kelasTa    = $this->db->table('kelas')
                ->select('nama_kelas')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', (int) $pengajaran['tahun_ajaran_id'])
                ->get()
                ->getResultArray();
            foreach ($kelasTa as $kt) {
                $nm           = trim((string) $kt['nama_kelas']);
                $validRooms[] = 'Ruang ' . $nm;
                $validRooms[] = $nm;
            }
            if (! in_array($ruangan, $validRooms, true)) {
                return redirect()->back()->withInput()->with('error', 'Ruangan harus dipilih dari daftar kelas yang tersedia.');
            }
        }

        $conflictMsg = $this->findConflict(
            (int) $pengajaran['tahun_ajaran_id'],
            (int) $pengajaran['kelas_id'],
            (int) $pengajaran['guru_id'],
            $hari,
            $mulai,
            $selesai,
            $ruangan,
            $excludeId
        );

        if ($conflictMsg !== null) {
            return redirect()->back()->withInput()->with('error', $conflictMsg);
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'school_id'     => $this->schoolId,
            'pengajaran_id' => $pgId,
            'hari'          => $hari,
            'jam_mulai'     => $mulai,
            'jam_selesai'   => $selesai,
            'ruangan'       => $ruangan !== '' ? $ruangan : null,
            'catatan'       => $catatan !== '' ? $catatan : null,
            'updated_at'    => $now,
        ];

        if ($excludeId === 0) {
            $payload['created_at'] = $now;
            $this->db->table('jadwal_pelajaran')->insert($payload);
            $msg = 'Jadwal pelajaran berhasil ditambahkan.';
        } else {
            $this->db->table('jadwal_pelajaran')->where('id', $excludeId)->where('school_id', $this->schoolId)->update($payload);
            $msg = 'Jadwal pelajaran berhasil diperbarui.';
        }

        return redirect()->to(site_url('admin/jadwal?tahun_ajaran_id=' . (int) $pengajaran['tahun_ajaran_id']))
            ->with('success', $msg);
    }

    private function findConflict(
        int $taId,
        int $kelasId,
        int $guruId,
        int $hari,
        string $mulai,
        string $selesai,
        string $ruangan,
        int $excludeId = 0
    ): ?string {
        $builder = $this->db->table('jadwal_pelajaran jp')
            ->select('jp.id, jp.jam_mulai, jp.jam_selesai, jp.ruangan, p.kelas_id, p.guru_id, k.nama_kelas, m.nama_mapel, g.nama as nama_guru')
            ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
            ->join('kelas k', 'k.id = p.kelas_id', 'inner')
            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
            ->join('guru g', 'g.id = p.guru_id', 'inner')
            ->where('jp.school_id', $this->schoolId)
            ->where('p.tahun_ajaran_id', $taId)
            ->where('jp.hari', $hari)
            ->where('jp.jam_mulai <', $selesai)
            ->where('jp.jam_selesai >', $mulai);

        if ($excludeId > 0) {
            $builder->where('jp.id !=', $excludeId);
        }

        $overlaps = $builder->get()->getResultArray();
        $dayName  = nama_hari_jadwal($hari);

        foreach ($overlaps as $row) {
            $slotText = format_jam_jadwal($row['jam_mulai']) . '–' . format_jam_jadwal($row['jam_selesai']);

            if ((int) $row['kelas_id'] === $kelasId) {
                return "Bentrok kelas: {$row['nama_kelas']} pada hari {$dayName} jam {$slotText} sudah terisi mapel {$row['nama_mapel']}.";
            }

            if ((int) $row['guru_id'] === $guruId) {
                return "Bentrok guru: {$row['nama_guru']} pada hari {$dayName} jam {$slotText} sudah mengajar di kelas {$row['nama_kelas']}.";
            }

            if (
                $ruangan !== ''
                && ! empty($row['ruangan'])
                && mb_strtolower(trim((string) $row['ruangan'])) === mb_strtolower($ruangan)
            ) {
                return "Bentrok ruangan: {$row['ruangan']} pada hari {$dayName} jam {$slotText} sudah digunakan kelas {$row['nama_kelas']}.";
            }
        }

        return null;
    }
}
