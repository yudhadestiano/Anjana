<?php

namespace App\Controllers\Guru;

use App\Controllers\BaseController;
use App\Libraries\SchoolAnnouncementService;

class Dashboard extends BaseController
{
    public function index()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $tahunAktif = $db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $guru       = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();

        $kelasDiampu      = [];
        $mapelDiampu      = [];
        $totalSiswaDiajar = 0;
        $totalDinilai     = 0;
        $rataRataNilai    = null;
        $predikatCounts   = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0];
        $jadwalMengajar   = [];
        $jadwalHariIni    = [];
        $jadwalHariLabel  = '';
        $isJadwalHariIni  = false;
        $gajiBulanIni     = null;

        if ($guru && $tahunAktif) {
            $taId   = (int) $tahunAktif['id'];
            $guruId = (int) $guru['id'];

            $kelasDiampu = $db->table('kelas k')
                ->select(
                    'k.id, k.nama_kelas, '
                    . 'COUNT(DISTINCT pk.siswa_id) as jumlah_siswa, '
                    . 'SUM(CASE WHEN s.jenis_kelamin = "L" THEN 1 ELSE 0 END) as jml_laki, '
                    . 'SUM(CASE WHEN s.jenis_kelamin = "P" THEN 1 ELSE 0 END) as jml_perempuan'
                )
                ->join('penempatan_kelas pk', 'pk.kelas_id = k.id AND pk.school_id = k.school_id AND pk.tahun_ajaran_id = ' . (int) $taId, 'left')
                ->join('siswa s', 's.id = pk.siswa_id AND s.school_id = k.school_id', 'left')
                ->where('k.school_id', $schoolId)
                ->where('k.wali_kelas_guru_id', $guruId)
                ->where('k.tahun_ajaran_id', $taId)
                ->groupBy('k.id, k.nama_kelas')
                ->orderBy('k.nama_kelas', 'ASC')
                ->get()
                ->getResultArray();

            $mapelDiampu = $db->table('pengajaran p')
                ->select(
                    'p.id, p.kelas_id, p.mapel_id, k.nama_kelas, m.kode_mapel, m.nama_mapel, '
                    . 'COUNT(DISTINCT pk.siswa_id) as total_siswa, '
                    . 'COUNT(DISTINCT CASE WHEN n.nilai_akhir IS NOT NULL THEN n.siswa_id END) as sudah_dinilai, '
                    . 'AVG(n.nilai_akhir) as rata_nilai'
                )
                ->join('kelas k', 'k.id = p.kelas_id', 'inner')
                ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                ->join('penempatan_kelas pk', 'pk.kelas_id = p.kelas_id AND pk.school_id = p.school_id AND pk.tahun_ajaran_id = p.tahun_ajaran_id', 'left')
                ->join(
                    'nilai_siswa n',
                    'n.siswa_id = pk.siswa_id AND n.mapel_id = p.mapel_id AND n.tahun_ajaran_id = p.tahun_ajaran_id AND n.school_id = p.school_id',
                    'left'
                )
                ->where('p.school_id', $schoolId)
                ->where('p.guru_id', $guruId)
                ->where('p.tahun_ajaran_id', $taId)
                ->groupBy('p.id, p.kelas_id, p.mapel_id, k.nama_kelas, m.kode_mapel, m.nama_mapel')
                ->orderBy('k.nama_kelas', 'ASC')
                ->orderBy('m.nama_mapel', 'ASC')
                ->get()
                ->getResultArray();

            // Hitung siswa unik yang diajar guru pada TA aktif
            $siswaDiajarRow = $db->table('pengajaran p')
                ->select('COUNT(DISTINCT pk.siswa_id) as jml')
                ->join('penempatan_kelas pk', 'pk.kelas_id = p.kelas_id AND pk.school_id = p.school_id AND pk.tahun_ajaran_id = p.tahun_ajaran_id', 'inner')
                ->where('p.school_id', $schoolId)
                ->where('p.guru_id', $guruId)
                ->where('p.tahun_ajaran_id', $taId)
                ->get()
                ->getRowArray();
            $totalSiswaDiajar = (int) ($siswaDiajarRow['jml'] ?? 0);

            // Statistik nilai pada mapel & kelas yang diampu guru
            $nilaiStats = $db->table('nilai_siswa n')
                ->select('COUNT(n.id) as jml, AVG(n.nilai_akhir) as rata')
                ->join(
                    'pengajaran p',
                    'p.tahun_ajaran_id = n.tahun_ajaran_id AND p.kelas_id = n.kelas_id AND p.mapel_id = n.mapel_id AND p.school_id = n.school_id',
                    'inner'
                )
                ->where('n.school_id', $schoolId)
                ->where('p.guru_id', $guruId)
                ->where('n.tahun_ajaran_id', $taId)
                ->where('n.nilai_akhir IS NOT NULL', null, false)
                ->get()
                ->getRowArray();

            $totalDinilai  = (int) ($nilaiStats['jml'] ?? 0);
            $rataRataNilai = ($nilaiStats && $nilaiStats['rata'] !== null) ? round((float) $nilaiStats['rata'], 2) : null;

            $predRows = $db->table('nilai_siswa n')
                ->select('n.predikat, COUNT(n.id) as jumlah')
                ->join(
                    'pengajaran p',
                    'p.tahun_ajaran_id = n.tahun_ajaran_id AND p.kelas_id = n.kelas_id AND p.mapel_id = n.mapel_id AND p.school_id = n.school_id',
                    'inner'
                )
                ->where('n.school_id', $schoolId)
                ->where('p.guru_id', $guruId)
                ->where('n.tahun_ajaran_id', $taId)
                ->where('n.predikat IS NOT NULL', null, false)
                ->groupBy('n.predikat')
                ->get()
                ->getResultArray();

            foreach ($predRows as $pr) {
                $p = (string) $pr['predikat'];
                if (isset($predikatCounts[$p])) {
                    $predikatCounts[$p] = (int) $pr['jumlah'];
                }
            }

            $jadwalMengajar = $db->table('jadwal_pelajaran jp')
                ->select('jp.hari, jp.jam_mulai, jp.jam_selesai, jp.ruangan, k.nama_kelas, m.nama_mapel')
                ->join('pengajaran p', 'p.id = jp.pengajaran_id', 'inner')
                ->join('kelas k', 'k.id = p.kelas_id', 'inner')
                ->join('mata_pelajaran m', 'm.id = p.mapel_id', 'inner')
                ->where('jp.school_id', $schoolId)
                ->where('p.guru_id', $guruId)
                ->where('p.tahun_ajaran_id', $taId)
                ->orderBy('jp.hari', 'ASC')
                ->orderBy('jp.jam_mulai', 'ASC')
                ->get()
                ->getResultArray();

            $todayNum = (int) date('N');
            if ($todayNum >= 1 && $todayNum <= 5) {
                $jadwalHariIni = array_values(array_filter(
                    $jadwalMengajar,
                    static fn (array $j): bool => (int) $j['hari'] === $todayNum
                ));
                if ($jadwalHariIni !== []) {
                    $isJadwalHariIni = true;
                    $jadwalHariLabel = nama_hari_jadwal($todayNum) . ' (Hari Ini)';
                }
            }

            if ($jadwalHariIni === [] && $jadwalMengajar !== []) {
                $nextDay = (int) $jadwalMengajar[0]['hari'];
                if ($todayNum >= 1 && $todayNum <= 5) {
                    foreach ($jadwalMengajar as $jd) {
                        if ((int) $jd['hari'] > $todayNum) {
                            $nextDay = (int) $jd['hari'];
                            break;
                        }
                    }
                }
                $jadwalHariIni = array_values(array_filter(
                    $jadwalMengajar,
                    static fn (array $j): bool => (int) $j['hari'] === $nextDay
                ));
                $jadwalHariLabel = 'Berikutnya: ' . nama_hari_jadwal($nextDay);
            }

            $gajiBulanIni = $db->table('penggajian_guru')
                ->select('id, kode_slip, total_dibayar, tunjangan, potongan, gaji_pokok, tanggal_bayar')
                ->where('school_id', $schoolId)
                ->where('guru_id', $guruId)
                ->where('bulan', (int) date('n'))
                ->where('tahun', (int) date('Y'))
                ->where('status', 'dibayar')
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            if ($db->tableExists('penggajian_guru')) {
                $riwayatSlip = $db->table('penggajian_guru')
                    ->select('id, kode_slip, bulan, tahun, gaji_pokok, tunjangan, potongan, total_dibayar, tanggal_bayar, metode_bayar')
                    ->where('school_id', $schoolId)
                    ->where('guru_id', $guruId)
                    ->where('status', 'dibayar')
                    ->orderBy('tahun', 'DESC')
                    ->orderBy('bulan', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->limit(12)
                    ->get()
                    ->getResultArray();
            }
        }

        return view('guru/dashboard', [
            'title'            => 'Dashboard Guru',
            'activeMenu'       => 'dashboard',
            'tahunAktif'       => $tahunAktif,
            'guru'             => $guru,
            'kelasDiampu'      => $kelasDiampu,
            'mapelDiampu'      => $mapelDiampu,
            'totalSiswaDiajar' => $totalSiswaDiajar,
            'totalDinilai'     => $totalDinilai,
            'rataRataNilai'    => $rataRataNilai,
            'predikatCounts'   => $predikatCounts,
            'jadwalMengajar'   => $jadwalMengajar,
            'jadwalHariIni'    => $jadwalHariIni,
            'jadwalHariLabel'  => $jadwalHariLabel,
            'isJadwalHariIni'  => $isJadwalHariIni,
            'gajiBulanIni'     => $gajiBulanIni,
            'riwayatSlip'      => $riwayatSlip ?? [],
            'pengumuman'       => SchoolAnnouncementService::getForRole($db, $schoolId, 'guru', 5),
        ]);
    }

    public function uploadCv()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $rules = [
            'cv_file' => [
                'rules'  => 'uploaded[cv_file]|max_size[cv_file,5120]|ext_in[cv_file,pdf]|mime_in[cv_file,application/pdf]',
                'errors' => [
                    'uploaded' => 'Pilih berkas CV berformat PDF terlebih dahulu.',
                    'max_size' => 'Ukuran berkas CV maksimal 5 MB.',
                    'ext_in'   => 'Berkas CV hanya mendukung format PDF.',
                    'mime_in'  => 'Berkas CV harus berupa file PDF yang valid.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            $errs = $this->validator->getErrors();

            return redirect()->to(site_url('guru/dashboard'))->with('error', (string) reset($errs));
        }

        $file      = $this->request->getFile('cv_file');
        $uploadDir = WRITEPATH . 'uploads/' . $schoolId . '/guru/cv';
        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Direktori penyimpanan CV tidak dapat dibuat.');
        }

        $newName = $file->getRandomName();
        if (! $file->move($uploadDir, $newName)) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Gagal menyimpan berkas CV.');
        }

        $oldCv = ! empty($guru['cv_file']) ? (string) $guru['cv_file'] : null;

        $db->table('guru')->where('id', (int) $guru['id'])->where('school_id', $schoolId)->update([
            'cv_file'    => $newName,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($oldCv !== null) {
            $oldPath = $uploadDir . '/' . basename($oldCv);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return redirect()->to(site_url('guru/dashboard'))->with('success', 'Berkas CV (PDF) berhasil diunggah/diperbarui.');
    }

    public function deleteCv()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $oldCv = ! empty($guru['cv_file']) ? (string) $guru['cv_file'] : null;

        $db->table('guru')->where('id', (int) $guru['id'])->where('school_id', $schoolId)->update([
            'cv_file'    => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($oldCv !== null) {
            foreach ([
                WRITEPATH . 'uploads/' . $schoolId . '/guru/cv/' . basename($oldCv),
                WRITEPATH . 'uploads/guru/cv/' . basename($oldCv),
            ] as $oldPath) {
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }

        return redirect()->to(site_url('guru/dashboard'))->with('success', 'Berkas CV (PDF) berhasil dihapus.');
    }

    public function uploadTtd()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $uploadDir = WRITEPATH . 'uploads/' . $schoolId . '/guru/ttd';
        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0755, true) && ! is_dir($uploadDir)) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Direktori penyimpanan TTD digital tidak dapat dibuat.');
        }

        $newName   = null;
        $canvasB64 = trim((string) ($this->request->getPost('ttd_canvas') ?? ''));
        $file      = $this->request->getFile('ttd_file');

        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules = [
                'ttd_file' => [
                    'rules'  => 'uploaded[ttd_file]|max_size[ttd_file,1024]|is_image[ttd_file]|mime_in[ttd_file,image/png,image/jpg,image/jpeg,image/webp]',
                    'errors' => [
                        'max_size' => 'Ukuran gambar TTD digital maksimal 1 MB.',
                        'is_image' => 'File TTD digital harus berupa gambar yang valid.',
                        'mime_in'  => 'Format TTD digital hanya mendukung PNG, JPG, atau WEBP.',
                    ],
                ],
            ];
            if (! $this->validate($rules)) {
                $errs = $this->validator->getErrors();

                return redirect()->to(site_url('guru/dashboard'))->with('error', (string) reset($errs));
            }

            $newName = 'ttd_' . $file->getRandomName();
            if (! $file->move($uploadDir, $newName)) {
                return redirect()->to(site_url('guru/dashboard'))->with('error', 'Gagal menyimpan file TTD digital.');
            }
        } elseif ($canvasB64 !== '') {
            if (! str_starts_with($canvasB64, 'data:image/png;base64,')) {
                return redirect()->to(site_url('guru/dashboard'))->with('error', 'Format data TTD digital kanvas tidak valid.');
            }
            $rawData = base64_decode(substr($canvasB64, strlen('data:image/png;base64,')), true);
            if ($rawData === false || $rawData === '' || strlen($rawData) > 1048576) {
                return redirect()->to(site_url('guru/dashboard'))->with('error', 'Ukuran atau isi data TTD kanvas tidak valid.');
            }
            if (substr($rawData, 0, 8) !== "\x89PNG\r\n\x1a\n") {
                return redirect()->to(site_url('guru/dashboard'))->with('error', 'Data TTD kanvas harus berupa PNG yang valid.');
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = $finfo ? (string) finfo_buffer($finfo, $rawData) : '';
            if ($finfo) {
                finfo_close($finfo);
            }
            if ($mime !== 'image/png') {
                return redirect()->to(site_url('guru/dashboard'))->with('error', 'MIME TTD kanvas bukan PNG.');
            }

            $newName = 'ttd_' . bin2hex(random_bytes(16)) . '.png';
            if (file_put_contents($uploadDir . '/' . $newName, $rawData) === false) {
                return redirect()->to(site_url('guru/dashboard'))->with('error', 'Gagal menyimpan gambar TTD digital kanvas.');
            }
        } else {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Silakan gambar TTD di kanvas atau pilih file gambar TTD terlebih dahulu.');
        }

        $oldTtd = ! empty($guru['ttd_digital']) ? (string) $guru['ttd_digital'] : null;

        $db->table('guru')->where('id', (int) $guru['id'])->where('school_id', $schoolId)->update([
            'ttd_digital' => $newName,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($oldTtd !== null && $oldTtd !== $newName) {
            $oldPath = $uploadDir . '/' . basename($oldTtd);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return redirect()->to(site_url('guru/dashboard'))->with('success', 'TTD Digital berhasil disimpan dan akan otomatis tampil saat cetak rekap nilai.');
    }

    public function deleteTtd()
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $oldTtd = ! empty($guru['ttd_digital']) ? (string) $guru['ttd_digital'] : null;

        $db->table('guru')->where('id', (int) $guru['id'])->where('school_id', $schoolId)->update([
            'ttd_digital' => null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        if ($oldTtd !== null) {
            foreach ([
                WRITEPATH . 'uploads/' . $schoolId . '/guru/ttd/' . basename($oldTtd),
                WRITEPATH . 'uploads/guru/ttd/' . basename($oldTtd),
            ] as $oldPath) {
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }

        return redirect()->to(site_url('guru/dashboard'))->with('success', 'TTD Digital berhasil dihapus.');
    }

    public function cetakSlipGaji(int $slipId)
    {
        $db       = \Config\Database::connect();
        $userId   = (int) session()->get('user_id');
        $schoolId = $this->currentSchoolId();

        $guru = $db->table('guru')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Profil guru tidak ditemukan.');
        }

        $payload = (new \App\Libraries\FinanceBillingService($db))->getTeacherPayslipPayload($schoolId, $slipId);
        if (! $payload || (int) $payload['slip']['guru_id'] !== (int) $guru['id'] || ($payload['slip']['status'] ?? '') !== 'dibayar') {
            return redirect()->to(site_url('guru/dashboard'))->with('error', 'Slip gaji tidak ditemukan.');
        }

        return view('finance/gaji/slip_cetak', [
            'title'   => 'Slip Gaji ' . ($payload['slip']['kode_slip'] ?? ''),
            'profil'  => profil_sekolah(),
            'capUrl'  => sekolah_cap_url(),
            'payload' => $payload,
            'backUrl' => site_url('guru/dashboard'),
        ]);
    }
}
