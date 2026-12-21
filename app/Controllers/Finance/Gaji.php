<?php

namespace App\Controllers\Finance;

class Gaji extends BaseFinanceController
{
    private const BULAN_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index()
    {
        $bulan  = (int) ($this->request->getGet('bulan') ?? date('n'));
        $tahun  = (int) ($this->request->getGet('tahun') ?? date('Y'));
        $status = (string) ($this->request->getGet('status') ?? 'semua');
        $q      = trim((string) ($this->request->getGet('q') ?? ''));

        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }
        if ($tahun < 2020 || $tahun > 2100) {
            $tahun = (int) date('Y');
        }

        $builder = $this->db->table('guru g')
            ->select(
                'g.id as guru_id, g.nip, g.nama, g.nama_bank, g.no_rekening, g.gaji_pokok as master_gaji_pokok, g.updated_at, '
                . 'pg.id as slip_id, pg.kode_slip, pg.tunjangan, pg.potongan, pg.total_dibayar, pg.tanggal_bayar, pg.metode_bayar, pg.status as slip_status, pg.catatan'
            )
            ->join(
                'penggajian_guru pg',
                'pg.guru_id = g.id AND pg.school_id = g.school_id AND pg.bulan = ' . (int) $bulan . ' AND pg.tahun = ' . (int) $tahun . " AND pg.status = 'dibayar'",
                'left'
            )
            ->where('g.school_id', $this->schoolId)
            ->where('g.status', 'aktif');

        if ($status === 'dibayar') {
            $builder->where('pg.id IS NOT NULL', null, false);
        } elseif ($status === 'belum') {
            $builder->where('pg.id IS NULL', null, false);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('g.nama', $q)
                ->orLike('g.nip', $q)
                ->orLike('g.nama_bank', $q)
                ->groupEnd();
        }

        $items = $builder->orderBy('g.nama', 'ASC')->get()->getResultArray();

        // Hitung ringkasan periode ini
        $allPeriode = $this->db->table('guru g')
            ->select('g.gaji_pokok, pg.id as slip_id, pg.total_dibayar')
            ->join(
                'penggajian_guru pg',
                'pg.guru_id = g.id AND pg.school_id = g.school_id AND pg.bulan = ' . (int) $bulan . ' AND pg.tahun = ' . (int) $tahun . " AND pg.status = 'dibayar'",
                'left'
            )
            ->where('g.school_id', $this->schoolId)
            ->where('g.status', 'aktif')
            ->get()
            ->getResultArray();

        $jumlahDibayar   = 0;
        $jumlahBelum     = 0;
        $nominalDibayar  = 0.0;
        $estimasiBelum   = 0.0;
        foreach ($allPeriode as $row) {
            if (! empty($row['slip_id'])) {
                $jumlahDibayar++;
                $nominalDibayar += (float) $row['total_dibayar'];
            } else {
                $jumlahBelum++;
                $estimasiBelum += (float) ($row['gaji_pokok'] ?? 0);
            }
        }

        // Rekap presensi guru GPS pada bulan & tahun terpilih
        $presensiMap = [];
        if ($this->db->tableExists('presensi_guru')) {
            $startDate = sprintf('%04d-%02d-01', $tahun, $bulan);
            $endDate   = date('Y-m-t', strtotime($startDate));
            $pRows     = $this->db->table('presensi_guru')
                ->select(
                    'guru_id, '
                    . "SUM(CASE WHEN status = 'hadir' THEN 1 ELSE 0 END) as hadir, "
                    . "SUM(CASE WHEN status = 'terlambat' THEN 1 ELSE 0 END) as terlambat, "
                    . "SUM(CASE WHEN status IN ('izin','sakit','dinas_luar') THEN 1 ELSE 0 END) as izin_dinas"
                )
                ->where('school_id', $this->schoolId)
                ->where('tanggal >=', $startDate)
                ->where('tanggal <=', $endDate)
                ->groupBy('guru_id')
                ->get()
                ->getResultArray();
            foreach ($pRows as $pr) {
                $presensiMap[(int) $pr['guru_id']] = [
                    'hadir'      => (int) $pr['hadir'],
                    'terlambat'  => (int) $pr['terlambat'],
                    'izin_dinas' => (int) $pr['izin_dinas'],
                ];
            }
        }

