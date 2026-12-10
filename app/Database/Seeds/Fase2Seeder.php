<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Fase2Seeder extends Seeder
{
    public function run()
    {
        $schoolId = 1;
        $now      = date('Y-m-d H:i:s');

        $taAktif = $this->db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $admin   = $this->db->table('users')->where('school_id', $schoolId)->where('role', 'admin')->orderBy('id', 'ASC')->get()->getRowArray();
        if (! $taAktif || ! $admin) {
            return;
        }

        $taId    = (int) $taAktif['id'];
        $adminId = (int) $admin['id'];

        $this->db->transBegin();

        // 1. Lengkapi biodata pribadi siswa yang masih kosong
        $kotaList   = ['Jakarta', 'Bandung', 'Surabaya', 'Semarang', 'Yogyakarta', 'Bekasi', 'Tangerang', 'Depok'];
        $agamaList  = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha'];
        $jalanList  = ['Jl. Merdeka', 'Jl. Sudirman', 'Jl. Ahmad Yani', 'Jl. Diponegoro', 'Jl. Kartini', 'Jl. Melati'];

        $siswaList = $this->db->table('siswa')->where('school_id', $schoolId)->orderBy('id', 'ASC')->get()->getResultArray();
        foreach ($siswaList as $idx => $s) {
            if (empty($s['tempat_lahir']) || empty($s['tanggal_lahir']) || empty($s['alamat'])) {
                $bulanLahir = str_pad((string) (($idx % 12) + 1), 2, '0', STR_PAD_LEFT);
                $hariLahir  = str_pad((string) (($idx % 27) + 1), 2, '0', STR_PAD_LEFT);
                $tahunLahir = 2010 + ($idx % 2);
                $kota       = $kotaList[$idx % count($kotaList)];

                $this->db->table('siswa')->where('id', (int) $s['id'])->update([
                    'tempat_lahir'  => $kota,
                    'tanggal_lahir' => $tahunLahir . '-' . $bulanLahir . '-' . $hariLahir,
                    'agama'         => $agamaList[$idx % count($agamaList)],
                    'alamat'        => $jalanList[$idx % count($jalanList)] . ' No. ' . (($idx + 1) * 3) . ', ' . $kota,
                    'email_ortu'    => 'ortu.' . strtolower((string) $s['nis']) . '@example.test',
                    'updated_at'    => $now,
                ]);
            }
        }

        // 2. Seed Tarif Pembayaran Default (Uang Masuk & SPP Bulanan)
        $tarifUangMasuk = $this->db->table('tarif_pembayaran')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('jenis', 'uang_masuk')
            ->get()
            ->getRowArray();

        if (! $tarifUangMasuk) {
            $this->db->table('tarif_pembayaran')->insert([
                'school_id'       => $schoolId,
                'tahun_ajaran_id' => $taId,
                'jenis'           => 'uang_masuk',
                'nama_tarif'      => 'Uang Masuk / Pangkal TA ' . $taAktif['nama'],
                'nominal'         => 3500000.00,
                'is_aktif'        => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $tarifMasukId = (int) $this->db->insertID();
        } else {
            $tarifMasukId = (int) $tarifUangMasuk['id'];
        }

        $tarifSpp = $this->db->table('tarif_pembayaran')
            ->where('school_id', $schoolId)
            ->where('tahun_ajaran_id', $taId)
            ->where('jenis', 'spp')
            ->get()
            ->getRowArray();

        if (! $tarifSpp) {
            $this->db->table('tarif_pembayaran')->insert([
                'school_id'       => $schoolId,
                'tahun_ajaran_id' => $taId,
                'jenis'           => 'spp',
                'nama_tarif'      => 'SPP Bulanan TA ' . $taAktif['nama'],
                'nominal'         => 350000.00,
                'is_aktif'        => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $tarifSppId = (int) $this->db->insertID();
        } else {
            $tarifSppId = (int) $tarifSpp['id'];
        }

        // 3. Generate tagihan awal untuk seluruh siswa aktif: Uang Masuk + SPP Bulan Berjalan
        $bulanSekarang = (int) date('n');
        $tahunSekarang = (int) date('Y');
        $namaBulan     = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $siswaAktif = $this->db->table('siswa')->where('school_id', $schoolId)->where('status', 'aktif')->orderBy('id', 'ASC')->get()->getResultArray();
        $trxSeq     = 1;

        foreach ($siswaAktif as $idx => $s) {
            $siswaId = (int) $s['id'];

            // 3a. Uang Masuk
            $umExists = $this->db->table('tagihan_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $taId)
                ->where('jenis', 'uang_masuk')
                ->get()
                ->getRowArray();

            if (! $umExists) {
                $nominalUm = 3500000.00;
                // Variasi status demo: 60% lunas, 20% sebagian, 20% belum_bayar
                $mod       = $idx % 5;
                $terbayar  = $mod <= 2 ? $nominalUm : ($mod === 3 ? 1500000.00 : 0.00);
                $statusUm  = $terbayar >= $nominalUm ? 'lunas' : ($terbayar > 0 ? 'sebagian' : 'belum_bayar');

                $this->db->table('tagihan_siswa')->insert([
                    'school_id'         => $schoolId,
                    'siswa_id'          => $siswaId,
                    'tahun_ajaran_id'   => $taId,
                    'tarif_id'          => $tarifMasukId,
                    'jenis'             => 'uang_masuk',
                    'bulan'             => null,
                    'tahun'             => null,
                    'keterangan'        => 'Uang Masuk / Pangkal TA ' . $taAktif['nama'],
                    'nominal_tagihan'   => $nominalUm,
                    'total_terbayar'    => $terbayar,
                    'status_pembayaran' => $statusUm,
                    'jatuh_tempo'       => date('Y-m-d', strtotime('+30 days')),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
                $tagihanUmId = (int) $this->db->insertID();

                if ($terbayar > 0) {
                    $this->db->table('pembayaran_transaksi')->insert([
                        'school_id'           => $schoolId,
                        'kode_transaksi'      => 'TRX-' . date('Ymd') . '-' . str_pad((string) $trxSeq++, 4, '0', STR_PAD_LEFT),
                        'tagihan_id'          => $tagihanUmId,
                        'siswa_id'            => $siswaId,
                        'tanggal_bayar'       => $now,
                        'jumlah_bayar'        => $terbayar,
                        'metode_bayar'        => $idx % 2 === 0 ? 'transfer' : 'tunai',
                        'catatan'             => $statusUm === 'lunas' ? 'Pelunasan uang masuk' : 'Cicilan tahap 1 uang masuk',
                        'dibuat_oleh_user_id' => $adminId,
                        'status'              => 'valid',
                        'created_at'          => $now,
                    ]);
                }
            }

            // 3b. SPP Bulan Berjalan
            $sppExists = $this->db->table('tagihan_siswa')
                ->where('school_id', $schoolId)
                ->where('siswa_id', $siswaId)
                ->where('tahun_ajaran_id', $taId)
                ->where('jenis', 'spp')
                ->where('bulan', $bulanSekarang)
                ->where('tahun', $tahunSekarang)
                ->get()
                ->getRowArray();

            if (! $sppExists) {
                $nominalSpp = 350000.00;
                // Untuk siswa1 (idx 0): Uang Masuk lunas, SPP bulan ini belum_bayar agar tampak jelas kedua status di portal siswa
                $bayarSpp   = ($idx > 0 && $idx % 3 !== 0) ? $nominalSpp : 0.00;
                $statusSpp  = $bayarSpp >= $nominalSpp ? 'lunas' : 'belum_bayar';

                $this->db->table('tagihan_siswa')->insert([
                    'school_id'         => $schoolId,
                    'siswa_id'          => $siswaId,
                    'tahun_ajaran_id'   => $taId,
                    'tarif_id'          => $tarifSppId,
                    'jenis'             => 'spp',
                    'bulan'             => $bulanSekarang,
                    'tahun'             => $tahunSekarang,
                    'keterangan'        => 'SPP ' . ($namaBulan[$bulanSekarang] ?? $bulanSekarang) . ' ' . $tahunSekarang,
                    'nominal_tagihan'   => $nominalSpp,
                    'total_terbayar'    => $bayarSpp,
                    'status_pembayaran' => $statusSpp,
                    'jatuh_tempo'       => date('Y-m-10'),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
                $tagihanSppId = (int) $this->db->insertID();

                if ($bayarSpp > 0) {
                    $this->db->table('pembayaran_transaksi')->insert([
                        'school_id'           => $schoolId,
                        'kode_transaksi'      => 'TRX-' . date('Ymd') . '-' . str_pad((string) $trxSeq++, 4, '0', STR_PAD_LEFT),
                        'tagihan_id'          => $tagihanSppId,
                        'siswa_id'            => $siswaId,
                        'tanggal_bayar'       => $now,
                        'jumlah_bayar'        => $bayarSpp,
                        'metode_bayar'        => $idx % 3 === 1 ? 'qris' : 'tunai',
                        'catatan'             => 'Pembayaran SPP bulanan',
                        'dibuat_oleh_user_id' => $adminId,
                        'status'              => 'valid',
                        'created_at'          => $now,
                    ]);
                }
            }
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new \RuntimeException('Gagal menjalankan Fase2Seeder.');
        }

        $this->db->transCommit();
    }
}
