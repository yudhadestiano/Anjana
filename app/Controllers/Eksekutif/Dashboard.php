<?php

namespace App\Controllers\Eksekutif;

use App\Controllers\BaseController;

/**
 * Dashboard Eksekutif Terpadu (Read-Only + Approval Izin) untuk Kepala Sekolah & Pengurus Yayasan.
 */
class Dashboard extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $role     = (string) session()->get('role');
        $profil   = profil_sekolah(true);

        $tahunAktif = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $taId = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $totalSiswaAktif = (int) $db->table('siswa')->where('school_id', $schoolId)->where('status', 'aktif')->countAllResults();
        $totalGuruAktif  = (int) $db->table('guru')->where('school_id', $schoolId)->where('status', 'aktif')->countAllResults();
        $totalKelas      = $taId > 0
            ? (int) $db->table('kelas')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->countAllResults()
            : 0;

        // Ringkasan Keuangan (Penerimaan SPP/PPDB vs Pengeluaran OPEX/CAPEX & Gaji)
        $totalMasuk = 0.0;
        $totalTunggak = 0.0;
        $totalKeluar  = 0.0;
        $totalGaji    = 0.0;

        if ($db->tableExists('pembayaran_penerimaan')) {
            $rowMasuk = $db->table('pembayaran_penerimaan')
                ->selectSum('total_diterima', 'tot')
                ->where('school_id', $schoolId)
                ->where('status_verifikasi', 'verified')
                ->get()
                ->getRowArray();
            $totalMasuk = (float) ($rowMasuk['tot'] ?? 0);
        }

        if ($db->tableExists('tagihan_siswa')) {
            $rowTunggak = $db->table('tagihan_siswa')
                ->select('SUM(GREATEST(0, nominal_tagihan - total_terbayar)) as tunggakan', false)
                ->where('school_id', $schoolId)
                ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
                ->get()
                ->getRowArray();
            $totalTunggak = (float) ($rowTunggak['tunggakan'] ?? 0);
        }

        if ($db->tableExists('pengeluaran_sekolah')) {
            $rowOut = $db->table('pengeluaran_sekolah')
                ->selectSum('nominal', 'tot')
                ->where('school_id', $schoolId)
                ->where('status', 'valid')
                ->get()
                ->getRowArray();
            $totalKeluar = (float) ($rowOut['tot'] ?? 0);
        }

        if ($db->tableExists('penggajian_guru')) {
            $rowGaji = $db->table('penggajian_guru')
                ->selectSum('total_dibayar', 'tot')
                ->where('school_id', $schoolId)
                ->where('status', 'dibayar')
                ->get()
                ->getRowArray();
            $totalGaji = (float) ($rowGaji['tot'] ?? 0);
        }

        // Ringkasan PPDB
        $ppdbTotal    = (int) $db->table('ppdb_applicants')->where('school_id', $schoolId)->where('status !=', 'draft')->countAllResults();
        $ppdbAccepted = (int) $db->table('ppdb_applicants')->where('school_id', $schoolId)->whereIn('status', ['accepted', 're_registration'])->countAllResults();

        // Ringkasan Nilai Akademik
        $avgNilaiRow = $taId > 0
            ? $db->table('nilai_siswa')->selectAvg('nilai_akhir', 'rata')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->get()->getRowArray()
            : ['rata' => null];
        $rataNilai = $avgNilaiRow && $avgNilaiRow['rata'] !== null ? round((float) $avgNilaiRow['rata'], 2) : null;

        // Ringkasan Presensi Guru Bulan Berjalan
        $startMonth = date('Y-m-01');
        $endMonth   = date('Y-m-t');
        $hadirBulan = $db->tableExists('presensi_guru')
            ? (int) $db->table('presensi_guru')->where('school_id', $schoolId)->where('tanggal >=', $startMonth)->where('tanggal <=', $endMonth)->whereIn('status', ['hadir', 'terlambat'])->countAllResults()
            : 0;
        $izinPending = $db->tableExists('presensi_guru_izin')
            ? $db->table('presensi_guru_izin iz')
                ->select('iz.*, g.nama as nama_guru')
                ->join('guru g', 'g.id = iz.guru_id AND g.school_id = iz.school_id', 'inner')
                ->where('iz.school_id', $schoolId)
                ->where('iz.status', 'pending')
                ->orderBy('iz.id', 'DESC')
                ->limit(10)
                ->get()
                ->getResultArray()
            : [];

        // Jejak Audit Terbaru
        $auditLogs = $db->tableExists('activity_audit_logs')
            ? $db->table('activity_audit_logs')->where('school_id', $schoolId)->orderBy('id', 'DESC')->limit(12)->get()->getResultArray()
            : [];

        return view('eksekutif/dashboard', [
            'title'           => $role === 'yayasan' ? 'Dashboard Pengurus Yayasan' : 'Dashboard Kepala Sekolah',
            'activeMenu'      => 'dashboard',
            'role'            => $role,
            'profil'          => $profil,
            'tahunAktif'      => $tahunAktif,
            'totalSiswaAktif' => $totalSiswaAktif,
            'totalGuruAktif'  => $totalGuruAktif,
            'totalKelas'      => $totalKelas,
            'totalMasuk'      => $totalMasuk,
            'totalTunggak'    => $totalTunggak,
            'totalKeluar'     => $totalKeluar,
            'totalGaji'       => $totalGaji,
            'ppdbTotal'       => $ppdbTotal,
            'ppdbAccepted'    => $ppdbAccepted,
            'rataNilai'       => $rataNilai,
            'hadirBulan'      => $hadirBulan,
            'izinPending'     => $izinPending,
            'auditLogs'       => $auditLogs,
        ]);
    }

    /**
     * Laporan Eksekutif Bulanan 1 Halaman A4 siap cetak untuk Rapat Kepala Sekolah & Yayasan.
     */
    public function cetakLaporan()
    {
        $db       = \Config\Database::connect();
        $schoolId = $this->currentSchoolId();
        $profil   = profil_sekolah(true);

        $bulan = max(1, min(12, (int) ($this->request->getGet('bulan') ?? date('n'))));
        $tahun = max(2020, min(2040, (int) ($this->request->getGet('tahun') ?? date('Y'))));
        $start = sprintf('%04d-%02d-01', $tahun, $bulan);
        $end   = date('Y-m-t', strtotime($start));

        $tahunAktif = $db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $taId = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $totalSiswa = (int) $db->table('siswa')->where('school_id', $schoolId)->where('status', 'aktif')->countAllResults();
        $totalGuru  = (int) $db->table('guru')->where('school_id', $schoolId)->where('status', 'aktif')->countAllResults();
        $totalKelas = $taId > 0
            ? (int) $db->table('kelas')->where('school_id', $schoolId)->where('tahun_ajaran_id', $taId)->countAllResults()
            : 0;

        // Keuangan bulan terpilih
        $masukBulan = 0.0;
        if ($db->tableExists('pembayaran_penerimaan')) {
            $r = $db->table('pembayaran_penerimaan')
                ->selectSum('total_diterima', 'tot')
                ->where('school_id', $schoolId)
                ->where('status_verifikasi', 'verified')
                ->where('tanggal_bayar >=', $start . ' 00:00:00')
                ->where('tanggal_bayar <=', $end . ' 23:59:59')
                ->get()
                ->getRowArray();
            $masukBulan += (float) ($r['tot'] ?? 0);
        }
        if ($db->tableExists('pembayaran_transaksi')) {
            $ptBuilder = $db->table('pembayaran_transaksi')
                ->selectSum('jumlah_bayar', 'tot')
                ->where('school_id', $schoolId)
                ->where('status', 'valid')
                ->where('tanggal_bayar >=', $start . ' 00:00:00')
                ->where('tanggal_bayar <=', $end . ' 23:59:59');
            if ($db->fieldExists('penerimaan_id', 'pembayaran_transaksi')) {
                $ptBuilder->where('penerimaan_id IS NULL', null, false);
            }
            $r = $ptBuilder->get()->getRowArray();
            $masukBulan += (float) ($r['tot'] ?? 0);
        }

        $tunggakanSpp = 0.0;
        if ($db->tableExists('tagihan_siswa')) {
            $r = $db->table('tagihan_siswa')
                ->select('SUM(GREATEST(0, nominal_tagihan - total_terbayar)) as tot', false)
                ->where('school_id', $schoolId)
                ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
                ->get()
                ->getRowArray();
            $tunggakanSpp = (float) ($r['tot'] ?? 0);
        }

        $gajiBulan = 0.0;
        if ($db->tableExists('penggajian_guru')) {
            $r = $db->table('penggajian_guru')
                ->selectSum('total_dibayar', 'tot')
                ->where('school_id', $schoolId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status', 'dibayar')
                ->get()
                ->getRowArray();
            $gajiBulan = (float) ($r['tot'] ?? 0);
        }

        $opexBulan = 0.0;
        if ($db->tableExists('pengeluaran_sekolah')) {
            $r = $db->table('pengeluaran_sekolah')
                ->selectSum('nominal', 'tot')
                ->where('school_id', $schoolId)
                ->where('status', 'valid')
                ->where('tanggal_transaksi >=', $start)
                ->where('tanggal_transaksi <=', $end)
                ->get()
                ->getRowArray();
            $opexBulan = (float) ($r['tot'] ?? 0);
        }

        // Presensi siswa & guru bulan terpilih
        $absenSiswa = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
        if ($db->tableExists('presensi_siswa')) {
            $rows = $db->table('presensi_siswa')
                ->select('status, COUNT(*) as cnt')
                ->where('school_id', $schoolId)
                ->where('tanggal >=', $start)
                ->where('tanggal <=', $end)
                ->groupBy('status')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $st = (string) ($row['status'] ?? '');
                if (isset($absenSiswa[$st])) {
                    $absenSiswa[$st] = (int) $row['cnt'];
                }
            }
        }

        $absenGuruHadir = $db->tableExists('presensi_guru')
            ? (int) $db->table('presensi_guru')->where('school_id', $schoolId)->where('tanggal >=', $start)->where('tanggal <=', $end)->whereIn('status', ['hadir', 'terlambat'])->countAllResults()
            : 0;

        // Akademik & PPDB
        $avgNilai = null;
        $totalNilaiInput = 0;
        if ($taId > 0 && $db->tableExists('nilai_siswa')) {
            $nRow = $db->table('nilai_siswa')
                ->selectAvg('nilai_akhir', 'rata')
                ->selectCount('id', 'cnt')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();
            $avgNilai        = ($nRow && $nRow['rata'] !== null) ? round((float) $nRow['rata'], 2) : null;
            $totalNilaiInput = (int) ($nRow['cnt'] ?? 0);
        }

        $ppdbTotal    = $db->tableExists('ppdb_applicants') ? (int) $db->table('ppdb_applicants')->where('school_id', $schoolId)->where('status !=', 'draft')->countAllResults() : 0;
        $ppdbAccepted = $db->tableExists('ppdb_applicants') ? (int) $db->table('ppdb_applicants')->where('school_id', $schoolId)->whereIn('status', ['accepted', 're_registration'])->countAllResults() : 0;

        // Kesiswaan & BK bulan terpilih
        $bkPelanggaran = $db->tableExists('kesiswaan_catatan')
            ? (int) $db->table('kesiswaan_catatan')->where('school_id', $schoolId)->where('jenis', 'pelanggaran')->where('tanggal >=', $start)->where('tanggal <=', $end)->countAllResults()
            : 0;
        $bkPrestasi = $db->tableExists('kesiswaan_catatan')
            ? (int) $db->table('kesiswaan_catatan')->where('school_id', $schoolId)->where('jenis', 'prestasi')->where('tanggal >=', $start)->where('tanggal <=', $end)->countAllResults()
            : 0;

        return view('eksekutif/laporan_cetak', [
            'title'           => 'Laporan Eksekutif Yayasan — ' . ($profil['nama_sekolah'] ?? 'Sekolah'),
            'profil'          => $profil,
            'tahunAktif'      => $tahunAktif,
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'totalSiswa'      => $totalSiswa,
            'totalGuru'       => $totalGuru,
            'totalKelas'      => $totalKelas,
            'masukBulan'      => $masukBulan,
            'tunggakanSpp'    => $tunggakanSpp,
            'gajiBulan'       => $gajiBulan,
            'opexBulan'       => $opexBulan,
            'absenSiswa'      => $absenSiswa,
            'absenGuruHadir'  => $absenGuruHadir,
            'avgNilai'        => $avgNilai,
            'totalNilaiInput' => $totalNilaiInput,
            'ppdbTotal'       => $ppdbTotal,
            'ppdbAccepted'    => $ppdbAccepted,
            'bkPelanggaran'   => $bkPelanggaran,
            'bkPrestasi'      => $bkPrestasi,
        ]);
    }
}