        return view('finance/gaji/index', [
            'title'          => 'Pembayaran Gaji Guru',
            'activeMenu'     => 'gaji',
            'items'          => $items,
            'presensiMap'    => $presensiMap,
            'bulan'          => $bulan,
            'tahun'          => $tahun,
            'status'         => $status,
            'q'              => $q,
            'bulanNames'     => self::BULAN_NAMES,
            'jumlahDibayar'  => $jumlahDibayar,
            'jumlahBelum'    => $jumlahBelum,
            'nominalDibayar' => $nominalDibayar,
            'estimasiBelum'  => $estimasiBelum,
        ]);
    }

    public function bayar(int $guruId)
    {
        $rules = [
            'bulan'         => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[12]',
            'tahun'         => 'required|integer|greater_than_equal_to[2020]|less_than_equal_to[2100]',
            'gaji_pokok'    => 'required|numeric|greater_than_equal_to[0]',
            'tunjangan'     => 'permit_empty|numeric|greater_than_equal_to[0]',
            'potongan'      => 'permit_empty|numeric|greater_than_equal_to[0]',
            'tanggal_bayar' => 'required|valid_date[Y-m-d]',
            'metode_bayar'  => 'required|in_list[transfer,tunai]',
            'catatan'       => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $bulan      = (int) $this->request->getPost('bulan');
        $tahun      = (int) $this->request->getPost('tahun');
        $pokok      = round((float) $this->request->getPost('gaji_pokok'), 2);
        $tunjangan  = round((float) ($this->request->getPost('tunjangan') ?: 0), 2);
        $potongan   = round((float) ($this->request->getPost('potongan') ?: 0), 2);
        $totalBayar = round($pokok + $tunjangan - $potongan, 2);
        $tglBayar   = (string) $this->request->getPost('tanggal_bayar');
        $metode     = (string) $this->request->getPost('metode_bayar');
        $catatan    = trim((string) $this->request->getPost('catatan'));

        if ($totalBayar <= 0) {
            return redirect()->back()->with('error', 'Total gaji dibayarkan (Gaji Pokok + Tunjangan - Potongan) harus lebih dari 0.');
        }

        $guru = $this->db->table('guru')
            ->where('id', $guruId)
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->get()
            ->getRowArray();
        if (! $guru) {
            return redirect()->to(site_url('finance/gaji'))->with('error', 'Data guru aktif tidak ditemukan.');
        }

        $this->db->transBegin();

        // Anti double-payroll pada bulan & tahun yang sama
        $existing = $this->db->query(
            "SELECT id FROM penggajian_guru WHERE guru_id = ? AND school_id = ? AND bulan = ? AND tahun = ? AND status = 'dibayar' FOR UPDATE",
            [$guruId, $this->schoolId, $bulan, $tahun]
        )->getRowArray();

        if ($existing) {
            $this->db->transRollback();

            return redirect()->to(site_url("finance/gaji?bulan=$bulan&tahun=$tahun"))
                ->with('error', 'Gaji guru "' . $guru['nama'] . '" untuk periode ini sudah dibayarkan.');
        }

        $kodeSlip = 'SLIP-' . $tahun . str_pad((string) $bulan, 2, '0', STR_PAD_LEFT) . '-' . strtoupper(bin2hex(random_bytes(3)));
        $now      = date('Y-m-d H:i:s');

        $this->db->table('penggajian_guru')->insert([
            'school_id'            => $this->schoolId,
            'kode_slip'            => $kodeSlip,
            'guru_id'              => $guruId,
            'bulan'                => $bulan,
            'tahun'                => $tahun,
            'nama_bank_snapshot'   => $guru['nama_bank'] ?? null,
            'no_rekening_snapshot' => $guru['no_rekening'] ?? null,
            'gaji_pokok'           => $pokok,
            'tunjangan'            => $tunjangan,
            'potongan'             => $potongan,
            'total_dibayar'        => $totalBayar,
            'tanggal_bayar'        => $tglBayar,
            'metode_bayar'         => $metode,
            'status'               => 'dibayar',
            'catatan'              => $catatan !== '' ? $catatan : null,
            'dibuat_oleh_user_id'  => (int) session()->get('user_id'),
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Gagal mencatat pembayaran gaji guru.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url("finance/gaji?bulan=$bulan&tahun=$tahun"))
            ->with('success', "Slip gaji $kodeSlip untuk " . $guru['nama'] . ' sebesar Rp ' . number_format($totalBayar, 0, ',', '.') . ' berhasil dicatat.');
    }

    public function batal(int $slipId)
    {
        $slip = $this->findOwned('penggajian_guru', $slipId);
        if (! $slip) {
            return redirect()->to(site_url('finance/gaji'))->with('error', 'Slip gaji tidak ditemukan.');
        }

        $this->db->table('penggajian_guru')->where('id', $slipId)->where('school_id', $this->schoolId)->update([
            'status'     => 'batal',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'finance',
            'penggajian_guru',
            $slipId,
            'cancel_gaji',
            'Membatalkan slip gaji ' . $slip['kode_slip'],
            ['status' => $slip['status'], 'total_dibayar' => $slip['total_dibayar']],
            ['status' => 'batal'],
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('finance/gaji?bulan=' . (int) $slip['bulan'] . '&tahun=' . (int) $slip['tahun']))
            ->with('success', 'Slip gaji ' . $slip['kode_slip'] . ' berhasil dibatalkan.');
    }

    public function cetakSlip(int $slipId)
    {
        $payload = (new \App\Libraries\FinanceBillingService($this->db))->getTeacherPayslipPayload($this->schoolId, $slipId);
        if (! $payload) {
            return redirect()->to(site_url('finance/gaji'))->with('error', 'Slip gaji guru tidak ditemukan.');
        }

        return view('finance/gaji/slip_cetak', [
            'title'   => 'Slip Gaji ' . ($payload['slip']['kode_slip'] ?? ''),
            'profil'  => profil_sekolah(),
            'capUrl'  => sekolah_cap_url(),
            'payload' => $payload,
            'backUrl' => site_url('finance/gaji?bulan=' . (int) $payload['slip']['bulan'] . '&tahun=' . (int) $payload['slip']['tahun']),
        ]);
    }
}
