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
}
