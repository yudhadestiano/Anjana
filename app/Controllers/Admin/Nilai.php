<?php

namespace App\Controllers\Admin;

class Nilai extends BaseAdminController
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
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));
        $kelasId    = (int) ($this->request->getGet('kelas_id') ?? 0);
        $q          = trim((string) ($this->request->getGet('q') ?? ''));
        $page       = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit      = 20;
        $offset     = ($page - 1) * $limit;

        $builder = $this->db->table('siswa s')
            ->select(
                's.id as siswa_id, s.nis, s.nama as nama_siswa, s.updated_at, k.nama_kelas, '
                . 'COUNT(n.id) as jumlah_mapel, AVG(n.nilai_akhir) as rata_rata, MAX(n.nilai_akhir) as nilai_tertinggi'
            )
            ->join(
                'penempatan_kelas pk',
                'pk.siswa_id = s.id AND pk.school_id = s.school_id' . ($selectedTa > 0 ? ' AND pk.tahun_ajaran_id = ' . (int) $selectedTa : ''),
                'left'
            )
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->join(
                'nilai_siswa n',
                'n.siswa_id = s.id AND n.school_id = s.school_id' . ($selectedTa > 0 ? ' AND n.tahun_ajaran_id = ' . (int) $selectedTa : ''),
                'left'
            )
            ->where('s.school_id', $this->schoolId)
            ->where('s.status', 'aktif')
            ->groupBy('s.id, s.nis, s.nama, s.updated_at, k.nama_kelas');

        if ($kelasId > 0) {
            $builder->where('pk.kelas_id', $kelasId);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('s.nis', $q)
                ->orLike('s.nama', $q)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('k.nama_kelas', 'ASC')
            ->orderBy('s.nama', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $kelasBuilder = $this->db->table('kelas')->where('school_id', $this->schoolId)->orderBy('nama_kelas', 'ASC');
        if ($selectedTa > 0) {
            $kelasBuilder->where('tahun_ajaran_id', $selectedTa);
        }
        $kelasList = $kelasBuilder->get()->getResultArray();

        $mapelList = $this->db->table('mata_pelajaran')
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama_mapel', 'ASC')
            ->get()
            ->getResultArray();

        $totalPages = max(1, (int) ceil($total / $limit));

        return view('admin/nilai/index', [
            'title'           => 'Rekap Data Nilai Siswa',
            'activeMenu'      => 'nilai',
            'items'           => $items,
            'tahunAjaranList' => $tahunAjaranList,
            'kelasList'       => $kelasList,
            'mapelList'       => $mapelList,
            'selectedTa'      => $selectedTa,
            'kelasId'         => $kelasId,
            'q'               => $q,
            'page'            => $page,
            'totalPages'      => $totalPages,
            'total'           => $total,
        ]);
    }

    public function updateKkm()
    {
        $kkmMap   = $this->request->getPost('kkm');
        $kkmMassal = trim((string) ($this->request->getPost('kkm_massal') ?? ''));

        if ($kkmMassal !== '') {
            if (! ctype_digit($kkmMassal) || (int) $kkmMassal < 0 || (int) $kkmMassal > 100) {
                return redirect()->back()->with('error', 'Nilai KKM standar massal harus berupa angka 0–100.');
            }
            $this->db->table('mata_pelajaran')
                ->where('school_id', $this->schoolId)
                ->update(['kkm' => (int) $kkmMassal]);

            return redirect()->to(site_url('admin/nilai'))->with('success', 'Master KKM seluruh mata pelajaran berhasil diset ke ' . (int) $kkmMassal . '.');
        }

        if (! is_array($kkmMap) || $kkmMap === []) {
            return redirect()->back()->with('error', 'Tidak ada data KKM yang dikirim.');
        }

        $this->db->transBegin();
        foreach ($kkmMap as $mapelId => $val) {
            $id  = (int) $mapelId;
            $str = trim((string) $val);
            if ($id <= 0 || ! ctype_digit($str) || (int) $str < 0 || (int) $str > 100) {
                $this->db->transRollback();

                return redirect()->back()->with('error', 'Setiap nilai KKM mata pelajaran wajib berupa angka bulat 0–100.');
            }
            $this->db->table('mata_pelajaran')
                ->where('id', $id)
                ->where('school_id', $this->schoolId)
                ->update(['kkm' => (int) $str]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Gagal menyimpan master KKM mata pelajaran.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('admin/nilai'))->with('success', 'Master KKM standar nilai berhasil diperbarui.');
    }

    public function detail(int $siswaId)
    {
        $siswa = $this->findOwned('siswa', $siswaId);
        if (! $siswa) {
            return redirect()->to(site_url('admin/nilai'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));

        $kelasAktif = null;
        if ($selectedTa > 0) {
            $kelasAktif = $this->db->table('penempatan_kelas pk')
                ->select('k.nama_kelas, g.id as wali_guru_id, g.nama as wali_kelas, g.nip as wali_nip, g.ttd_digital as wali_ttd')
                ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
                ->where('pk.school_id', $this->schoolId)
                ->where('pk.siswa_id', $siswaId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->get()
                ->getRowArray();
        }

        $nilaiBuilder = $this->db->table('nilai_siswa n')
            ->select('n.*, m.kode_mapel, m.nama_mapel, m.kkm, g.nama as nama_guru, ta.nama as ta_nama, ta.semester as ta_semester')
            ->join('mata_pelajaran m', 'm.id = n.mapel_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = n.tahun_ajaran_id', 'inner')
            ->join('guru g', 'g.id = n.guru_id', 'left')
            ->where('n.school_id', $this->schoolId)
            ->where('n.siswa_id', $siswaId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('m.nama_mapel', 'ASC');

        if ($selectedTa > 0) {
            $nilaiBuilder->where('n.tahun_ajaran_id', $selectedTa);
        }

        $nilaiList = $nilaiBuilder->get()->getResultArray();

        $nilaiAkhirs = [];
        foreach ($nilaiList as $row) {
            if ($row['nilai_akhir'] !== null) {
                $nilaiAkhirs[] = (float) $row['nilai_akhir'];
            }
        }
        $jumlahMapel = count($nilaiAkhirs);
        $rataRata    = $jumlahMapel > 0 ? round(array_sum($nilaiAkhirs) / $jumlahMapel, 2) : null;
        $tertinggi   = $jumlahMapel > 0 ? max($nilaiAkhirs) : null;

        return view('admin/nilai/detail', [
            'title'           => 'Detail Nilai — ' . $siswa['nama'],
            'activeMenu'      => 'nilai',
            'siswa'           => $siswa,
            'tahunAjaranList' => $tahunAjaranList,
            'selectedTa'      => $selectedTa,
            'kelasAktif'      => $kelasAktif,
            'nilaiList'       => $nilaiList,
            'jumlahMapel'     => $jumlahMapel,
            'rataRata'        => $rataRata,
            'tertinggi'       => $tertinggi,
        ]);
    }

    public function cetak(int $siswaId)
    {
        $siswa = $this->findOwned('siswa', $siswaId);
        if (! $siswa) {
            return redirect()->to(site_url('admin/nilai'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));

        $tahunCetak = $selectedTa > 0
            ? $this->findOwned('tahun_ajaran', $selectedTa)
            : $tahunAktif;

        if (! $tahunCetak && $tahunAktif) {
            $tahunCetak = $tahunAktif;
            $selectedTa = (int) $tahunAktif['id'];
        }

        $kelasAktif = null;
        if ($selectedTa > 0) {
            $kelasAktif = $this->db->table('penempatan_kelas pk')
                ->select('k.nama_kelas, g.id as wali_guru_id, g.nama as wali_kelas, g.nip as wali_nip, g.ttd_digital as wali_ttd, g.updated_at as wali_updated_at')
                ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
                ->where('pk.school_id', $this->schoolId)
                ->where('pk.siswa_id', $siswaId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->get()
                ->getRowArray();
        }

        $nilaiBuilder = $this->db->table('nilai_siswa n')
            ->select('n.*, m.kode_mapel, m.nama_mapel, m.kkm')
            ->join('mata_pelajaran m', 'm.id = n.mapel_id', 'inner')
            ->where('n.school_id', $this->schoolId)
            ->where('n.siswa_id', $siswaId)
            ->orderBy('m.nama_mapel', 'ASC');

        if ($selectedTa > 0) {
            $nilaiBuilder->where('n.tahun_ajaran_id', $selectedTa);
        }

        $nilaiList = $nilaiBuilder->get()->getResultArray();

        $tanggalRaw   = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $tanggalCetak = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) ? $tanggalRaw : date('Y-m-d');

        $signer = [
            'id'          => $kelasAktif['wali_guru_id'] ?? null,
            'nama'        => $kelasAktif['wali_kelas'] ?? '-',
            'nip'         => $kelasAktif['wali_nip'] ?? '-',
            'ttd_digital' => $kelasAktif['wali_ttd'] ?? null,
            'updated_at'  => $kelasAktif['wali_updated_at'] ?? null,
        ];

        $jabatanSigner = 'Wali Kelas ' . ($kelasAktif['nama_kelas'] ?? '');

        return view('rapor/cetak', [
            'siswa'         => $siswa,
            'kelasAktif'    => $kelasAktif,
            'tahunCetak'    => $tahunCetak,
            'selectedTa'    => $selectedTa,
            'nilaiList'     => $nilaiList,
            'tanggalCetak'  => $tanggalCetak,
            'signer'        => $signer,
            'jabatanSigner' => trim($jabatanSigner),
            'backUrl'       => site_url('admin/nilai/siswa/' . $siswaId . '?tahun_ajaran_id=' . $selectedTa),
        ]);
    }
}
