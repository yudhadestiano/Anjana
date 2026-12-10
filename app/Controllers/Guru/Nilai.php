<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;

class Nilai extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $tahunAjaranList = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $tahunAktif = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['is_aktif'] === 1) {
                $tahunAktif = $ta;
                break;
            }
        }

        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? ($tahunAjaranList[0]['id'] ?? 0)));
        $selectedTaRow = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['id'] === $selectedTa) {
                $selectedTaRow = $ta;
                break;
            }
        }

        $pengajaranList     = [];
        $selectedPengajaran = null;
        $siswaNilai         = [];

        if ($guru && $selectedTa > 0) {
            $pengajaranList = $db->table('pengajaran p')
                ->select('p.*, k.nama_kelas, m.kode_mapel, m.nama_mapel')
                ->join('kelas k', 'k.id = p.kelas_id', 'inner')
                ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                ->where('p.school_id', $schoolId)
                ->where('p.guru_id', (int) $guru['id'])
                ->where('p.tahun_ajaran_id', $selectedTa)
                ->orderBy('k.nama_kelas', 'ASC')
                ->orderBy('m.nama_mapel', 'ASC')
                ->get()
                ->getResultArray();

            $reqPgId = (int) ($this->request->getGet('pengajaran_id') ?? 0);
            foreach ($pengajaranList as $pg) {
                if ((int) $pg['id'] === $reqPgId) {
                    $selectedPengajaran = $pg;
                    break;
                }
            }
            if (! $selectedPengajaran && $pengajaranList !== []) {
                $selectedPengajaran = $pengajaranList[0];
            }

            if ($selectedPengajaran) {
                $mapelId = (int) $selectedPengajaran['mapel_id'];
                $kelasId = (int) $selectedPengajaran['kelas_id'];

                $siswaNilai = $db->table('penempatan_kelas pk')
                    ->select('s.id as siswa_id, s.nis, s.nama as nama_siswa, n.id as nilai_id, n.nilai_tugas, n.nilai_uts, n.nilai_uas, n.nilai_akhir, n.predikat, n.catatan')
                    ->join('siswa s', 's.id = pk.siswa_id', 'inner')
                    ->join(
                        'nilai_siswa n',
                        'n.siswa_id = s.id AND n.school_id = pk.school_id AND n.tahun_ajaran_id = ' . (int) $selectedTa . ' AND n.mapel_id = ' . (int) $mapelId,
                        'left'
                    )
                    ->where('pk.school_id', $schoolId)
                    ->where('pk.tahun_ajaran_id', $selectedTa)
                    ->where('pk.kelas_id', $kelasId)
                    ->where('s.school_id', $schoolId)
                    ->where('s.status', 'aktif')
                    ->orderBy('s.nama', 'ASC')
                    ->get()
                    ->getResultArray();
            }
        }

        $isReadOnly = ! $selectedTaRow || (int) $selectedTaRow['is_aktif'] !== 1;

        return view('guru/nilai/index', [
            'title'              => 'Input Nilai Siswa',
            'activeMenu'         => 'nilai',
            'guru'               => $guru,
            'tahunAjaranList'    => $tahunAjaranList,
            'selectedTa'         => $selectedTa,
            'selectedTaRow'      => $selectedTaRow,
            'pengajaranList'     => $pengajaranList,
            'selectedPengajaran' => $selectedPengajaran,
            'siswaNilai'         => $siswaNilai,
            'isReadOnly'         => $isReadOnly,
        ]);
    }

    public function simpan()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru         = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        $pengajaranId = (int) $this->request->getPost('pengajaran_id');

        $pengajaran = $db->table('pengajaran p')
            ->select('p.*, ta.is_aktif as ta_aktif')
            ->join('tahun_ajaran ta', 'ta.id = p.tahun_ajaran_id', 'inner')
            ->where('p.id', $pengajaranId)
            ->where('p.school_id', $schoolId)
            ->get()
            ->getRowArray();

        // Anti-IDOR: pastikan guru hanya bisa menyimpan nilai untuk pengajaran miliknya sendiri
        if (! $guru || ! $pengajaran || (int) $pengajaran['guru_id'] !== (int) $guru['id']) {
            return $this->response->setStatusCode(403)->setBody(view('errors/forbidden', ['role' => 'guru']));
        }

        // Tahun ajaran nonaktif bersifat arsip (read-only)
        if ((int) $pengajaran['ta_aktif'] !== 1) {
            return redirect()->back()->with('error', 'Tahun ajaran ini sudah nonaktif (arsip). Nilai tidak dapat diubah.');
        }

        $nilaiInput = $this->request->getPost('nilai');
        if (! is_array($nilaiInput) || $nilaiInput === []) {
            return redirect()->back()->with('error', 'Tidak ada data nilai yang dikirim.');
        }

        $taId    = (int) $pengajaran['tahun_ajaran_id'];
        $kelasId = (int) $pengajaran['kelas_id'];
        $mapelId = (int) $pengajaran['mapel_id'];
        $guruId  = (int) $guru['id'];
        $backUrl = site_url('guru/nilai?tahun_ajaran_id=' . $taId . '&pengajaran_id=' . $pengajaranId);

        // Daftar siswa sah pada kelas, tahun ajaran, dan sekolah ini
        $validRows = $db->table('penempatan_kelas')
            ->select('siswa_id')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('kelas_id', $kelasId)
            ->get()
            ->getResultArray();

        $allowedSiswa = [];
        foreach ($validRows as $vr) {
            $allowedSiswa[(int) $vr['siswa_id']] = true;
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();
        $savedCount = 0;

        foreach ($nilaiInput as $rawSiswaId => $comp) {
            $siswaId = (int) $rawSiswaId;
            if (! isset($allowedSiswa[$siswaId]) || ! is_array($comp)) {
                $db->transRollback();

                return redirect()->to($backUrl)->with('error', 'Terdapat siswa yang tidak terdaftar di kelas ini.');
            }

            $tugas = $this->parseScore($comp['tugas'] ?? null);
            $uts   = $this->parseScore($comp['uts'] ?? null);
            $uas   = $this->parseScore($comp['uas'] ?? null);

            if ($tugas === false || $uts === false || $uas === false) {
                $db->transRollback();

                return redirect()->to($backUrl)->withInput()->with('error', 'Nilai harus berupa angka pada rentang 0 sampai 100.');
            }

            $catatanRaw = trim((string) ($comp['catatan'] ?? ''));
            $catatan    = $catatanRaw !== '' ? mb_substr($catatanRaw, 0, 255) : null;

            [$nilaiAkhir, $predikat] = $this->computeFinalAndPredicate($tugas, $uts, $uas);

            $existing = $db->table('nilai_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('mapel_id', $mapelId)
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();

            if ($existing) {
                $db->table('nilai_siswa')->where('id', (int) $existing['id'])->where('school_id', $schoolId)->update([
                    'kelas_id'    => $kelasId,
                    'guru_id'     => $guruId,
                    'nilai_tugas' => $tugas,
                    'nilai_uts'   => $uts,
                    'nilai_uas'   => $uas,
                    'nilai_akhir' => $nilaiAkhir,
                    'predikat'    => $predikat,
                    'catatan'     => $catatan,
                    'updated_at'  => $now,
                ]);
                $savedCount++;
            } elseif ($tugas !== null || $uts !== null || $uas !== null || $catatan !== null) {
                $db->table('nilai_siswa')->insert([
                    'school_id'       => $schoolId,
                    'tahun_ajaran_id' => $taId,
                    'kelas_id'        => $kelasId,
                    'mapel_id'        => $mapelId,
                    'siswa_id'        => $siswaId,
                    'guru_id'         => $guruId,
                    'nilai_tugas'     => $tugas,
                    'nilai_uts'       => $uts,
                    'nilai_uas'       => $uas,
                    'nilai_akhir'     => $nilaiAkhir,
                    'predikat'        => $predikat,
                    'catatan'         => $catatan,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $savedCount++;
            }
        }

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal menyimpan nilai siswa.');
        }

        $db->transCommit();

        return redirect()->to(site_url('guru/nilai?tahun_ajaran_id=' . $taId . '&pengajaran_id=' . $pengajaranId))
            ->with('success', "Nilai untuk $savedCount siswa berhasil disimpan.");
    }

    /**
     * @return float|null|false false jika tidak valid, null jika kosong, float jika 0..100
     */
    private function parseScore($raw): float|null|false
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }
        if (! is_numeric($str)) {
            return false;
        }
        $val = round((float) $str, 2);
        if ($val < 0.0 || $val > 100.0) {
            return false;
        }

        return $val;
    }

    /**
     * @return array{0: ?float, 1: ?string}
     */
    private function computeFinalAndPredicate(?float $tugas, ?float $uts, ?float $uas): array
    {
        if ($tugas !== null && $uts !== null && $uas !== null) {
            $akhir = round((0.30 * $tugas) + (0.30 * $uts) + (0.40 * $uas), 2);
        } else {
            $filled = array_values(array_filter([$tugas, $uts, $uas], static fn ($v) => $v !== null));
            if ($filled === []) {
                return [null, null];
            }
            $akhir = round(array_sum($filled) / count($filled), 2);
        }

        $predikat = $akhir >= 90.0
            ? 'A'
            : ($akhir >= 80.0 ? 'B' : ($akhir >= 70.0 ? 'C' : 'D'));

        return [$akhir, $predikat];
    }

    public function cetakSiswa(int $siswaId)
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/nilai'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $siswa = $db->table('siswa')->where('id', $siswaId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $siswa) {
            return redirect()->to(site_url('guru/nilai'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));

        $tahunCetak = $selectedTa > 0
            ? $db->table('tahun_ajaran')->where('id', $selectedTa)->where('school_id', $schoolId)->get()->getRowArray()
            : $tahunAktif;

        if (! $tahunCetak && $tahunAktif) {
            $tahunCetak = $tahunAktif;
            $selectedTa = (int) $tahunAktif['id'];
        }

        $kelasAktif = null;
        if ($selectedTa > 0) {
            $kelasAktif = $db->table('penempatan_kelas pk')
                ->select('pk.kelas_id, k.nama_kelas, k.wali_kelas_guru_id')
                ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                ->where('pk.school_id', $schoolId)
                ->where('pk.siswa_id', $siswaId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->get()
                ->getRowArray();
        }

        // Anti-IDOR: guru yang menerbitkan harus wali kelas atau pengajar kelas siswa tsb pada TA & sekolah berjalan
        $authorized = false;
        if ($kelasAktif) {
            $guruId  = (int) $guru['id'];
            $kelasId = (int) $kelasAktif['kelas_id'];

            if ((int) ($kelasAktif['wali_kelas_guru_id'] ?? 0) === $guruId) {
                $authorized = true;
            } else {
                $teachesClass = $db->table('pengajaran')
                    ->where('school_id', $schoolId)
                    ->where('tahun_ajaran_id', $selectedTa)
                    ->where('kelas_id', $kelasId)
                    ->where('guru_id', $guruId)
                    ->countAllResults();
                $authorized = $teachesClass > 0;
            }
        }

        if (! $authorized) {
            return $this->response->setStatusCode(403)->setBody('Anda tidak berhak menerbitkan rekap nilai siswa ini.');
        }

        $nilaiList = $db->table('nilai_siswa n')
            ->select('n.*, m.kode_mapel, m.nama_mapel, m.kkm')
            ->join('mata_pelajaran m', 'm.id = n.mapel_id', 'inner')
            ->where('n.school_id', $schoolId)
            ->where('n.siswa_id', $siswaId)
            ->where('n.tahun_ajaran_id', $selectedTa)
            ->orderBy('m.nama_mapel', 'ASC')
            ->get()
            ->getResultArray();

        $tanggalRaw   = trim((string) ($this->request->getGet('tanggal') ?? ''));
        $tanggalCetak = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalRaw) ? $tanggalRaw : date('Y-m-d');

        $isWali        = $kelasAktif && (int) ($kelasAktif['wali_kelas_guru_id'] ?? 0) === (int) $guru['id'];
        $jabatanSigner = $isWali
            ? 'Wali Kelas ' . ($kelasAktif['nama_kelas'] ?? '')
            : 'Guru Penerbit (' . ($kelasAktif['nama_kelas'] ?? '') . ')';

        return view('rapor/cetak', [
            'siswa'         => $siswa,
            'kelasAktif'    => $kelasAktif,
            'tahunCetak'    => $tahunCetak,
            'selectedTa'    => $selectedTa,
            'nilaiList'     => $nilaiList,
            'tanggalCetak'  => $tanggalCetak,
            'signer'        => [
                'id'          => (int) $guru['id'],
                'nama'        => $guru['nama'],
                'nip'         => $guru['nip'] ?? '-',
                'ttd_digital' => $guru['ttd_digital'] ?? null,
                'updated_at'  => $guru['updated_at'] ?? null,
            ],
            'jabatanSigner' => trim($jabatanSigner),
            'backUrl'       => site_url('guru/nilai?tahun_ajaran_id=' . $selectedTa),
        ]);
    }
}
