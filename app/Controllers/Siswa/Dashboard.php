<?php

namespace App\Controllers\Siswa;

use App\Controllers\BaseController;
use App\Libraries\KesiswaanService;
use App\Libraries\SchoolAnnouncementService;
use App\Libraries\StudentAttendanceService;
use App\Libraries\StudentLeaveService;

class Dashboard extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $siswa      = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $kelasAktif          = null;
        $jadwalKelas         = [];
        $jadwalHariIni       = [];
        $totalJadwalMingguan = 0;
        $hariIni             = (int) date('N');

        $billingSummary = [
            'total_tagihan'      => 0.0,
            'total_terbayar'     => 0.0,
            'sisa_tagihan'       => 0.0,
            'jumlah_belum_lunas' => 0,
            'tagihan_pending'    => [],
        ];

        $nilaiSummary = [
            'jumlah_mapel' => 0,
            'rata_rata'    => null,
            'items'        => [],
        ];

        $presensiSummary = ['counts' => ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0], 'recent' => []];
        $qrToken         = '';
        $izinList        = [];
        $bkSummary       = ['poin_pelanggaran' => 0, 'poin_prestasi' => 0, 'stage' => 'Tertib / Aman', 'badge' => 'badge-success', 'recent' => []];

        if ($siswa) {
            $siswaId = (int) $siswa['id'];
            $taIdAct = $tahunAktif ? (int) $tahunAktif['id'] : 0;
            $izinList  = StudentLeaveService::getForStudent($db, $schoolId, $siswaId, 10);
            $bkSummary = KesiswaanService::getStudentPointsSummary($db, $schoolId, $siswaId, $taIdAct);

            if ($tahunAktif) {
                $taId       = (int) $tahunAktif['id'];
                $kelasAktif = $db->table('penempatan_kelas pk')
                    ->select('pk.kelas_id, k.nama_kelas, g.nama as wali_kelas')
                    ->join('kelas k', 'k.id = pk.kelas_id', 'inner')
                    ->join('guru g', 'g.id = k.wali_kelas_guru_id', 'left')
                    ->where('pk.school_id', $schoolId)
                    ->where('pk.siswa_id', $siswaId)
                    ->where('pk.tahun_ajaran_id', $taId)
                    ->get()
                    ->getRowArray();

                if ($kelasAktif) {
                    $kelasId             = (int) $kelasAktif['kelas_id'];
                    $totalJadwalMingguan = $db->table('jadwal_pelajaran jp')
                        ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
                        ->where('jp.school_id', $schoolId)
                        ->where('p.kelas_id', $kelasId)
                        ->where('p.tahun_ajaran_id', $taId)
                        ->countAllResults();

                    $jadwalKelas = $db->table('jadwal_pelajaran jp')
                        ->select('jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan, m.nama_mapel, g.nama as nama_guru')
                        ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
                        ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                        ->join('guru g', 'g.id = p.guru_id', 'inner')
                        ->where('jp.school_id', $schoolId)
                        ->where('p.kelas_id', $kelasId)
                        ->where('p.tahun_ajaran_id', $taId)
                        ->orderBy('jp.hari', 'ASC')
                        ->orderBy('jp.jam_mulai', 'ASC')
                        ->limit(10)
                        ->get()
                        ->getResultArray();

                    if ($hariIni >= 1 && $hariIni <= 5) {
                        $jadwalHariIni = $db->table('jadwal_pelajaran jp')
                            ->select('jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan, m.nama_mapel, g.nama as nama_guru')
                            ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
                            ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                            ->join('guru g', 'g.id = p.guru_id', 'inner')
                            ->where('jp.school_id', $schoolId)
                            ->where('p.kelas_id', $kelasId)
                            ->where('p.tahun_ajaran_id', $taId)
                            ->where('jp.hari', $hariIni)
                            ->orderBy('jp.jam_mulai', 'ASC')
                            ->get()
                            ->getResultArray();
                    }
                }

                $nilaiRows = $db->table('nilai_siswa n')
                    ->select('n.nilai_akhir, n.predikat, m.nama_mapel')
                    ->join('mata_pelajaran m', 'm.id = n.mapel_id', 'inner')
                    ->where('n.school_id', $schoolId)
                    ->where('n.siswa_id', $siswaId)
                    ->where('n.tahun_ajaran_id', $taId)
                    ->orderBy('m.nama_mapel', 'ASC')
                    ->get()
                    ->getResultArray();

                $scores = [];
                foreach ($nilaiRows as $nr) {
                    if ($nr['nilai_akhir'] !== null) {
                        $scores[] = (float) $nr['nilai_akhir'];
                    }
                }
                $nilaiSummary['jumlah_mapel'] = count($scores);
                $nilaiSummary['rata_rata']    = $scores !== [] ? round(array_sum($scores) / count($scores), 1) : null;
                $nilaiSummary['items']        = array_slice($nilaiRows, 0, 6);
            }

            $tagihanRows = $db->table('tagihan_siswa')
                ->select('id, keterangan, jenis, nominal_tagihan, total_terbayar, status_pembayaran')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('status_pembayaran !=', 'dibatalkan')
                ->orderBy("FIELD(status_pembayaran, 'belum_bayar', 'sebagian', 'lunas')", '', false)
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($tagihanRows as $tr) {
                $nom   = (float) ($tr['nominal_tagihan'] ?? 0);
                $paid  = (float) ($tr['total_terbayar'] ?? 0);
                $sisa  = max(0.0, $nom - $paid);
                $billingSummary['total_tagihan']  += $nom;
                $billingSummary['total_terbayar'] += $paid;
                $billingSummary['sisa_tagihan']   += $sisa;
                if (($tr['status_pembayaran'] ?? '') !== 'lunas' && $sisa > 0) {
                    $billingSummary['jumlah_belum_lunas']++;
                    if (count($billingSummary['tagihan_pending']) < 3) {
                        $tr['sisa'] = $sisa;
                        $billingSummary['tagihan_pending'][] = $tr;
                    }
                }
            }
            $presensiSummary = StudentAttendanceService::getStudentAttendanceSummary($db, $schoolId, $siswaId, 10);
            $qrToken         = StudentAttendanceService::makeQrToken($schoolId, $siswaId);
        }

        $pengumuman = SchoolAnnouncementService::getForRole($db, $schoolId, 'siswa', 5);

        return view('siswa/dashboard', [
            'title'               => 'Dashboard Siswa',
            'activeMenu'          => 'dashboard',
            'tahunAktif'          => $tahunAktif,
            'siswa'               => $siswa,
            'kelasAktif'          => $kelasAktif,
            'jadwalKelas'         => $jadwalKelas,
            'jadwalHariIni'       => $jadwalHariIni,
            'totalJadwalMingguan' => $totalJadwalMingguan,
            'hariIni'             => $hariIni,
            'billingSummary'      => $billingSummary,
            'nilaiSummary'        => $nilaiSummary,
            'presensiSummary'     => $presensiSummary,
            'qrToken'             => $qrToken,
            'izinList'            => $izinList,
            'bkSummary'           => $bkSummary,
            'pengumuman'          => $pengumuman,
        ]);
    }

    public function submitIzin()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();
        $siswa    = $db->table('siswa')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        if (! $siswa) {
            return redirect()->to(site_url('siswa/dashboard'))->with('error', 'Profil siswa belum tertaut ke akun Anda.');
        }

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $res = StudentLeaveService::submitLeave(
            $db,
            $schoolId,
            $taId,
            (int) $siswa['id'],
            $userId,
            'siswa',
            (string) ($this->request->getPost('jenis') ?? 'izin'),
            trim((string) ($this->request->getPost('tanggal_mulai') ?? date('Y-m-d'))),
            trim((string) ($this->request->getPost('tanggal_selesai') ?? date('Y-m-d'))),
            trim((string) ($this->request->getPost('alasan') ?? '')),
            $this->request->getFile('lampiran')
        );

        return redirect()->to(site_url('siswa/dashboard'))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }
}
