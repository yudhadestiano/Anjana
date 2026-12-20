<?php

namespace App\Controllers\Finance;

class Pengeluaran extends BaseFinanceController
{
    private const BULAN_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index()
    {
        $q        = trim((string) ($this->request->getGet('q') ?? ''));
        $kategori = (string) ($this->request->getGet('kategori') ?? 'semua');
        $status   = (string) ($this->request->getGet('status') ?? 'semua');
        $bulan    = (int) ($this->request->getGet('bulan') ?? 0);
        $tahun    = (int) ($this->request->getGet('tahun') ?? date('Y'));
        $page     = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit    = 15;
        $offset   = ($page - 1) * $limit;

        $builder = $this->db->table('pengeluaran_sekolah p')
            ->select('p.*, u.username as operator_username')
            ->join('users u', 'u.id = p.dibuat_oleh_user_id', 'left')
            ->where('p.school_id', $this->schoolId);

        if (in_array($kategori, ['opex', 'capex'], true)) {
            $builder->where('p.kategori', $kategori);
        }
        if (in_array($status, ['valid', 'batal'], true)) {
            $builder->where('p.status', $status);
        }
        if ($tahun > 0) {
            $builder->where('YEAR(p.tanggal_transaksi)', $tahun);
        }
        if ($bulan >= 1 && $bulan <= 12) {
            $builder->where('MONTH(p.tanggal_transaksi)', $bulan);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('p.kode_pengeluaran', $q)
                ->orLike('p.judul', $q)
                ->orLike('p.sub_kategori', $q)
                ->orLike('p.vendor', $q)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $items = $builder
            ->orderBy('p.tanggal_transaksi', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        // Ringkasan OPEX & CAPEX valid untuk tahun (dan bulan jika dipilih)
        $sumBuilder = $this->db->table('pengeluaran_sekolah')
            ->select('kategori, SUM(nominal) as total, COUNT(*) as jml')
            ->where('school_id', $this->schoolId)
            ->where('status', 'valid')
            ->groupBy('kategori');
        if ($tahun > 0) {
            $sumBuilder->where('YEAR(tanggal_transaksi)', $tahun);
        }
        if ($bulan >= 1 && $bulan <= 12) {
            $sumBuilder->where('MONTH(tanggal_transaksi)', $bulan);
        }
        $sumRows = $sumBuilder->get()->getResultArray();

        $totalOpex  = 0.0;
        $countOpex  = 0;
        $totalCapex = 0.0;
        $countCapex = 0;
        foreach ($sumRows as $sr) {
            if ($sr['kategori'] === 'opex') {
                $totalOpex = (float) $sr['total'];
                $countOpex = (int) $sr['jml'];
            } elseif ($sr['kategori'] === 'capex') {
                $totalCapex = (float) $sr['total'];
                $countCapex = (int) $sr['jml'];
            }
        }

        $totalPages = max(1, (int) ceil($total / $limit));

        return view('finance/pengeluaran/index', [
            'title'      => 'Pengeluaran Sekolah (OPEX & CAPEX)',
            'activeMenu' => 'pengeluaran',
            'items'      => $items,
            'bulanNames' => self::BULAN_NAMES,
            'q'          => $q,
            'kategori'   => $kategori,
            'status'     => $status,
            'bulan'      => $bulan,
            'tahun'      => $tahun,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
            'totalOpex'  => $totalOpex,
            'countOpex'  => $countOpex,
            'totalCapex' => $totalCapex,
            'countCapex' => $countCapex,
        ]);
    }

    public function store()
    {
        if (! $this->validate($this->validationRules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = $this->extractPayload();
        if ($payload['judul'] === '' || $payload['sub_kategori'] === '' || $payload['nominal'] <= 0) {
            return redirect()->back()->withInput()->with('error', 'Judul, sub-kategori, dan nominal (> 0) wajib diisi.');
        }

        $tahunAktif = $this->getActiveTahunAjaran();
        $prefix     = $payload['kategori'] === 'capex' ? 'CPX' : 'OPX';
        $kode       = $prefix . '-' . date('Ym', strtotime($payload['tanggal_transaksi'])) . '-' . strtoupper(bin2hex(random_bytes(3)));
        $now        = date('Y-m-d H:i:s');

        $payload['school_id']           = $this->schoolId;
        $payload['kode_pengeluaran']    = $kode;
        $payload['tahun_ajaran_id']     = $tahunAktif ? (int) $tahunAktif['id'] : null;
        $payload['dibuat_oleh_user_id'] = (int) session()->get('user_id');
        $payload['status']              = 'valid';
        $payload['created_at']          = $now;
        $payload['updated_at']          = $now;

        $this->db->table('pengeluaran_sekolah')->insert($payload);

        return redirect()->to(site_url('finance/pengeluaran'))
            ->with('success', 'Pengeluaran ' . strtoupper($payload['kategori']) . " ($kode) berhasil dicatat.");
    }

    public function update(int $id)
    {
        $existing = $this->findOwned('pengeluaran_sekolah', $id);
        if (! $existing) {
            return redirect()->to(site_url('finance/pengeluaran'))->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        if ($existing['status'] === 'batal') {
            return redirect()->to(site_url('finance/pengeluaran'))->with('error', 'Transaksi yang sudah dibatalkan tidak dapat diubah.');
        }

        if (! $this->validate($this->validationRules())) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $payload = $this->extractPayload();
        if ($payload['judul'] === '' || $payload['sub_kategori'] === '' || $payload['nominal'] <= 0) {
            return redirect()->back()->with('error', 'Judul, sub-kategori, dan nominal (> 0) wajib diisi.');
        }

        $payload['updated_at'] = date('Y-m-d H:i:s');
        $this->db->table('pengeluaran_sekolah')->where('id', $id)->where('school_id', $this->schoolId)->update($payload);

        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'finance',
            'pengeluaran_sekolah',
            $id,
            'update_pengeluaran',
            'Memperbarui transaksi pengeluaran ' . $existing['kode_pengeluaran'],
            ['judul' => $existing['judul'], 'nominal' => $existing['nominal']],
            ['judul' => $payload['judul'], 'nominal' => $payload['nominal']],
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('finance/pengeluaran'))->with('success', 'Data pengeluaran berhasil diperbarui.');
    }

    public function batal(int $id)
    {
        $existing = $this->findOwned('pengeluaran_sekolah', $id);
        if (! $existing) {
            return redirect()->to(site_url('finance/pengeluaran'))->with('error', 'Data pengeluaran tidak ditemukan.');
        }

        $this->db->table('pengeluaran_sekolah')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'status'     => 'batal',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'finance',
            'pengeluaran_sekolah',
            $id,
            'cancel_pengeluaran',
            'Membatalkan pengeluaran ' . $existing['kode_pengeluaran'],
            ['status' => $existing['status'], 'nominal' => $existing['nominal']],
            ['status' => 'batal'],
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('finance/pengeluaran'))
            ->with('success', 'Transaksi pengeluaran ' . $existing['kode_pengeluaran'] . ' berhasil dibatalkan.');
    }

    private function validationRules(): array
    {
        return [
            'kategori'          => 'required|in_list[opex,capex]',
            'sub_kategori'      => 'required|max_length[80]',
            'judul'             => 'required|max_length[150]',
            'nominal'           => 'required|numeric|greater_than[0]',
            'tanggal_transaksi' => 'required|valid_date[Y-m-d]',
            'vendor'            => 'permit_empty|max_length[120]',
            'metode_bayar'      => 'required|in_list[tunai,transfer,qris]',
            'keterangan'        => 'permit_empty|max_length[2000]',
        ];
    }

    private function extractPayload(): array
    {
        $vendor     = trim((string) $this->request->getPost('vendor'));
        $keterangan = trim((string) $this->request->getPost('keterangan'));

        return [
            'kategori'          => (string) $this->request->getPost('kategori'),
            'sub_kategori'      => trim((string) $this->request->getPost('sub_kategori')),
            'judul'             => trim((string) $this->request->getPost('judul')),
            'nominal'           => round((float) $this->request->getPost('nominal'), 2),
            'tanggal_transaksi' => (string) $this->request->getPost('tanggal_transaksi'),
            'vendor'            => $vendor !== '' ? $vendor : null,
            'metode_bayar'      => (string) $this->request->getPost('metode_bayar'),
            'keterangan'        => $keterangan !== '' ? $keterangan : null,
        ];
    }
}
