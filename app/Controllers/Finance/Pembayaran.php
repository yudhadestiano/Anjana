<?php

namespace App\Controllers\Finance;

class Pembayaran extends BaseFinanceController
{
    private const BULAN_NAMES = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index()
    {
        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = $tahunAktif ? (int) $tahunAktif['id'] : 0;

        $q       = trim((string) ($this->request->getGet('q') ?? ''));
        $jenis   = (string) ($this->request->getGet('jenis') ?? 'semua');
        $status  = (string) ($this->request->getGet('status') ?? 'semua');
        $kelasId = (int) ($this->request->getGet('kelas_id') ?? 0);
        $bulan   = (int) ($this->request->getGet('bulan') ?? 0);
        $siswaId = (int) ($this->request->getGet('siswa_id') ?? 0);
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit   = 15;
        $offset  = ($page - 1) * $limit;

        $builder = $this->buildTagihanQuery($taId, $q, $jenis, $status, $kelasId, $bulan, $siswaId);
        $total   = $builder->countAllResults(false);
        $items   = $builder
            ->orderBy("FIELD(t.status_pembayaran, 'belum_bayar', 'sebagian', 'lunas')", '', false)
            ->orderBy('t.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $summaryRow = $this->buildTagihanSummaryQuery($taId, $q, $jenis, $status, $kelasId, $bulan, $siswaId)
            ->get()
            ->getRowArray();

        $kelasList = $taId > 0
            ? $this->db->table('kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];

        $tarifList = $taId > 0
            ? $this->db->table('tarif_pembayaran')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->where('is_aktif', 1)
                ->orderBy('jenis', 'ASC')
                ->get()
                ->getResultArray()
            : [];

        $siswaAktif = $this->db->table('siswa')
            ->select('id, nis, nama')
            ->where('school_id', $this->schoolId)
            ->where('status', 'aktif')
            ->orderBy('nama', 'ASC')
            ->get()
            ->getResultArray();

        $totalPages = max(1, (int) ceil($total / $limit));

        return view('finance/pembayaran/index', [
            'title'      => 'Pembayaran Uang Masuk & SPP',
            'activeMenu' => 'pembayaran',
            'tahunAktif' => $tahunAktif,
            'items'      => $items,
            'summary'    => $summaryRow ?: ['total_tagihan' => 0, 'total_terbayar' => 0],
            'kelasList'  => $kelasList,
            'tarifList'  => $tarifList,
            'siswaAktif' => $siswaAktif,
            'bulanNames' => self::BULAN_NAMES,
            'q'          => $q,
            'jenis'      => $jenis,
            'status'     => $status,
            'kelasId'    => $kelasId,
            'bulan'      => $bulan,
            'siswaId'    => $siswaId,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ]);
    }

    public function aktivitas()
    {
        $q      = trim((string) ($this->request->getGet('q') ?? ''));
        $metode = (string) ($this->request->getGet('metode') ?? 'semua');
        $status = (string) ($this->request->getGet('status') ?? 'semua');
        $jenis  = (string) ($this->request->getGet('jenis') ?? 'semua');
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $builder = $this->db->table('pembayaran_transaksi p')
            ->select('p.*, t.keterangan, t.jenis, s.nis, s.nama as nama_siswa, u.username as operator_username')
            ->join('tagihan_siswa t', 't.id = p.tagihan_id', 'inner')
            ->join('siswa s', 's.id = p.siswa_id', 'inner')
            ->join('users u', 'u.id = p.dibuat_oleh_user_id', 'left')
            ->where('p.school_id', $this->schoolId);

        if (in_array($metode, ['tunai', 'transfer', 'qris'], true)) {
            $builder->where('p.metode_bayar', $metode);
        }
        if (in_array($status, ['valid', 'batal'], true)) {
            $builder->where('p.status', $status);
        }
        if (in_array($jenis, ['uang_masuk', 'spp'], true)) {
            $builder->where('t.jenis', $jenis);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('p.kode_transaksi', $q)
                ->orLike('s.nis', $q)
                ->orLike('s.nama', $q)
                ->orLike('t.keterangan', $q)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $items = $builder->orderBy('p.tanggal_bayar', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $totalValid = (float) ($this->db->table('pembayaran_transaksi')
            ->selectSum('jumlah_bayar', 'total')
            ->where('school_id', $this->schoolId)
            ->where('status', 'valid')
            ->get()
            ->getRowArray()['total'] ?? 0);

        $totalPages = max(1, (int) ceil($total / $limit));

        return view('finance/pembayaran/aktivitas', [
            'title'      => 'Aktivitas Pembayaran SPP & Uang Masuk',
            'activeMenu' => 'aktivitas',
            'items'      => $items,
            'totalValid' => $totalValid,
            'q'          => $q,
            'metode'     => $metode,
            'status'     => $status,
            'jenis'      => $jenis,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ]);
    }

    public function tarif()
    {
        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $items = $this->db->table('tarif_pembayaran tp')
            ->select('tp.*, ta.nama as ta_nama, ta.semester as ta_semester')
            ->join('tahun_ajaran ta', 'ta.id = tp.tahun_ajaran_id', 'inner')
            ->where('tp.school_id', $this->schoolId)
            ->orderBy('ta.id', 'DESC')
            ->orderBy('tp.jenis', 'ASC')
            ->orderBy('tp.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('finance/pembayaran/tarif', [
            'title'           => 'Master Tarif Uang Masuk & SPP',
            'activeMenu'      => 'pembayaran',
            'items'           => $items,
            'tahunAjaranList' => $tahunAjaranList,
        ]);
    }

    public function storeTarif()
    {
        $rules = [
            'tahun_ajaran_id' => 'required|is_natural_no_zero',
            'jenis'           => 'required|in_list[uang_masuk,spp]',
            'nama_tarif'      => 'required|max_length[100]',
            'nominal'         => 'required|numeric|greater_than[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $taId      = (int) $this->request->getPost('tahun_ajaran_id');
        $jenis     = (string) $this->request->getPost('jenis');
        $namaTarif = trim((string) $this->request->getPost('nama_tarif'));
        $nominal   = round((float) $this->request->getPost('nominal'), 2);

        if ($namaTarif === '' || $nominal <= 0) {
            return redirect()->back()->withInput()->with('error', 'Nama tarif dan nominal (> 0) wajib diisi.');
        }

        if (! $this->existsOwned('tahun_ajaran', $taId)) {
            return redirect()->back()->withInput()->with('error', 'Tahun ajaran tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('tarif_pembayaran')->insert([
            'school_id'       => $this->schoolId,
            'tahun_ajaran_id' => $taId,
            'jenis'           => $jenis,
            'nama_tarif'      => $namaTarif,
            'nominal'         => $nominal,
            'is_aktif'        => 1,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return redirect()->to(site_url('finance/pembayaran/tarif'))->with('success', 'Tarif pembayaran berhasil ditambahkan.');
    }

    public function updateTarif(int $id)
    {
        $existing = $this->findOwned('tarif_pembayaran', $id);
        if (! $existing) {
            return redirect()->to(site_url('finance/pembayaran/tarif'))->with('error', 'Tarif tidak ditemukan.');
        }

        $rules = [
            'nama_tarif' => 'required|max_length[100]',
            'nominal'    => 'required|numeric|greater_than[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $namaTarif = trim((string) $this->request->getPost('nama_tarif'));
        $nominal   = round((float) $this->request->getPost('nominal'), 2);

        if ($namaTarif === '' || $nominal <= 0) {
            return redirect()->back()->with('error', 'Nama tarif dan nominal harus lebih dari 0.');
        }

        $this->db->table('tarif_pembayaran')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'nama_tarif' => $namaTarif,
            'nominal'    => $nominal,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('finance/pembayaran/tarif'))->with('success', 'Tarif pembayaran berhasil diperbarui.');
    }

    public function toggleTarif(int $id)
    {
        $tarif = $this->findOwned('tarif_pembayaran', $id);
        if (! $tarif) {
            return redirect()->to(site_url('finance/pembayaran/tarif'))->with('error', 'Tarif tidak ditemukan.');
        }

        $newActive = (int) $tarif['is_aktif'] === 1 ? 0 : 1;
        $this->db->table('tarif_pembayaran')->where('id', $id)->where('school_id', $this->schoolId)->update([
            'is_aktif'   => $newActive,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('finance/pembayaran/tarif'))
            ->with('success', 'Status tarif "' . $tarif['nama_tarif'] . '" berhasil diubah.');
    }

    public function generateTagihan()
    {
        $rules = [
            'tarif_id'    => 'required|is_natural_no_zero',
            'target_type' => 'required|in_list[semua_aktif,per_kelas,satu_siswa]',
            'jatuh_tempo' => 'permit_empty|valid_date[Y-m-d]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $tarifId    = (int) $this->request->getPost('tarif_id');
        $targetType = (string) $this->request->getPost('target_type');
        $kelasId    = (int) $this->request->getPost('kelas_id');
        $siswaId    = (int) $this->request->getPost('siswa_id');
        $jatuhTempo = trim((string) $this->request->getPost('jatuh_tempo'));

        $tarif = $this->db->table('tarif_pembayaran')
            ->where('id', $tarifId)
            ->where('school_id', $this->schoolId)
            ->where('is_aktif', 1)
            ->get()
            ->getRowArray();

        if (! $tarif) {
            return redirect()->back()->with('error', 'Tarif pembayaran tidak ditemukan atau nonaktif.');
        }

        $taId  = (int) $tarif['tahun_ajaran_id'];
        $jenis = (string) $tarif['jenis'];

        $bulan = null;
        $tahun = null;
        if ($jenis === 'spp') {
            $bulan = (int) $this->request->getPost('bulan');
            $tahun = (int) $this->request->getPost('tahun');
            if ($bulan < 1 || $bulan > 12 || $tahun < 2020 || $tahun > 2100) {
                return redirect()->back()->with('error', 'Untuk tagihan SPP bulanan, bulan (1-12) dan tahun wajib valid.');
            }
            $keterangan = 'SPP ' . (self::BULAN_NAMES[$bulan] ?? $bulan) . ' ' . $tahun;
        } else {
            $keterangan = (string) $tarif['nama_tarif'];
        }

        $siswaBuilder = $this->db->table('siswa s')
            ->select('s.id')
            ->where('s.school_id', $this->schoolId)
            ->where('s.status', 'aktif');
        if ($targetType === 'per_kelas') {
            if ($kelasId <= 0 || ! $this->existsOwned('kelas', $kelasId)) {
                return redirect()->back()->with('error', 'Pilih kelas target yang valid terlebih dahulu.');
            }
            $siswaBuilder->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = s.school_id AND pk.tahun_ajaran_id = ' . (int) $taId, 'inner')
                ->where('pk.kelas_id', $kelasId);
        } elseif ($targetType === 'satu_siswa') {
            if ($siswaId <= 0) {
                return redirect()->back()->with('error', 'Pilih siswa target terlebih dahulu.');
            }
            $siswaBuilder->where('s.id', $siswaId);
        }

        $targets = $siswaBuilder->get()->getResultArray();
        if ($targets === []) {
            return redirect()->back()->with('error', 'Tidak ada siswa aktif yang cocok dengan target yang dipilih.');
        }

        $now     = date('Y-m-d H:i:s');
        $created = 0;
        $skipped = 0;

        $this->db->transBegin();

        foreach ($targets as $t) {
            $sid = (int) $t['id'];

            $dupBuilder = $this->db->table('tagihan_siswa')
                ->where('school_id', $this->schoolId)
                ->where('siswa_id', $sid)
                ->where('tahun_ajaran_id', $taId)
                ->where('jenis', $jenis);

            if ($jenis === 'spp') {
                $dupBuilder->where('bulan', $bulan)->where('tahun', $tahun);
            }

            if ($dupBuilder->countAllResults() > 0) {
                $skipped++;
                continue;
            }

            $this->db->table('tagihan_siswa')->insert([
                'school_id'         => $this->schoolId,
                'siswa_id'          => $sid,
                'tahun_ajaran_id'   => $taId,
                'tarif_id'          => $tarifId,
                'jenis'             => $jenis,
                'bulan'             => $bulan,
                'tahun'             => $tahun,
                'keterangan'        => $keterangan,
                'nominal_tagihan'   => $tarif['nominal'],
                'total_terbayar'    => 0.00,
                'status_pembayaran' => 'belum_bayar',
                'jatuh_tempo'       => $jatuhTempo !== '' ? $jatuhTempo : null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $created++;
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Gagal membuat tagihan.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('finance/pembayaran'))
            ->with('success', "Berhasil membuat $created tagihan baru ($skipped dilewati karena sudah ada).");
    }

    public function detail(int $tagihanId)
    {
        $tagihan = $this->db->table('tagihan_siswa t')
            ->select('t.*, s.nis, s.nama as nama_siswa, s.nama_ortu, s.no_hp_ortu, ta.nama as ta_nama, ta.semester as ta_semester, k.nama_kelas')
            ->join('siswa s', 's.id = t.siswa_id', 'inner')
            ->join('tahun_ajaran ta', 'ta.id = t.tahun_ajaran_id', 'inner')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = t.school_id AND pk.tahun_ajaran_id = t.tahun_ajaran_id', 'left')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = t.school_id', 'left')
            ->where('t.id', $tagihanId)
            ->where('t.school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        if (! $tagihan) {
            return redirect()->to(site_url('finance/pembayaran'))->with('error', 'Tagihan tidak ditemukan.');
        }

        $transaksi = $this->db->table('pembayaran_transaksi p')
            ->select('p.*, u.username as operator_username')
            ->join('users u', 'u.id = p.dibuat_oleh_user_id', 'left')
            ->where('p.tagihan_id', $tagihanId)
            ->where('p.school_id', $this->schoolId)
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('finance/pembayaran/detail', [
            'title'      => 'Detail Tagihan & Kuitansi Pembayaran',
            'activeMenu' => 'pembayaran',
            'tagihan'    => $tagihan,
            'transaksi'  => $transaksi,
        ]);
    }

    public function bayar(int $tagihanId)
    {
        $rules = [
            'jumlah_bayar' => 'required|numeric|greater_than[0]',
            'metode_bayar' => 'required|in_list[tunai,transfer,qris]',
            'catatan'      => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $jumlahBayar = round((float) $this->request->getPost('jumlah_bayar'), 2);
        $metode      = (string) $this->request->getPost('metode_bayar');
        $catatan     = trim((string) $this->request->getPost('catatan'));
        $tglRaw      = trim((string) $this->request->getPost('tanggal_bayar'));
        $tanggal     = $tglRaw !== '' ? date('Y-m-d H:i:s', strtotime($tglRaw)) : date('Y-m-d H:i:s');

        $this->db->transBegin();

        $tagihan = $this->db->query('SELECT * FROM tagihan_siswa WHERE id = ? AND school_id = ? FOR UPDATE', [$tagihanId, $this->schoolId])->getRowArray();
        if (! $tagihan) {
            $this->db->transRollback();

            return redirect()->to(site_url('finance/pembayaran'))->with('error', 'Tagihan tidak ditemukan.');
        }

        $sisa = round((float) $tagihan['nominal_tagihan'] - (float) $tagihan['total_terbayar'], 2);
        if ($sisa <= 0) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Tagihan ini sudah berstatus lunas.');
        }

        if ($jumlahBayar <= 0 || $jumlahBayar > $sisa) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Jumlah bayar harus lebih dari 0 dan tidak melebihi sisa tagihan (Rp ' . number_format($sisa, 0, ',', '.') . ').');
        }

        $kode = 'TRX-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $now  = date('Y-m-d H:i:s');

        $this->db->table('pembayaran_transaksi')->insert([
            'school_id'           => $this->schoolId,
            'kode_transaksi'      => $kode,
            'tagihan_id'          => $tagihanId,
            'siswa_id'            => (int) $tagihan['siswa_id'],
            'tanggal_bayar'       => $tanggal,
            'jumlah_bayar'        => $jumlahBayar,
            'metode_bayar'        => $metode,
            'catatan'             => $catatan !== '' ? $catatan : null,
            'dibuat_oleh_user_id' => (int) session()->get('user_id'),
            'status'              => 'valid',
            'created_at'          => $now,
        ]);

        $this->recalculateTagihan($tagihanId, (float) $tagihan['nominal_tagihan']);

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Gagal mencatat pembayaran.');
        }

        $this->db->transCommit();

        $redirectTo = $this->request->getPost('redirect_to') === 'detail'
            ? site_url('finance/pembayaran/detail/' . $tagihanId)
            : site_url('finance/pembayaran');

        return redirect()->to($redirectTo)
            ->with('success', "Pembayaran $kode sebesar Rp " . number_format($jumlahBayar, 0, ',', '.') . ' berhasil dicatat.');
    }

    public function batalTransaksi(int $trxId)
    {
        $this->db->transBegin();

        $trx = $this->db->query('SELECT * FROM pembayaran_transaksi WHERE id = ? AND school_id = ? FOR UPDATE', [$trxId, $this->schoolId])->getRowArray();
        if (! $trx) {
            $this->db->transRollback();

            return redirect()->to(site_url('finance/pembayaran'))->with('error', 'Transaksi tidak ditemukan.');
        }

        if ($trx['status'] === 'batal') {
            $this->db->transRollback();

            return redirect()->to(site_url('finance/pembayaran/detail/' . (int) $trx['tagihan_id']))
                ->with('error', 'Transaksi ini sudah dibatalkan sebelumnya.');
        }

        $this->db->table('pembayaran_transaksi')->where('id', $trxId)->where('school_id', $this->schoolId)->update(['status' => 'batal']);

        $tagihan = $this->db->table('tagihan_siswa')->where('id', (int) $trx['tagihan_id'])->where('school_id', $this->schoolId)->get()->getRowArray();
        if ($tagihan) {
            $this->recalculateTagihan((int) $tagihan['id'], (float) $tagihan['nominal_tagihan']);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();

            return redirect()->back()->with('error', 'Gagal membatalkan transaksi.');
        }

        $this->db->transCommit();

        return redirect()->to(site_url('finance/pembayaran/detail/' . (int) $trx['tagihan_id']))
            ->with('success', 'Transaksi ' . $trx['kode_transaksi'] . ' berhasil dibatalkan dan status tagihan diperbarui.');
    }

    private function recalculateTagihan(int $tagihanId, float $nominalTagihan): void
    {
        $sumRow = $this->db->table('pembayaran_transaksi')
            ->selectSum('jumlah_bayar', 'total')
            ->where('school_id', $this->schoolId)
            ->where('tagihan_id', $tagihanId)
            ->where('status', 'valid')
            ->get()
            ->getRowArray();

        $totalTerbayar = round((float) ($sumRow['total'] ?? 0), 2);
        $statusBaru    = $totalTerbayar <= 0
            ? 'belum_bayar'
            : ($totalTerbayar >= $nominalTagihan ? 'lunas' : 'sebagian');

        $this->db->table('tagihan_siswa')->where('id', $tagihanId)->where('school_id', $this->schoolId)->update([
            'total_terbayar'    => $totalTerbayar,
            'status_pembayaran' => $statusBaru,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
    }

    private function buildTagihanQuery(int $taId, string $q, string $jenis, string $status, int $kelasId, int $bulan, int $siswaId)
    {
        $builder = $this->db->table('tagihan_siswa t')
            ->select('t.*, s.nis, s.nama as nama_siswa, k.nama_kelas')
            ->join('siswa s', 's.id = t.siswa_id', 'inner')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = t.school_id AND pk.tahun_ajaran_id = t.tahun_ajaran_id', 'left')
            ->join('kelas k', 'k.id = pk.kelas_id AND k.school_id = t.school_id', 'left')
            ->where('t.school_id', $this->schoolId);

        $this->applyTagihanFilters($builder, $taId, $q, $jenis, $status, $kelasId, $bulan, $siswaId);

        return $builder;
    }

    private function buildTagihanSummaryQuery(int $taId, string $q, string $jenis, string $status, int $kelasId, int $bulan, int $siswaId)
    {
        $builder = $this->db->table('tagihan_siswa t')
            ->selectSum('t.nominal_tagihan', 'total_tagihan')
            ->selectSum('t.total_terbayar', 'total_terbayar')
            ->join('siswa s', 's.id = t.siswa_id', 'inner')
            ->join('penempatan_kelas pk', 'pk.siswa_id = s.id AND pk.school_id = t.school_id AND pk.tahun_ajaran_id = t.tahun_ajaran_id', 'left')
            ->where('t.school_id', $this->schoolId);

        $this->applyTagihanFilters($builder, $taId, $q, $jenis, $status, $kelasId, $bulan, $siswaId);

        return $builder;
    }

    private function applyTagihanFilters($builder, int $taId, string $q, string $jenis, string $status, int $kelasId, int $bulan, int $siswaId): void
    {
        if ($taId > 0) {
            $builder->where('t.tahun_ajaran_id', $taId);
        }

        if (in_array($jenis, ['uang_masuk', 'spp'], true)) {
            $builder->where('t.jenis', $jenis);
        }

        if (in_array($status, ['belum_bayar', 'sebagian', 'lunas'], true)) {
            $builder->where('t.status_pembayaran', $status);
        }

        if ($kelasId > 0) {
            $builder->where('pk.kelas_id', $kelasId);
        }

        if ($bulan >= 1 && $bulan <= 12) {
            $builder->where('t.bulan', $bulan);
        }

        if ($siswaId > 0) {
            $builder->where('t.siswa_id', $siswaId);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('s.nis', $q)
                ->orLike('s.nama', $q)
                ->orLike('t.keterangan', $q)
                ->groupEnd();
        }
    }
}
