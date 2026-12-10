<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Fase5FinanceSeeder extends Seeder
{
    public function run()
    {
        $schoolId = 1;
        $now      = date('Y-m-d H:i:s');

        $this->db->transBegin();

        // 1. Buat akun login Finance
        $finUser = $this->db->table('users')->where('school_id', $schoolId)->where('username', 'finance1')->get()->getRowArray();
        if (! $finUser) {
            $this->db->table('users')->insert([
                'school_id'     => $schoolId,
                'username'      => 'finance1',
                'password_hash' => password_hash('Finance123!', PASSWORD_DEFAULT),
                'role'          => 'finance',
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $finUserId = (int) $this->db->insertID();
        } else {
            $finUserId = (int) $finUser['id'];
        }

        // 2. Seed penggajian bulan berjalan untuk 22 dari 30 guru aktif
        $bulan = (int) date('n');
        $tahun = (int) date('Y');
        $guruAktif = $this->db->table('guru')
            ->where('school_id', $schoolId)
            ->where('status', 'aktif')
            ->orderBy('id', 'ASC')
            ->limit(22)
            ->get()
            ->getResultArray();

        $slipSeq = 1;
        foreach ($guruAktif as $idx => $g) {
            $guruId = (int) $g['id'];
            $exists = $this->db->table('penggajian_guru')
                ->where('school_id', $schoolId)
                ->where('guru_id', $guruId)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->where('status', 'dibayar')
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            $pokok     = (float) ($g['gaji_pokok'] ?? 4500000);
            $tunjangan = ($idx % 3 === 0) ? 500000.00 : 250000.00;
            $potongan  = ($idx % 5 === 0) ? 100000.00 : 0.00;
            $total     = $pokok + $tunjangan - $potongan;

            $this->db->table('penggajian_guru')->insert([
                'school_id'            => $schoolId,
                'kode_slip'            => 'SLIP-' . date('Ym') . '-' . str_pad((string) $slipSeq++, 4, '0', STR_PAD_LEFT),
                'guru_id'              => $guruId,
                'bulan'                => $bulan,
                'tahun'                => $tahun,
                'nama_bank_snapshot'   => $g['nama_bank'] ?? null,
                'no_rekening_snapshot' => $g['no_rekening'] ?? null,
                'gaji_pokok'           => $pokok,
                'tunjangan'            => $tunjangan,
                'potongan'             => $potongan,
                'total_dibayar'        => $total,
                'tanggal_bayar'        => date('Y-m-d'),
                'metode_bayar'         => 'transfer',
                'status'               => 'dibayar',
                'catatan'              => 'Gaji guru bulan ' . date('F Y'),
                'dibuat_oleh_user_id'  => $finUserId,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
        }

        // 3. Seed contoh OPEX & CAPEX
        $taAktif = $this->db->table('tahun_ajaran')->where('school_id', $schoolId)->where('is_aktif', 1)->get()->getRowArray();
        $taId    = $taAktif ? (int) $taAktif['id'] : null;

        $pengeluaranList = [
            [
                'kode_pengeluaran'  => 'OPX-' . date('Ym') . '-001',
                'kategori'          => 'opex',
                'sub_kategori'      => 'Listrik & Air',
                'judul'             => 'Tagihan Listrik PLN & PDAM Sekolah',
                'nominal'           => 4250000.00,
                'tanggal_transaksi' => date('Y-m-03'),
                'vendor'            => 'PLN & PDAM Kota',
                'metode_bayar'      => 'transfer',
                'keterangan'        => 'Pembayaran utilitas gedung utama dan lab.',
            ],
            [
                'kode_pengeluaran'  => 'OPX-' . date('Ym') . '-002',
                'kategori'          => 'opex',
                'sub_kategori'      => 'Internet & Komunikasi',
                'judul'             => 'Langganan Internet Fiber Dedicated 300 Mbps',
                'nominal'           => 1850000.00,
                'tanggal_transaksi' => date('Y-m-05'),
                'vendor'            => 'PT Telkom Indonesia',
                'metode_bayar'      => 'transfer',
                'keterangan'        => 'Koneksi internet ruang guru & lab komputer.',
            ],
            [
                'kode_pengeluaran'  => 'OPX-' . date('Ym') . '-003',
                'kategori'          => 'opex',
                'sub_kategori'      => 'ATK & Perlengkapan',
                'judul'             => 'Pembelian Kertas HVS, Tinta Printer & Spidol',
                'nominal'           => 1450000.00,
                'tanggal_transaksi' => date('Y-m-07'),
                'vendor'            => 'Toko Mitra ATK',
                'metode_bayar'      => 'tunai',
                'keterangan'        => 'Kebutuhan administrasi & ujian semester.',
            ],
            [
                'kode_pengeluaran'  => 'CPX-' . date('Ym') . '-001',
                'kategori'          => 'capex',
                'sub_kategori'      => 'Perangkat IT & Lab',
                'judul'             => 'Pengadaan 5 Unit PC Lab Komputer',
                'nominal'           => 32500000.00,
                'tanggal_transaksi' => date('Y-m-04'),
                'vendor'            => 'CV Nusantara Komputer',
                'metode_bayar'      => 'transfer',
                'keterangan'        => 'Upgrade perangkat praktikum Informatika.',
            ],
            [
                'kode_pengeluaran'  => 'CPX-' . date('Ym') . '-002',
                'kategori'          => 'capex',
                'sub_kategori'      => 'Sarana & Furnitur',
                'judul'             => 'Pengadaan 2 Set Proyektor Ruang Kelas X',
                'nominal'           => 11800000.00,
                'tanggal_transaksi' => date('Y-m-06'),
                'vendor'            => 'PT Edukasi Media',
                'metode_bayar'      => 'transfer',
                'keterangan'        => 'Pemasangan proyektor kelas X-IPA-1 & X-IPS-1.',
            ],
        ];

        foreach ($pengeluaranList as $pg) {
            $exists = $this->db->table('pengeluaran_sekolah')
                ->where('school_id', $schoolId)
                ->where('kode_pengeluaran', $pg['kode_pengeluaran'])
                ->countAllResults();
            if ($exists > 0) {
                continue;
            }

            $pg['school_id']           = $schoolId;
            $pg['tahun_ajaran_id']     = $taId;
            $pg['dibuat_oleh_user_id'] = $finUserId;
            $pg['status']              = 'valid';
            $pg['created_at']          = $now;
            $pg['updated_at']          = $now;
            $this->db->table('pengeluaran_sekolah')->insert($pg);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            throw new \RuntimeException('Gagal menjalankan Fase5FinanceSeeder.');
        }

        $this->db->transCommit();
    }
}
