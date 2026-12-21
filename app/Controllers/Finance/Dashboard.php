<?php

namespace App\Controllers\Finance;

class Dashboard extends BaseFinanceController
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
        $tahunKal   = (int) ($this->request->getGet('tahun') ?? date('Y'));
        $bulanIni   = (int) date('n');

        // 1. Pemasukan SPP & Uang Masuk (sesuai tahun ajaran, kecualikan tagihan dibatalkan)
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

        $totalTagihan   = (float) ($payAgg['total_tagihan'] ?? 0);
        $totalPemasukan = (float) ($payAgg['total_terbayar'] ?? 0);
        $totalTunggakan = max(0.0, $totalTagihan - $totalPemasukan);

        $statusBuilder = $this->db->table('tagihan_siswa')
            ->select('status_pembayaran, COUNT(*) as jml')
            ->where('school_id', $this->schoolId)
            ->where('status_pembayaran !=', 'dibatalkan')
            ->groupBy('status_pembayaran');
        if ($selectedTa > 0) {
            $statusBuilder->where('tahun_ajaran_id', $selectedTa);
        }
        $statusPembayaran = ['lunas' => 0, 'sebagian' => 0, 'belum_bayar' => 0];
        foreach ($statusBuilder->get()->getResultArray() as $sr) {
            $statusPembayaran[$sr['status_pembayaran']] = (int) $sr['jml'];
        }

        // 2. Realisasi Gaji Guru (Bulan Berjalan & Tahunan)
        $totalGuruAktif = $this->db->table('guru')->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults();
        $gajiBulanRow   = $this->db->table('penggajian_guru')
            ->select('COUNT(DISTINCT guru_id) as jml_guru, SUM(total_dibayar) as total')
            ->where('school_id', $this->schoolId)
            ->where('bulan', $bulanIni)
            ->where('tahun', $tahunKal)
            ->where('status', 'dibayar')
            ->get()
            ->getRowArray();
        $guruSudahGaji  = (int) ($gajiBulanRow['jml_guru'] ?? 0);
        $guruBelumGaji  = max(0, $totalGuruAktif - $guruSudahGaji);
        $persenGaji     = $totalGuruAktif > 0 ? round(($guruSudahGaji / $totalGuruAktif) * 100, 1) : 0.0;

        $totalGajiTahun = (float) ($this->db->table('penggajian_guru')
            ->selectSum('total_dibayar', 'total')
            ->where('school_id', $this->schoolId)
            ->where('tahun', $tahunKal)
            ->where('status', 'dibayar')
            ->get()
            ->getRowArray()['total'] ?? 0);

        // 3. Pengeluaran Sekolah (OPEX & CAPEX untuk tahun kalender)
        $expRows = $this->db->table('pengeluaran_sekolah')
            ->select('kategori, COUNT(*) as jml, SUM(nominal) as total')
            ->where('school_id', $this->schoolId)
            ->where('YEAR(tanggal_transaksi)', $tahunKal)
            ->where('status', 'valid')
            ->groupBy('kategori')
            ->get()
            ->getResultArray();

        $totalOpex  = 0.0;
        $countOpex  = 0;
        $totalCapex = 0.0;
        $countCapex = 0;
        foreach ($expRows as $er) {
            if ($er['kategori'] === 'opex') {
                $totalOpex = (float) $er['total'];
                $countOpex = (int) $er['jml'];
            } elseif ($er['kategori'] === 'capex') {
                $totalCapex = (float) $er['total'];
                $countCapex = (int) $er['jml'];
            }
        }

        $totalPengeluaran = $totalGajiTahun + $totalOpex + $totalCapex;
        $netCashflow      = $totalPemasukan - $totalPengeluaran;

        // 4. Arus Kas Bulanan (Jan-Des): Pemasukan SPP vs Pengeluaran (Gaji + OPEX + CAPEX)
        $monthlyIn  = array_fill(1, 12, 0.0);
        $monthlyOut = array_fill(1, 12, 0.0);

        $inRows = $this->db->table('pembayaran_transaksi')
            ->select('MONTH(tanggal_bayar) as bln, SUM(jumlah_bayar) as total')
            ->where('school_id', $this->schoolId)
            ->where('status', 'valid')
            ->where('YEAR(tanggal_bayar)', $tahunKal)
            ->groupBy('MONTH(tanggal_bayar)')
            ->get()
            ->getResultArray();
        foreach ($inRows as $r) {
            $m = (int) $r['bln'];
            if ($m >= 1 && $m <= 12) {
                $monthlyIn[$m] += (float) $r['total'];
            }
        }

        $gajiM = $this->db->table('penggajian_guru')
            ->select('bulan as bln, SUM(total_dibayar) as total')
            ->where('school_id', $this->schoolId)
            ->where('status', 'dibayar')
            ->where('tahun', $tahunKal)
            ->groupBy('bulan')
            ->get()
            ->getResultArray();
        foreach ($gajiM as $r) {
            $m = (int) $r['bln'];
            if ($m >= 1 && $m <= 12) {
                $monthlyOut[$m] += (float) $r['total'];
            }
        }

        $expM = $this->db->table('pengeluaran_sekolah')
            ->select('MONTH(tanggal_transaksi) as bln, SUM(nominal) as total')
            ->where('school_id', $this->schoolId)
            ->where('status', 'valid')
            ->where('YEAR(tanggal_transaksi)', $tahunKal)
            ->groupBy('MONTH(tanggal_transaksi)')
            ->get()
            ->getResultArray();
        foreach ($expM as $r) {
            $m = (int) $r['bln'];
            if ($m >= 1 && $m <= 12) {
                $monthlyOut[$m] += (float) $r['total'];
            }
        }

        // 5. Aktivitas SPP & Pengeluaran Terbaru
        $recentSpp = $this->db->table('pembayaran_transaksi p')
            ->select('p.kode_transaksi, p.tanggal_bayar, p.jumlah_bayar, p.metode_bayar, p.tagihan_id, s.nama as nama_siswa, t.keterangan')
            ->join('tagihan_siswa t', 't.id = p.tagihan_id', 'inner')
            ->join('siswa s', 's.id = p.siswa_id', 'inner')
            ->where('p.school_id', $this->schoolId)
            ->where('p.status', 'valid')
            ->orderBy('p.id', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        $recentExp = $this->db->table('pengeluaran_sekolah')
            ->select('kode_pengeluaran, kategori, judul, nominal, tanggal_transaksi')
            ->where('school_id', $this->schoolId)
            ->where('status', 'valid')
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('finance/dashboard', [
            'title'            => 'Dashboard Finance Sekolah',
            'activeMenu'       => 'dashboard',
            'tahunAjaranList'  => $tahunAjaranList,
            'selectedTa'       => $selectedTa,
            'tahunKal'         => $tahunKal,
            'bulanIni'         => $bulanIni,
            'totalTagihan'     => $totalTagihan,
            'totalPemasukan'   => $totalPemasukan,
            'totalTunggakan'   => $totalTunggakan,
            'statusPembayaran' => $statusPembayaran,
            'totalGuruAktif'   => $totalGuruAktif,
            'guruSudahGaji'    => $guruSudahGaji,
            'guruBelumGaji'    => $guruBelumGaji,
            'persenGaji'       => $persenGaji,
            'totalGajiTahun'   => $totalGajiTahun,
            'totalOpex'        => $totalOpex,
            'countOpex'        => $countOpex,
            'totalCapex'       => $totalCapex,
            'countCapex'       => $countCapex,
            'totalPengeluaran' => $totalPengeluaran,
            'netCashflow'      => $netCashflow,
            'monthlyIn'        => array_values($monthlyIn),
            'monthlyOut'       => array_values($monthlyOut),
            'recentSpp'        => $recentSpp,
            'recentExp'        => $recentExp,
        ]);
    }

    public function laporanCetak()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        $tahunKal   = max(2020, min(2100, (int) ($this->request->getGet('tahun') ?? date('Y'))));

        $report = (new \App\Libraries\FinanceBillingService($this->db))->getCashflowSummaryReport($this->schoolId, $selectedTa, $tahunKal);

        return view('finance/laporan_cetak', [
            'title'      => 'Laporan Arus Kas Keuangan Tahun ' . $tahunKal,
            'profil'     => profil_sekolah(true),
            'capUrl'     => sekolah_cap_url(),
            'report'     => $report,
            'selectedTa' => $selectedTa,
            'tahunKal'   => $tahunKal,
            'backUrl'    => site_url('finance/dashboard?tahun_ajaran_id=' . $selectedTa . '&tahun=' . $tahunKal),
        ]);
    }

    public function exportLaporanCsv()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($this->request->getGet('tahun_ajaran_id') ?? ($tahunAktif['id'] ?? 0));
        $tahunKal   = max(2020, min(2100, (int) ($this->request->getGet('tahun') ?? date('Y'))));

        $svc    = new \App\Libraries\FinanceBillingService($this->db);
        $report = $svc->getCashflowSummaryReport($this->schoolId, $selectedTa, $tahunKal);
        $csv    = $svc->buildCashflowCsv($report);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="arus_kas_sekolah_' . $tahunKal . '.csv"')
            ->setBody($csv);
    }
}
