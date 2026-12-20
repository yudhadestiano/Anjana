<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Generator & pembersih Data Simulasi (5 Siswa, Guru, Kelas, Mapel, Nilai & Tagihan SPP)
 * khusus untuk membantu sekolah baru merasakan fitur Anjana dalam 1 klik tanpa mengetik ulang.
 */
class TrialSampleService
{
    public const SAMPLE_KELAS_NAME = 'X-SIMULASI-1';
    public const SAMPLE_TARIF_NAME = 'SPP Simulasi';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function hasSampleData(int $schoolId): bool
    {
        if ($schoolId <= 0 || ! $this->db->tableExists('siswa')) {
            return false;
        }

        $sampleSiswa = $this->db->table('siswa')
            ->where('school_id', $schoolId)
            ->like('nis', 'SIM-', 'after')
            ->countAllResults();

        if ($sampleSiswa > 0) {
            return true;
        }

        if ($this->db->tableExists('kelas')) {
            return $this->db->table('kelas')
                ->where('school_id', $schoolId)
                ->where('nama_kelas', self::SAMPLE_KELAS_NAME)
                ->countAllResults() > 0;
        }

        return false;
    }

    /**
     * Memuat 5 data siswa simulasi lengkap beserta guru, kelas, mapel, nilai rapor & tagihan SPP.
     *
     * @return array<string, mixed>
     */
    public function seedSampleForSchool(int $schoolId): array
    {
        if ($schoolId <= 0) {
            return ['ok' => false, 'message' => 'ID sekolah tidak valid.'];
        }

        if ($this->hasSampleData($schoolId)) {
            return ['ok' => true, 'already_loaded' => true, 'message' => 'Data simulasi sudah aktif untuk sekolah ini.'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transBegin();

        // 1. Pastikan ada Tahun Ajaran aktif
        $ta = $this->db->table('tahun_ajaran')
            ->where('school_id', $schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if (! $ta) {
            $this->db->table('tahun_ajaran')->insert([
                'school_id'  => $schoolId,
                'nama'       => date('Y') . '/' . (date('Y') + 1),
                'semester'   => 'ganjil',
                'is_aktif'   => 1,
                'created_at' => $now,
            ]);
            $taId = (int) $this->db->insertID();
        } else {
            $taId = (int) $ta['id'];
        }

        // 2. Guru simulasi (2 guru)
        $guruDefs = [
            ['nip' => 'SIM-GURU-01', 'nama' => 'Budi Santoso, S.Pd. (Simulasi)', 'no_hp' => '081200000001'],
            ['nip' => 'SIM-GURU-02', 'nama' => 'Siti Aminah, M.Pd. (Simulasi)', 'no_hp' => '081200000002'],
        ];
        $guruIds = [];
        foreach ($guruDefs as $g) {
            $existing = $this->db->table('guru')
                ->where('school_id', $schoolId)
                ->where('nip', $g['nip'])
                ->get()
                ->getRowArray();
            if ($existing) {
                $guruIds[] = (int) $existing['id'];
            } else {
                $this->db->table('guru')->insert([
                    'school_id'  => $schoolId,
                    'user_id'    => null,
                    'nip'        => $g['nip'],
                    'nama'       => $g['nama'],
                    'no_hp'      => $g['no_hp'],
                    'status'     => 'aktif',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $guruIds[] = (int) $this->db->insertID();
            }
        }

        // 3. Kelas simulasi
        $kelasRow = $this->db->table('kelas')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('nama_kelas', self::SAMPLE_KELAS_NAME)
            ->get()
            ->getRowArray();

        if (! $kelasRow) {
            $this->db->table('kelas')->insert([
                'school_id'          => $schoolId,
                'tahun_ajaran_id'    => $taId,
                'nama_kelas'         => self::SAMPLE_KELAS_NAME,
                'wali_kelas_guru_id' => $guruIds[0] ?? null,
            ]);
            $kelasId = (int) $this->db->insertID();
        } else {
            $kelasId = (int) $kelasRow['id'];
        }

        // 4. Mata pelajaran simulasi (3 mapel) + pengajaran
        $mapelDefs = [
            ['kode_mapel' => 'SIM-MTK', 'nama_mapel' => 'Matematika Wajib (Simulasi)'],
            ['kode_mapel' => 'SIM-IND', 'nama_mapel' => 'Bahasa Indonesia (Simulasi)'],
            ['kode_mapel' => 'SIM-ING', 'nama_mapel' => 'Bahasa Inggris (Simulasi)'],
        ];
        $mapelIds = [];
        foreach ($mapelDefs as $idx => $mp) {
            $existing = $this->db->table('mata_pelajaran')
                ->where('school_id', $schoolId)
                ->where('kode_mapel', $mp['kode_mapel'])
                ->get()
                ->getRowArray();
            if ($existing) {
                $mpId = (int) $existing['id'];
            } else {
                $this->db->table('mata_pelajaran')->insert([
                    'school_id'  => $schoolId,
                    'kode_mapel' => $mp['kode_mapel'],
                    'nama_mapel' => $mp['nama_mapel'],
                    'status'     => 'aktif',
                ]);
                $mpId = (int) $this->db->insertID();
            }
            $mapelIds[] = $mpId;

            $guruId = $guruIds[$idx % count($guruIds)];
            $hasPg  = $this->db->table('pengajaran')
                ->where('school_id', $schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->where('kelas_id', $kelasId)
                ->where('mapel_id', $mpId)
                ->countAllResults();
            if ($hasPg === 0) {
                $this->db->table('pengajaran')->insert([
                    'school_id'       => $schoolId,
                    'tahun_ajaran_id' => $taId,
                    'kelas_id'        => $kelasId,
                    'mapel_id'        => $mpId,
                    'guru_id'         => $guruId,
                    'created_at'      => $now,
                ]);
            }
        }

        // 5. 5 Siswa simulasi + penempatan kelas
        $siswaDefs = [
            ['nis' => 'SIM-202601', 'nisn' => '0099000101', 'nama' => 'Siti Aisyah (Simulasi)', 'jk' => 'P', 'ortu' => 'Hendra Wijaya', 'hp' => '081211110001', 'nilai' => [88, 91, 89]],
            ['nis' => 'SIM-202602', 'nisn' => '0099000102', 'nama' => 'Ahmad Fauzan (Simulasi)', 'jk' => 'L', 'ortu' => 'Rahmat Hidayat', 'hp' => '081211110002', 'nilai' => [84, 86, 82]],
            ['nis' => 'SIM-202603', 'nisn' => '0099000103', 'nama' => 'Nabila Putri (Simulasi)', 'jk' => 'P', 'ortu' => 'Dewi Sartika', 'hp' => '081211110003', 'nilai' => [92, 90, 94]],
            ['nis' => 'SIM-202604', 'nisn' => '0099000104', 'nama' => 'Rizky Pratama (Simulasi)', 'jk' => 'L', 'ortu' => 'Agus Setiawan', 'hp' => '081211110004', 'nilai' => [78, 80, 81]],
            ['nis' => 'SIM-202605', 'nisn' => '0099000105', 'nama' => 'Citra Lestari (Simulasi)', 'jk' => 'P', 'ortu' => 'Bambang Pamungkas', 'hp' => '081211110005', 'nilai' => [86, 85, 88]],
        ];

        $hasRichNilaiCols = $this->db->fieldExists('nilai_formatif', 'nilai_siswa')
            && $this->db->fieldExists('deskripsi_keunggulan', 'nilai_siswa')
            && $this->db->fieldExists('is_lengkap', 'nilai_siswa');

        $siswaIds = [];
        foreach ($siswaDefs as $sIdx => $sd) {
            $existing = $this->db->table('siswa')
                ->where('school_id', $schoolId)
                ->where('nis', $sd['nis'])
                ->get()
                ->getRowArray();

            if ($existing) {
                $siswaId = (int) $existing['id'];
            } else {
                $this->db->table('siswa')->insert([
                    'school_id'     => $schoolId,
                    'user_id'       => null,
                    'nis'           => $sd['nis'],
                    'nisn'          => $sd['nisn'],
                    'nama'          => $sd['nama'],
                    'jenis_kelamin' => $sd['jk'],
                    'tempat_lahir'  => 'Bandung',
                    'tanggal_lahir' => '2010-05-1' . ($sIdx + 1),
                    'alamat'        => 'Jl. Pendidikan No. ' . (($sIdx + 1) * 10) . ' (Contoh Simulasi)',
                    'nama_ortu'     => $sd['ortu'],
                    'no_hp_ortu'    => $sd['hp'],
                    'status'        => 'aktif',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $siswaId = (int) $this->db->insertID();
            }
            $siswaIds[] = $siswaId;

            $hasPlace = $this->db->table('penempatan_kelas')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $taId)
                ->countAllResults();
            if ($hasPlace === 0) {
                $this->db->table('penempatan_kelas')->insert([
                    'school_id'       => $schoolId,
                    'siswa_id'        => $siswaId,
                    'kelas_id'        => $kelasId,
                    'tahun_ajaran_id' => $taId,
                ]);
            }

            // 6. Isi nilai rapor per mapel
            foreach ($mapelIds as $mIdx => $mpId) {
                $hasNilai = $this->db->table('nilai_siswa')
                    ->where('school_id', $schoolId)
                    ->where('siswa_id', $siswaId)
                    ->where('mapel_id', $mpId)
                    ->where('tahun_ajaran_id', $taId)
                    ->countAllResults();
                if ($hasNilai > 0) {
                    continue;
                }

                $baseNilai = (float) $sd['nilai'][$mIdx];
                $predikat  = $baseNilai >= 90 ? 'A' : ($baseNilai >= 82 ? 'B' : 'C');
                $rowNilai  = [
                    'school_id'       => $schoolId,
                    'tahun_ajaran_id' => $taId,
                    'kelas_id'        => $kelasId,
                    'mapel_id'        => $mpId,
                    'siswa_id'        => $siswaId,
                    'guru_id'         => $guruIds[$mIdx % count($guruIds)],
                    'nilai_tugas'     => $baseNilai,
                    'nilai_uts'       => max(75, $baseNilai - 2),
                    'nilai_uas'       => min(98, $baseNilai + 1),
                    'nilai_akhir'     => $baseNilai,
                    'predikat'        => $predikat,
                    'catatan'         => 'Data contoh simulasi siap cetak rapor A4.',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                if ($hasRichNilaiCols) {
                    $rowNilai['nilai_formatif']        = $baseNilai;
                    $rowNilai['nilai_sumatif']         = max(75, $baseNilai - 1);
                    $rowNilai['nilai_proyek']          = min(98, $baseNilai + 2);
                    $rowNilai['deskripsi_keunggulan']  = 'Menunjukkan penguasaan materi yang baik dan aktif berdiskusi di kelas.';
                    $rowNilai['deskripsi_peningkatan'] = 'Perlu ketelitian tambahan dalam mengerjakan soal analisis studi kasus.';
                    $rowNilai['is_lengkap']            = 1;
                }
                $this->db->table('nilai_siswa')->insert($rowNilai);
            }
        }

        // 7. Tarif & Tagihan SPP Simulasi (2 lunas + 3 belum bayar)
        $tarif = $this->db->table('tarif_pembayaran')
            ->where('school_id', $schoolId)
            ->where('nama_tarif', self::SAMPLE_TARIF_NAME)
            ->get()
            ->getRowArray();

        if (! $tarif) {
            $this->db->table('tarif_pembayaran')->insert([
                'school_id'       => $schoolId,
                'tahun_ajaran_id' => $taId,
                'jenis'           => 'spp',
                'nama_tarif'      => self::SAMPLE_TARIF_NAME,
                'nominal'         => 350000.00,
                'is_aktif'        => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $tarifId = (int) $this->db->insertID();
        } else {
            $tarifId = (int) $tarif['id'];
        }

        $adminUserId = (int) (session()->get('user_id') ?? 0);
        if ($adminUserId <= 0 && $this->db->tableExists('users')) {
            $firstUser = $this->db->table('users')
                ->select('id')
                ->where('school_id', $schoolId)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
            $adminUserId = (int) ($firstUser['id'] ?? 0);
        }

        $bulanIni = (int) date('n');
        $tahunIni = (int) date('Y');
        foreach ($siswaIds as $idx => $siswaId) {
            $hasBill = $this->db->table('tagihan_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('tarif_id', $tarifId)
                ->countAllResults();
            if ($hasBill > 0) {
                continue;
            }

            $isPaid   = $idx < 2;
            $nominal  = 350000.00;
            $terbayar = $isPaid ? $nominal : 0.00;
            $this->db->table('tagihan_siswa')->insert([
                'school_id'         => $schoolId,
                'siswa_id'          => $siswaId,
                'tahun_ajaran_id'   => $taId,
                'tarif_id'          => $tarifId,
                'jenis'             => 'spp',
                'bulan'             => $bulanIni,
                'tahun'             => $tahunIni,
                'keterangan'        => 'SPP Simulasi Bulan Berjalan',
                'nominal_tagihan'   => $nominal,
                'total_terbayar'    => $terbayar,
                'status_pembayaran' => $isPaid ? 'lunas' : 'belum_bayar',
                'jatuh_tempo'       => date('Y-m-d', strtotime($isPaid ? '+5 days' : '-3 days')),
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $tagihanId = (int) $this->db->insertID();

            if ($isPaid && $adminUserId > 0 && $this->db->tableExists('pembayaran_transaksi')) {
                $this->db->table('pembayaran_transaksi')->insert([
                    'school_id'           => $schoolId,
                    'kode_transaksi'      => 'TRX-SIM-' . strtoupper(bin2hex(random_bytes(3))),
                    'tagihan_id'          => $tagihanId,
                    'siswa_id'            => $siswaId,
                    'tanggal_bayar'       => $now,
                    'jumlah_bayar'        => $nominal,
                    'metode_bayar'        => 'transfer',
                    'catatan'             => 'Pembayaran SPP simulasi',
                    'dibuat_oleh_user_id' => $adminUserId,
                    'status'              => 'valid',
                    'created_at'          => $now,
                ]);
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Gagal memuat data simulasi sekolah.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'already_loaded' => false, 'message' => '5 siswa simulasi, guru, kelas, nilai rapor & tagihan SPP berhasil dimuat!'];
    }

    /**
     * Menghapus seluruh baris data simulasi milik sekolah tanpa menyentuh data asli sekolah.
     *
     * @return array<string, mixed>
     */
    public function clearSampleForSchool(int $schoolId): array
    {
        if ($schoolId <= 0) {
            return ['ok' => false, 'message' => 'ID sekolah tidak valid.'];
        }

        $this->db->transBegin();

        $simSiswaRows = $this->db->table('siswa')
            ->select('id')
            ->where('school_id', $schoolId)
            ->like('nis', 'SIM-', 'after')
            ->get()
            ->getResultArray();
        $simSiswaIds = array_map(static fn (array $r): int => (int) $r['id'], $simSiswaRows);

        $simTarifRows = $this->db->table('tarif_pembayaran')
            ->select('id')
            ->where('school_id', $schoolId)
            ->where('nama_tarif', self::SAMPLE_TARIF_NAME)
            ->get()
            ->getResultArray();
        $simTarifIds = array_map(static fn (array $r): int => (int) $r['id'], $simTarifRows);

        $simKelasRows = $this->db->table('kelas')
            ->select('id')
            ->where('school_id', $schoolId)
            ->where('nama_kelas', self::SAMPLE_KELAS_NAME)
            ->get()
            ->getResultArray();
        $simKelasIds = array_map(static fn (array $r): int => (int) $r['id'], $simKelasRows);

        $simMapelRows = $this->db->table('mata_pelajaran')
            ->select('id')
            ->where('school_id', $schoolId)
            ->like('kode_mapel', 'SIM-', 'after')
            ->get()
            ->getResultArray();
        $simMapelIds = array_map(static fn (array $r): int => (int) $r['id'], $simMapelRows);

        $simGuruRows = $this->db->table('guru')
            ->select('id')
            ->where('school_id', $schoolId)
            ->like('nip', 'SIM-GURU-', 'after')
            ->get()
            ->getResultArray();
        $simGuruIds = array_map(static fn (array $r): int => (int) $r['id'], $simGuruRows);

        if ($simSiswaIds !== []) {
            if ($this->db->tableExists('pembayaran_transaksi')) {
                $this->db->table('pembayaran_transaksi')
                    ->where('school_id', $schoolId)
                    ->whereIn('siswa_id', $simSiswaIds)
                    ->delete();
            }
            $this->db->table('tagihan_siswa')
                ->where('school_id', $schoolId)
                ->whereIn('siswa_id', $simSiswaIds)
                ->delete();
            $this->db->table('nilai_siswa')
                ->where('school_id', $schoolId)
                ->whereIn('siswa_id', $simSiswaIds)
                ->delete();
            if ($this->db->tableExists('presensi_siswa')) {
                $this->db->table('presensi_siswa')
                    ->where('school_id', $schoolId)
                    ->whereIn('siswa_id', $simSiswaIds)
                    ->delete();
            }
            $this->db->table('penempatan_kelas')
                ->where('school_id', $schoolId)
                ->whereIn('siswa_id', $simSiswaIds)
                ->delete();
            $this->db->table('siswa')
                ->where('school_id', $schoolId)
                ->whereIn('id', $simSiswaIds)
                ->delete();
        }

        if ($simTarifIds !== []) {
            foreach ($simTarifIds as $tid) {
                $usedByReal = $this->db->table('tagihan_siswa')
                    ->where('school_id', $schoolId)
                    ->where('tarif_id', $tid)
                    ->countAllResults();
                if ($usedByReal === 0) {
                    $this->db->table('tarif_pembayaran')
                        ->where('school_id', $schoolId)
                        ->where('id', $tid)
                        ->delete();
                }
            }
        }

        if ($simKelasIds !== []) {
            $this->db->table('pengajaran')
                ->where('school_id', $schoolId)
                ->whereIn('kelas_id', $simKelasIds)
                ->delete();
            foreach ($simKelasIds as $kid) {
                $hasMembers = $this->db->table('penempatan_kelas')
                    ->where('school_id', $schoolId)
                    ->where('kelas_id', $kid)
                    ->countAllResults();
                if ($hasMembers === 0) {
                    $this->db->table('kelas')
                        ->where('school_id', $schoolId)
                        ->where('id', $kid)
                        ->delete();
                }
            }
        }

        if ($simMapelIds !== []) {
            $this->db->table('pengajaran')
                ->where('school_id', $schoolId)
                ->whereIn('mapel_id', $simMapelIds)
                ->delete();
            foreach ($simMapelIds as $mid) {
                $hasNilai = $this->db->table('nilai_siswa')
                    ->where('school_id', $schoolId)
                    ->where('mapel_id', $mid)
                    ->countAllResults();
                if ($hasNilai === 0) {
                    $this->db->table('mata_pelajaran')
                        ->where('school_id', $schoolId)
                        ->where('id', $mid)
                        ->delete();
                }
            }
        }

        if ($simGuruIds !== []) {
            foreach ($simGuruIds as $gid) {
                $usedKelas = $this->db->table('kelas')
                    ->where('school_id', $schoolId)
                    ->where('wali_kelas_guru_id', $gid)
                    ->countAllResults();
                $usedPg = $this->db->table('pengajaran')
                    ->where('school_id', $schoolId)
                    ->where('guru_id', $gid)
                    ->countAllResults();
                if ($usedKelas === 0 && $usedPg === 0) {
                    $this->db->table('guru')
                        ->where('school_id', $schoolId)
                        ->where('id', $gid)
                        ->delete();
                }
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return ['ok' => false, 'message' => 'Gagal menghapus data simulasi sekolah.'];
        }

        $this->db->transCommit();

        return ['ok' => true, 'message' => 'Seluruh data simulasi berhasil dibersihkan. Data asli sekolah tetap aman.'];
    }
}
