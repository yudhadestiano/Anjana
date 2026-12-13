<?php

namespace App\Controllers\Admin;

class Dashboard extends BaseAdminController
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

        $selectedTaRow = null;
        foreach ($tahunAjaranList as $ta) {
            if ((int) $ta['id'] === $selectedTa) {
                $selectedTaRow = $ta;
                break;
            }
        }

        $totalSiswaAktif = $this->db->table('siswa')->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults();
        $totalSiswaArsip = $this->db->table('siswa')->where('school_id', $this->schoolId)->where('status !=', 'aktif')->countAllResults();
        $totalGuru       = $this->db->table('guru')->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults();
        $totalMapel      = $this->db->table('mata_pelajaran')->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults();

        $totalKelas      = 0;
        $totalPengajaran = 0;
        $kelasTanpaWali  = 0;
        $siswaBelumKelas = 0;
        $kelasRingkasan  = [];

        if ($selectedTa > 0) {
            $totalKelas = $this->db->table('kelas')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $selectedTa)
                ->countAllResults();

            $kelasTanpaWali = $this->db->table('kelas')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $selectedTa)
                ->where('wali_kelas_guru_id IS NULL', null, false)
                ->countAllResults();

            $totalPengajaran = $this->db->table('pengajaran')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $selectedTa)
                ->countAllResults();

            $siswaDitempatkan = $this->db->table('penempatan_kelas pk')
                ->join('siswa s', 's.id = pk.siswa_id', 'inner')
                ->where('pk.school_id', $this->schoolId)
                ->where('pk.tahun_ajaran_id', $selectedTa)
                ->where('s.status', 'aktif')
                ->countAllResults();
            $siswaBelumKelas = max(0, $totalSiswaAktif - $siswaDitempatkan);

            $kelasRingkasan = $this->db->table('kelas k')
                ->select('k.id, k.nama_kelas, g.nama as wali_kelas, COUNT(DISTINCT pk.siswa_id) as jumlah_siswa, AVG(n.nilai_akhir) as rata_nilai')
                ->join('guru g', 'g.id = k.wali_kelas_guru_id AND g.school_id = k.school_id', 'left')
                ->join('penempatan_kelas pk', 'pk.kelas_id = k.id AND pk.tahun_ajaran_id = ' . (int) $selectedTa . ' AND pk.school_id = k.school_id', 'left')
                ->join('nilai_siswa n', 'n.kelas_id = k.id AND n.tahun_ajaran_id = ' . (int) $selectedTa . ' AND n.school_id = k.school_id', 'left')
                ->where('k.school_id', $this->schoolId)
                ->where('k.tahun_ajaran_id', $selectedTa)
                ->groupBy('k.id, k.nama_kelas, g.nama')
                ->orderBy('k.nama_kelas', 'ASC')
                ->get()
                ->getResultArray();
        }

        // Statistik Pembayaran (kecualikan tagihan dibatalkan)
        $payBuilder = $this->db->table('tagihan_siswa')
            ->where('school_id', $this->schoolId)
            ->where('status_pembayaran !=', 'dibatalkan');
        if ($selectedTa > 0) {
            $payBuilder->where('tahun_ajaran_id', $selectedTa);
        }
        $payAgg = $payBuilder
            ->selectSum('nominal_tagihan', 'total_tagihan')
            ->selectSum('total_terbayar', 'total_terbayar')
            ->get()
            ->getRowArray();

        $totalTagihanNominal  = (float) ($payAgg['total_tagihan'] ?? 0);
        $totalTerbayarNominal = (float) ($payAgg['total_terbayar'] ?? 0);
        $totalTunggakan       = max(0.0, $totalTagihanNominal - $totalTerbayarNominal);
        $persenPelunasan      = $totalTagihanNominal > 0
            ? round(($totalTerbayarNominal / $totalTagihanNominal) * 100, 1)
            : 0.0;

        $statusBuilder = $this->db->table('tagihan_siswa')
            ->select('status_pembayaran, COUNT(*) as jumlah')
            ->where('school_id', $this->schoolId)
            ->where('status_pembayaran !=', 'dibatalkan')
            ->groupBy('status_pembayaran');
        if ($selectedTa > 0) {
            $statusBuilder->where('tahun_ajaran_id', $selectedTa);
        }
        $statusRows = $statusBuilder->get()->getResultArray();
        $statusPembayaran = ['lunas' => 0, 'sebagian' => 0, 'belum_bayar' => 0];
        foreach ($statusRows as $sr) {
            $statusPembayaran[$sr['status_pembayaran']] = (int) $sr['jumlah'];
        }

        // Pendapatan per bulan (tahun berjalan)
        $tahunKalender = (int) date('Y');
        $monthlyRows   = $this->db->table('pembayaran_transaksi')
            ->select('MONTH(tanggal_bayar) as bln, SUM(jumlah_bayar) as total')
            ->where('school_id', $this->schoolId)
            ->where('status', 'valid')
            ->where('YEAR(tanggal_bayar)', $tahunKalender)
            ->groupBy('MONTH(tanggal_bayar)')
            ->get()
            ->getResultArray();
        $monthlyRevenue = array_fill(1, 12, 0.0);
        foreach ($monthlyRows as $mr) {
            $m = (int) $mr['bln'];
            if ($m >= 1 && $m <= 12) {
                $monthlyRevenue[$m] = (float) $mr['total'];
            }
        }

        // Statistik Nilai & Predikat
        $nilaiBuilder = $this->db->table('nilai_siswa')
            ->select('AVG(nilai_akhir) as rata, COUNT(DISTINCT siswa_id) as jml_siswa')
            ->where('school_id', $this->schoolId);
        if ($selectedTa > 0) {
            $nilaiBuilder->where('tahun_ajaran_id', $selectedTa);
        }
        $nilaiAgg = $nilaiBuilder->get()->getRowArray();
        $rataRataNilai      = $nilaiAgg && $nilaiAgg['rata'] !== null ? round((float) $nilaiAgg['rata'], 2) : null;
        $jumlahSiswaDinilai = (int) ($nilaiAgg['jml_siswa'] ?? 0);

        $predBuilder = $this->db->table('nilai_siswa')
            ->select('predikat, COUNT(*) as jumlah')
            ->where('school_id', $this->schoolId)
            ->where('predikat IS NOT NULL', null, false)
            ->groupBy('predikat');
        if ($selectedTa > 0) {
            $predBuilder->where('tahun_ajaran_id', $selectedTa);
        }
        $predRows       = $predBuilder->get()->getResultArray();
        $predikatCounts = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
        foreach ($predRows as $pr) {
            $p = (string) $pr['predikat'];
            if (isset($predikatCounts[$p])) {
                $predikatCounts[$p] = (int) $pr['jumlah'];
            }
        }

        // Ulang tahun siswa bulan ini
        $bulanIni = (int) date('n');
        $ulangTahun = $this->db->table('siswa s')
            ->select('s.id, s.nama, s.tanggal_lahir, s.updated_at, k.nama_kelas')
            ->join(
                'penempatan_kelas pk',
                'pk.siswa_id = s.id AND pk.school_id = s.school_id' . ($selectedTa > 0 ? ' AND pk.tahun_ajaran_id = ' . (int) $selectedTa : ''),
                'left'
            )
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = s.school_id', 'left')
            ->where('s.school_id', $this->schoolId)
            ->where('s.status', 'aktif')
            ->where('MONTH(s.tanggal_lahir)', $bulanIni)
            ->orderBy('DAY(s.tanggal_lahir)', 'ASC')
            ->limit(15)
            ->get()
            ->getResultArray();

        return view('admin/dashboard', [
            'title'                => 'Dashboard Admin',
            'activeMenu'           => 'dashboard',
            'tahunAjaranList'      => $tahunAjaranList,
            'tahunAktif'           => $tahunAktif,
            'selectedTa'           => $selectedTa,
            'selectedTaRow'        => $selectedTaRow,
            'totalSiswaAktif'      => $totalSiswaAktif,
            'totalSiswaArsip'      => $totalSiswaArsip,
            'totalGuru'            => $totalGuru,
            'totalMapel'           => $totalMapel,
            'totalKelas'           => $totalKelas,
            'totalPengajaran'      => $totalPengajaran,
            'kelasTanpaWali'       => $kelasTanpaWali,
            'siswaBelumKelas'      => $siswaBelumKelas,
            'totalTagihanNominal'  => $totalTagihanNominal,
            'totalTerbayarNominal' => $totalTerbayarNominal,
            'totalTunggakan'       => $totalTunggakan,
            'persenPelunasan'      => $persenPelunasan,
            'statusPembayaran'     => $statusPembayaran,
            'monthlyRevenue'       => array_values($monthlyRevenue),
            'tahunKalender'        => $tahunKalender,
            'rataRataNilai'        => $rataRataNilai,
            'jumlahSiswaDinilai'   => $jumlahSiswaDinilai,
            'predikatCounts'       => $predikatCounts,
            'kelasRingkasan'       => $kelasRingkasan,
            'ulangTahun'           => $ulangTahun,
            'bulanIni'             => $bulanIni,
        ]);
    }
}
