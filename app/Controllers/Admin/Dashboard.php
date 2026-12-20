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

        $userRow = $this->db->table('users')
            ->select('has_completed_tour')
            ->where('id', (int) session()->get('user_id'))
            ->where('school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        $hasCompletedTour       = (int) ($userRow['has_completed_tour'] ?? 0);
        $tourDismissedThisLogin = session()->get('tour_dismissed_this_login') === true;
        $tourChecklist          = $this->computeTourChecklist([
            'hasTahunAktif'      => $tahunAktif !== null,
            'totalGuru'          => $totalGuru,
            'totalSiswaAktif'    => $totalSiswaAktif,
            'siswaBelumKelas'    => $siswaBelumKelas,
            'totalKelas'         => $totalKelas,
            'totalMapel'         => $totalMapel,
            'totalPengajaran'    => $totalPengajaran,
            'kelasTanpaWali'     => $kelasTanpaWali,
            'jumlahSiswaDinilai' => $jumlahSiswaDinilai,
        ]);

        // Setiap kali admin login (tour_dismissed_this_login = false), cek kelengkapan data.
        // Jika masih ada data wajib yang belum diisi, tampilkan kembali tutorial interaktif
        // walaupun di sesi/login sebelumnya pernah di-skip.
        $tourAutoShouldRun = ! $tourDismissedThisLogin
            && ($tourChecklist['missingCount'] > 0 || $hasCompletedTour === 0);

        return view('admin/dashboard', [
            'title'                  => 'Dashboard Admin',
            'activeMenu'             => 'dashboard',
            'hasCompletedTour'       => $hasCompletedTour,
            'tourDismissedThisLogin' => $tourDismissedThisLogin,
            'tourAutoShouldRun'      => $tourAutoShouldRun,
            'tourChecklist'          => $tourChecklist,
            'tourMissingCount'       => $tourChecklist['missingCount'],
            'tahunAjaranList'        => $tahunAjaranList,
            'tahunAktif'             => $tahunAktif,
            'selectedTa'             => $selectedTa,
            'selectedTaRow'          => $selectedTaRow,
            'totalSiswaAktif'        => $totalSiswaAktif,
            'totalSiswaArsip'        => $totalSiswaArsip,
            'totalGuru'              => $totalGuru,
            'totalMapel'             => $totalMapel,
            'totalKelas'             => $totalKelas,
            'totalPengajaran'        => $totalPengajaran,
            'kelasTanpaWali'         => $kelasTanpaWali,
            'siswaBelumKelas'        => $siswaBelumKelas,
            'totalTagihanNominal'    => $totalTagihanNominal,
            'totalTerbayarNominal'   => $totalTerbayarNominal,
            'totalTunggakan'         => $totalTunggakan,
            'persenPelunasan'        => $persenPelunasan,
            'statusPembayaran'       => $statusPembayaran,
            'monthlyRevenue'         => array_values($monthlyRevenue),
            'tahunKalender'          => $tahunKalender,
            'rataRataNilai'          => $rataRataNilai,
            'jumlahSiswaDinilai'     => $jumlahSiswaDinilai,
            'predikatCounts'         => $predikatCounts,
            'kelasRingkasan'         => $kelasRingkasan,
            'ulangTahun'             => $ulangTahun,
            'bulanIni'               => $bulanIni,
            'hasSampleData'          => (new \App\Libraries\TrialSampleService($this->db))->hasSampleData($this->schoolId),
        ]);
    }

    public function loadSampleData()
    {
        $res = (new \App\Libraries\TrialSampleService($this->db))->seedSampleForSchool($this->schoolId);

        return redirect()->to(site_url('admin/dashboard'))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function clearSampleData()
    {
        $res = (new \App\Libraries\TrialSampleService($this->db))->clearSampleForSchool($this->schoolId);

        return redirect()->to(site_url('admin/dashboard'))
            ->with(! empty($res['ok']) ? 'success' : 'error', (string) ($res['message'] ?? 'Selesai.'));
    }

    public function completeTour()
    {
        session()->set('tour_dismissed_this_login', true);

        $checklist     = $this->computeTourChecklist();
        $allDataFilled = $checklist['missingCount'] === 0;

        $userId = (int) session()->get('user_id');
        if ($userId > 0) {
            $this->db->table('users')
                ->where('id', $userId)
                ->where('school_id', $this->schoolId)
                ->update([
                    'has_completed_tour' => $allDataFilled ? 1 : 0,
                    'updated_at'         => date('Y-m-d H:i:s'),
                ]);
        }

        return $this->response->setJSON([
            'ok'            => true,
            'all_complete'  => $allDataFilled,
            'missing_count' => $checklist['missingCount'],
            'csrf'          => csrf_hash(),
        ]);
    }

    /**
     * Mengevaluasi kelengkapan data utama sekolah untuk memandu Admin lewat tutorial interaktif.
     *
     * @param array<string, mixed>|null $metrics
     * @return array{steps: array<int, array<string, mixed>>, missingCount: int, completedCount: int, totalCount: int}
     */
    private function computeTourChecklist(?array $metrics = null): array
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $selectedTa = (int) ($tahunAktif['id'] ?? 0);

        if ($metrics === null) {
            $totalGuru       = $this->db->table('guru')->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults();
            $totalSiswaAktif = $this->db->table('siswa')->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults();
            $totalMapel      = $this->db->table('mata_pelajaran')->where('school_id', $this->schoolId)->where('status', 'aktif')->countAllResults();
            $totalKelas      = 0;
            $kelasTanpaWali  = 0;
            $totalPengajaran = 0;
            $siswaBelumKelas = $totalSiswaAktif;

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
            }

            $nilaiBuilder = $this->db->table('nilai_siswa')
                ->select('COUNT(DISTINCT siswa_id) as jml_siswa')
                ->where('school_id', $this->schoolId);
            if ($selectedTa > 0) {
                $nilaiBuilder->where('tahun_ajaran_id', $selectedTa);
            }
            $nilaiAgg           = $nilaiBuilder->get()->getRowArray();
            $jumlahSiswaDinilai = (int) ($nilaiAgg['jml_siswa'] ?? 0);

            $hasTahunAktif = $tahunAktif !== null;
        } else {
            $hasTahunAktif      = (bool) ($metrics['hasTahunAktif'] ?? false);
            $totalGuru          = (int) ($metrics['totalGuru'] ?? 0);
            $totalSiswaAktif    = (int) ($metrics['totalSiswaAktif'] ?? 0);
            $siswaBelumKelas    = (int) ($metrics['siswaBelumKelas'] ?? 0);
            $totalKelas         = (int) ($metrics['totalKelas'] ?? 0);
            $totalMapel         = (int) ($metrics['totalMapel'] ?? 0);
            $totalPengajaran    = (int) ($metrics['totalPengajaran'] ?? 0);
            $kelasTanpaWali     = (int) ($metrics['kelasTanpaWali'] ?? 0);
            $jumlahSiswaDinilai = (int) ($metrics['jumlahSiswaDinilai'] ?? 0);
        }

        $profil        = profil_sekolah(true);
        $missingProfil = [];
        if (trim((string) ($profil['nama_sekolah'] ?? '')) === '') {
            $missingProfil[] = 'Nama Sekolah';
        }
        if (trim((string) ($profil['alamat_sekolah'] ?? '')) === '') {
            $missingProfil[] = 'Alamat Sekolah';
        }
        if (trim((string) ($profil['no_telp'] ?? '')) === '') {
            $missingProfil[] = 'No. Telepon';
        }
        if (trim((string) ($profil['email_sekolah'] ?? '')) === '') {
            $missingProfil[] = 'Email Sekolah';
        }
        if (trim((string) ($profil['logo'] ?? '')) === '') {
            $missingProfil[] = 'Logo Sekolah';
        }
        if (trim((string) ($profil['cap_sekolah'] ?? '')) === '') {
            $missingProfil[] = 'Stempel Sekolah (PNG)';
        }
        if (! $hasTahunAktif) {
            $missingProfil[] = 'Tahun Ajaran Aktif';
        }

        $missingSiswa = [];
        if ($totalSiswaAktif === 0) {
            $missingSiswa[] = 'Belum ada data siswa aktif (0 siswa)';
        } elseif ($siswaBelumKelas > 0) {
            $missingSiswa[] = $siswaBelumKelas . ' siswa belum ditempatkan ke kelas';
        }

        $missingKelas = [];
        if ($totalKelas === 0) {
            $missingKelas[] = 'Daftar Kelas';
        }
        if ($totalMapel === 0) {
            $missingKelas[] = 'Mata Pelajaran';
        }
        if ($totalPengajaran === 0) {
            $missingKelas[] = 'Guru Pengampu Mapel';
        }
        if ($totalKelas > 0 && $kelasTanpaWali > 0) {
            $missingKelas[] = $kelasTanpaWali . ' Kelas Belum Ada Wali Kelas';
        }

        $steps = [
            [
                'key'           => 'profil',
                'element'       => '#tour-step-profil',
                'stepNumber'    => 1,
                'category'      => 'Fondasi',
                'icon'          => 'uil-building',
                'gradient'      => 'linear-gradient(135deg,#AB54DB,#2563EB)',
                'pillStyle'     => 'color:#6D28D9;background:rgba(171,84,219,0.12);border-color:rgba(171,84,219,0.24);',
                'title'         => 'Lengkapi Profil & Stempel Sekolah',
                'description'   => 'Atur nama resmi sekolah, alamat, kontak, unggah Logo, Stempel (PNG) untuk rapor, serta sesuaikan warna tema & teks halaman login sekolah Anda.',
                'tip'           => 'Identitas & warna tema di sini otomatis tampil di halaman login khusus sekolah Anda.',
                'isComplete'    => $missingProfil === [],
                'missingItems'  => $missingProfil,
                'statusSummary' => $missingProfil === []
                    ? 'Profil, Logo & Stempel sekolah sudah lengkap.'
                    : 'Belum diisi: ' . implode(', ', $missingProfil) . '.',
                'actionUrl'     => site_url('admin/profil-sekolah'),
                'actionLabel'   => 'Isi Profil Sekolah →',
            ],
            [
                'key'           => 'guru',
                'element'       => '#tour-step-guru',
                'stepNumber'    => 2,
                'category'      => 'SDM',
                'icon'          => 'uil-user-square',
                'gradient'      => 'linear-gradient(135deg,#2563EB,#06B6D4)',
                'pillStyle'     => 'color:#1D4ED8;background:rgba(37,99,235,0.10);border-color:rgba(37,99,235,0.24);',
                'title'         => 'Input / Impor Master Data Guru',
                'description'   => 'Masukkan data tenaga pendidik beserta NIP/NUPTK, akun login portal guru, rekening bank, serta pengaturan gaji pokok.',
                'tip'           => 'Tersedia fitur impor massal Excel/CSV agar ratusan data guru masuk dalam hitungan detik.',
                'isComplete'    => $totalGuru > 0,
                'missingItems'  => $totalGuru > 0 ? [] : ['Data Guru Aktif (0 guru)'],
                'statusSummary' => $totalGuru > 0
                    ? $totalGuru . ' guru aktif sudah terdaftar.'
                    : 'Belum ada data guru yang ditambahkan (0 guru).',
                'actionUrl'     => site_url('admin/guru'),
                'actionLabel'   => 'Isi Data Guru →',
            ],
            [
                'key'           => 'siswa',
                'element'       => '#tour-step-siswa',
                'stepNumber'    => 3,
                'category'      => 'Kesiswaan',
                'icon'          => 'uil-graduation-cap',
                'gradient'      => 'linear-gradient(135deg,#10B981,#059669)',
                'pillStyle'     => 'color:#047857;background:rgba(16,185,129,0.12);border-color:rgba(16,185,129,0.24);',
                'title'         => 'Input / Impor Master Data Siswa',
                'description'   => 'Kelola biodata lengkap siswa, NIS/NISN, foto profil, penempatan rombongan belajar, dan aktifkan akun portal siswa/orang tua.',
                'tip'           => 'Data siswa otomatis terhubung ke absensi, nilai rapor, dan tagihan SPP.',
                'isComplete'    => $missingSiswa === [],
                'missingItems'  => $missingSiswa,
                'statusSummary' => $missingSiswa === []
                    ? $totalSiswaAktif . ' siswa aktif sudah terdaftar & masuk kelas.'
                    : implode(' • ', $missingSiswa) . '.',
                'actionUrl'     => site_url('admin/siswa'),
                'actionLabel'   => 'Isi Data Siswa →',
            ],
            [
                'key'           => 'kelas',
                'element'       => '#tour-step-kelas',
                'stepNumber'    => 4,
                'category'      => 'Akademik',
                'icon'          => 'uil-books',
                'gradient'      => 'linear-gradient(135deg,#F59E0B,#fe551f)',
                'pillStyle'     => 'color:#B45309;background:rgba(245,158,11,0.14);border-color:rgba(245,158,11,0.28);',
                'title'         => 'Pengaturan Kelas & Mata Pelajaran',
                'description'   => 'Buat daftar rombongan belajar, tunjuk wali kelas, lalu atur Mata Pelajaran & Guru Pengampu pada menu Master Akademik.',
                'tip'           => 'Setelah kelas & mapel siap, Anda dapat langsung menyusun jadwal mengajar mingguan.',
                'isComplete'    => $missingKelas === [],
                'missingItems'  => $missingKelas,
                'statusSummary' => $missingKelas === []
                    ? $totalKelas . ' kelas, ' . $totalMapel . ' mapel & ' . $totalPengajaran . ' pengampu sudah aktif.'
                    : 'Belum lengkap: ' . implode(', ', $missingKelas) . '.',
                'actionUrl'     => $totalKelas === 0 ? site_url('admin/kelas') : ($totalMapel === 0 ? site_url('admin/mapel') : site_url('admin/pengajaran')),
                'actionLabel'   => $totalKelas === 0 ? 'Buat Kelas →' : ($totalMapel === 0 ? 'Buat Mapel →' : 'Atur Pengampu →'),
            ],
            [
                'key'           => 'nilai',
                'element'       => '#tour-step-nilai',
                'stepNumber'    => 5,
                'category'      => 'Evaluasi',
                'icon'          => 'uil-award',
                'gradient'      => 'linear-gradient(135deg,#7C3AED,#EC4899)',
                'pillStyle'     => 'color:#6D28D9;background:rgba(171,84,219,0.12);border-color:rgba(171,84,219,0.24);',
                'title'         => 'Input Nilai & Cetak Rapor',
                'description'   => 'Pantau rekap nilai Tugas, UTS, dan UAS per kelas serta cetak lembar nilai dan rapor resmi yang sudah dilengkapi TTD & stempel sekolah.',
                'tip'           => 'Anda bisa memutar ulang tur ini kapan saja lewat tombol Panduan Penggunaan di kanan atas.',
                'isComplete'    => $jumlahSiswaDinilai > 0,
                'missingItems'  => $jumlahSiswaDinilai > 0 ? [] : ['Input Nilai Siswa (0 nilai)'],
                'statusSummary' => $jumlahSiswaDinilai > 0
                    ? $jumlahSiswaDinilai . ' entri/siswa sudah memiliki rekap nilai.'
                    : 'Belum ada nilai siswa yang diinput pada tahun ajaran aktif.',
                'actionUrl'     => site_url('admin/nilai'),
                'actionLabel'   => 'Buka Rekap Nilai →',
            ],
        ];

        $missingCount   = 0;
        $completedCount = 0;
        foreach ($steps as $s) {
            if ($s['isComplete']) {
                $completedCount++;
            } else {
                $missingCount++;
            }
        }

        return [
            'steps'          => $steps,
            'missingCount'   => $missingCount,
            'completedCount' => $completedCount,
            'totalCount'     => count($steps),
        ];
    }
}
