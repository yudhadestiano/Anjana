<?php

namespace App\Controllers\Finance;

use App\Libraries\FinanceBillingService;
use App\Libraries\FinanceSppProofService;

class Pembayaran extends BaseFinanceController
{
    private FinanceBillingService $billing;

    public function __construct()
    {
        $this->billing = new FinanceBillingService();
    }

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
            ->orderBy("FIELD(t.status_pembayaran, 'belum_bayar', 'sebagian', 'lunas', 'dibatalkan')", '', false)
            ->orderBy('t.jatuh_tempo', 'ASC')
            ->orderBy('t.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        $today  = date('Y-m-d');
        $profil = profil_sekolah();
        foreach ($items as &$row) {
            $row['lifecycle'] = FinanceBillingService::computeTagihanLifecycle($row, $today);
            $row['wa_url']    = ((float) $row['lifecycle']['sisa'] > 0 && $row['lifecycle']['code'] !== 'VOID')
                ? FinanceSppProofService::buildWhatsAppTagihanUrl($row['no_hp_ortu'] ?? null, $row, $profil)
                : null;
        }
        unset($row);

        $summaryRow = $this->buildTagihanSummaryQuery($taId, $q, $jenis, $status, $kelasId, $bulan, $siswaId)
            ->get()
            ->getRowArray();

        // Hitung metrik Overdue & Pending Verification untuk kartu ringkasan Finance
        $overdueCount = (int) $this->db->table('tagihan_siswa')
            ->where('school_id', $this->schoolId)
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
            ->where('jatuh_tempo IS NOT NULL', null, false)
            ->where('jatuh_tempo <', $today)
            ->countAllResults();

        $pendingVerifCount = (int) $this->db->table('pembayaran_penerimaan')
            ->where('school_id', $this->schoolId)
            ->where('status_verifikasi', 'pending_verification')
            ->countAllResults();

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
            'title'             => 'Pembayaran Uang Masuk, SPP & Tagihan',
            'activeMenu'        => 'pembayaran',
            'tahunAktif'        => $tahunAktif,
            'items'             => $items,
            'summary'           => $summaryRow ?: ['total_tagihan' => 0, 'total_terbayar' => 0, 'total_potongan' => 0],
            'overdueCount'      => $overdueCount,
            'pendingVerifCount' => $pendingVerifCount,
            'kelasList'         => $kelasList,
            'tarifList'         => $tarifList,
            'siswaAktif'        => $siswaAktif,
            'bulanNames'        => FinanceBillingService::BULAN_NAMES,
            'jenisLabels'       => FinanceBillingService::JENIS_LABELS,
            'q'                 => $q,
            'jenis'             => $jenis,
            'status'            => $status,
            'kelasId'           => $kelasId,
            'bulan'             => $bulan,
            'siswaId'           => $siswaId,
            'page'              => $page,
            'totalPages'        => $totalPages,
            'total'             => $total,
        ]);
    }

    public function siswaTagihanJson(int $siswaId)
    {
        $siswa = $this->findOwned('siswa', $siswaId);
        if (! $siswa) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'items' => []]);
        }

        $rows = $this->db->table('tagihan_siswa')
            ->where('school_id', $this->schoolId)
            ->where('siswa_id', $siswaId)
            ->whereIn('status_pembayaran', ['belum_bayar', 'sebagian'])
            ->orderBy('jatuh_tempo', 'ASC')
            ->orderBy('tahun', 'ASC')
            ->orderBy('bulan', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $today = date('Y-m-d');
        $out   = [];
        foreach ($rows as $r) {
            $lc    = FinanceBillingService::computeTagihanLifecycle($r, $today);
            $out[] = [
                'id'           => (int) $r['id'],
                'keterangan'   => (string) $r['keterangan'],
                'jenis'        => (string) $r['jenis'],
                'jatuh_tempo'  => $r['jatuh_tempo'] ?: '-',
                'nominal'      => (float) $r['nominal_tagihan'],
                'terbayar'     => (float) $r['total_terbayar'],
                'sisa'         => $lc['sisa'],
                'status_code'  => $lc['code'],
                'status_label' => $lc['label'],
            ];
        }

        $depRow = $this->db->table('siswa_saldo_kredit')
            ->where('school_id', $this->schoolId)
            ->where('siswa_id', $siswaId)
            ->get()
            ->getRowArray();

        return $this->response->setJSON([
            'ok'      => true,
            'deposit' => (float) ($depRow['saldo'] ?? 0),
            'items'   => $out,
        ]);
    }

    public function aktivitas()
    {
        $q      = trim((string) ($this->request->getGet('q') ?? ''));
        $metode = (string) ($this->request->getGet('metode') ?? 'semua');
        $status = (string) ($this->request->getGet('status') ?? 'semua');
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit  = 20;
        $offset = ($page - 1) * $limit;

        $builder = $this->db->table('pembayaran_penerimaan pp')
            ->select('pp.*, s.nis, s.nama as nama_siswa, u1.username as operator_username, u2.username as verifier_username')
            ->join('siswa s', 's.id = pp.siswa_id', 'inner')
            ->join('users u1', 'u1.id = pp.dibuat_oleh_user_id', 'left')
            ->join('users u2', 'u2.id = pp.diverifikasi_oleh_user_id', 'left')
            ->where('pp.school_id', $this->schoolId);

        if (in_array($metode, ['tunai', 'transfer', 'qris', 'virtual_account'], true)) {
            $builder->where('pp.metode_bayar', $metode);
        }
        if (in_array($status, ['pending_verification', 'verified', 'rejected', 'reversed'], true)) {
            $builder->where('pp.status_verifikasi', $status);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('pp.kode_kuitansi', $q)
                ->orLike('pp.referensi_eksternal', $q)
                ->orLike('s.nis', $q)
                ->orLike('s.nama', $q)
                ->groupEnd();
        }

        $total = $builder->countAllResults(false);
        $items = $builder->orderBy("FIELD(pp.status_verifikasi, 'pending_verification', 'verified', 'rejected', 'reversed')", '', false)
            ->orderBy('pp.tanggal_bayar', 'DESC')
            ->orderBy('pp.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        // Ambil rincian tagihan yang dialokasikan untuk kuitansi di halaman ini
        $penerimaanIds = array_map(static fn ($r) => (int) $r['id'], $items);
        $allocMap      = [];
        if ($penerimaanIds !== []) {
            $allocRows = $this->db->table('pembayaran_alokasi pa')
                ->select('pa.*, t.keterangan, t.jenis')
                ->join('tagihan_siswa t', 't.id = pa.tagihan_id', 'inner')
                ->where('pa.school_id', $this->schoolId)
                ->whereIn('pa.penerimaan_id', $penerimaanIds)
                ->orderBy('pa.urutan', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($allocRows as $ar) {
                $allocMap[(int) $ar['penerimaan_id']][] = $ar;
            }
        }

        $totalVerified = (float) ($this->db->table('pembayaran_penerimaan')
            ->selectSum('total_diterima', 'total')
            ->where('school_id', $this->schoolId)
            ->where('status_verifikasi', 'verified')
            ->get()
            ->getRowArray()['total'] ?? 0);

        $totalPending = (float) ($this->db->table('pembayaran_penerimaan')
            ->selectSum('total_diterima', 'total')
            ->where('school_id', $this->schoolId)
            ->where('status_verifikasi', 'pending_verification')
            ->get()
            ->getRowArray()['total'] ?? 0);

        $totalPages = max(1, (int) ceil($total / $limit));

        return view('finance/pembayaran/aktivitas', [
            'title'         => 'Aktivitas Penerimaan & Verifikasi Pembayaran',
            'activeMenu'    => 'aktivitas',
            'items'         => $items,
            'allocMap'      => $allocMap,
            'totalVerified' => $totalVerified,
            'totalPending'  => $totalPending,
            'q'             => $q,
            'metode'        => $metode,
            'status'        => $status,
            'page'          => $page,
            'totalPages'    => $totalPages,
            'total'         => $total,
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
            'title'           => 'Master Tarif Biaya Pendidikan',
            'activeMenu'      => 'pembayaran',
            'items'           => $items,
            'tahunAjaranList' => $tahunAjaranList,
            'jenisLabels'     => FinanceBillingService::JENIS_LABELS,
        ]);
    }

    public function storeTarif()
    {
        $rules = [
            'tahun_ajaran_id' => 'required|is_natural_no_zero',
            'jenis'           => 'required|in_list[uang_masuk,spp,kegiatan,daftar_ulang,lainnya]',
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
        $bulanDari  = (int) ($this->request->getPost('bulan_dari') ?? $this->request->getPost('bulan') ?? 0);
        $bulanSampai = (int) ($this->request->getPost('bulan_sampai') ?? $bulanDari);
        $tahun      = (int) ($this->request->getPost('tahun') ?? date('Y'));

        if ($targetType === 'per_kelas' && ! $this->existsOwned('kelas', $kelasId)) {
            return redirect()->back()->with('error', 'Pilih kelas target yang valid terlebih dahulu.');
        }
        if ($targetType === 'satu_siswa' && ! $this->existsOwned('siswa', $siswaId)) {
            return redirect()->back()->with('error', 'Pilih siswa target yang valid terlebih dahulu.');
        }

        $res = $this->billing->generateTagihanPeriode(
            $this->schoolId,
            $tarifId,
            $targetType,
            $kelasId,
            $siswaId,
            $bulanDari,
            $bulanSampai,
            $tahun,
            $jatuhTempo,
            (int) session()->get('user_id')
        );

        return redirect()->to(site_url('finance/pembayaran'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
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

        $lifecycle = FinanceBillingService::computeTagihanLifecycle($tagihan);

        $potongan = $this->db->table('tagihan_potongan tp')
            ->select('tp.*, u1.username as creator_username, u2.username as revoker_username')
            ->join('users u1', 'u1.id = tp.dibuat_oleh_user_id', 'left')
            ->join('users u2', 'u2.id = tp.dibatalkan_oleh_user_id', 'left')
            ->where('tp.school_id', $this->schoolId)
            ->where('tp.tagihan_id', $tagihanId)
            ->orderBy('tp.id', 'DESC')
            ->get()
            ->getResultArray();

        $penerimaanList = $this->db->table('pembayaran_alokasi pa')
            ->select('pa.nominal_alokasi, pa.status as alokasi_status, pp.*, u1.username as operator_username, u2.username as verifier_username')
            ->join('pembayaran_penerimaan pp', 'pp.id = pa.penerimaan_id', 'inner')
            ->join('users u1', 'u1.id = pp.dibuat_oleh_user_id', 'left')
            ->join('users u2', 'u2.id = pp.diverifikasi_oleh_user_id', 'left')
            ->where('pa.school_id', $this->schoolId)
            ->where('pa.tagihan_id', $tagihanId)
            ->orderBy('pp.id', 'DESC')
            ->get()
            ->getResultArray();

        $depRow = $this->db->table('siswa_saldo_kredit')
            ->where('school_id', $this->schoolId)
            ->where('siswa_id', (int) $tagihan['siswa_id'])
            ->get()
            ->getRowArray();

        $penerimaanIds = array_map(static fn ($r) => (int) $r['id'], $penerimaanList);
        $auditBuilder  = $this->db->table('finance_audit_logs fl')
            ->select('fl.*, u.username as actor_username')
            ->join('users u', 'u.id = fl.actor_user_id', 'left')
            ->where('fl.school_id', $this->schoolId)
            ->groupStart()
                ->groupStart()
                    ->where('fl.entity_type', 'tagihan_siswa')
                    ->where('fl.entity_id', $tagihanId)
                ->groupEnd();
        if ($penerimaanIds !== []) {
            $auditBuilder->orGroupStart()
                ->where('fl.entity_type', 'pembayaran_penerimaan')
                ->whereIn('fl.entity_id', $penerimaanIds)
                ->groupEnd();
        }
        $auditLogs = $auditBuilder->groupEnd()
            ->orderBy('fl.id', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        return view('finance/pembayaran/detail', [
            'title'          => 'Detail Tagihan & Kuitansi Pembayaran',
            'activeMenu'     => 'pembayaran',
            'tagihan'        => $tagihan,
            'lifecycle'      => $lifecycle,
            'potongan'       => $potongan,
            'penerimaanList' => $penerimaanList,
            'depositSaldo'   => (float) ($depRow['saldo'] ?? 0),
            'auditLogs'      => $auditLogs,
        ]);
    }

    public function bayar(int $tagihanId)
    {
        $rules = [
            'jumlah_bayar' => 'required|numeric|greater_than[0]',
            'metode_bayar' => 'required|in_list[tunai,transfer,qris,virtual_account]',
            'catatan'      => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $tagihan = $this->findOwned('tagihan_siswa', $tagihanId);
        if (! $tagihan) {
            return redirect()->to(site_url('finance/pembayaran'))->with('error', 'Tagihan tidak ditemukan.');
        }

        $jumlahBayar = round((float) $this->request->getPost('jumlah_bayar'), 2);
        $metode      = (string) $this->request->getPost('metode_bayar');
        $verifMode   = (string) ($this->request->getPost('verifikasi_mode') ?? 'verified');
        $ref         = trim((string) ($this->request->getPost('referensi_eksternal') ?? ''));
        $catatan     = trim((string) ($this->request->getPost('catatan') ?? ''));
        $tglRaw      = trim((string) ($this->request->getPost('tanggal_bayar') ?? ''));
        $tanggal     = $tglRaw !== '' ? date('Y-m-d H:i:s', strtotime($tglRaw)) : date('Y-m-d H:i:s');
        $idemp       = trim((string) ($this->request->getPost('idempotency_key') ?? ''));
        $allowDep    = $this->request->getPost('simpan_kelebihan_deposit') === '1';

        $res = $this->billing->recordPayment(
            $this->schoolId,
            (int) $tagihan['siswa_id'],
            [$tagihanId],
            $jumlahBayar,
            $metode,
            $tanggal,
            $verifMode,
            $ref !== '' ? $ref : null,
            $catatan !== '' ? $catatan : null,
            $idemp !== '' ? $idemp : null,
            $allowDep,
            (int) session()->get('user_id')
        );

        $redirectTo = $this->request->getPost('redirect_to') === 'detail'
            ? site_url('finance/pembayaran/detail/' . $tagihanId)
            : site_url('finance/pembayaran');

        return redirect()->to($redirectTo)
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function bayarMulti()
    {
        $rules = [
            'siswa_id'     => 'required|is_natural_no_zero',
            'jumlah_bayar' => 'required|numeric|greater_than[0]',
            'metode_bayar' => 'required|in_list[tunai,transfer,qris,virtual_account]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $siswaId     = (int) $this->request->getPost('siswa_id');
        $tagihanIds  = (array) ($this->request->getPost('tagihan_ids') ?? []);
        $jumlahBayar = round((float) $this->request->getPost('jumlah_bayar'), 2);
        $metode      = (string) $this->request->getPost('metode_bayar');
        $verifMode   = (string) ($this->request->getPost('verifikasi_mode') ?? 'verified');
        $ref         = trim((string) ($this->request->getPost('referensi_eksternal') ?? ''));
        $catatan     = trim((string) ($this->request->getPost('catatan') ?? ''));
        $tglRaw      = trim((string) ($this->request->getPost('tanggal_bayar') ?? ''));
        $tanggal     = $tglRaw !== '' ? date('Y-m-d H:i:s', strtotime($tglRaw)) : date('Y-m-d H:i:s');
        $idemp       = trim((string) ($this->request->getPost('idempotency_key') ?? ''));
        $allowDep    = $this->request->getPost('simpan_kelebihan_deposit') === '1';

        $res = $this->billing->recordPayment(
            $this->schoolId,
            $siswaId,
            $tagihanIds,
            $jumlahBayar,
            $metode,
            $tanggal,
            $verifMode,
            $ref !== '' ? $ref : null,
            $catatan !== '' ? $catatan : null,
            $idemp !== '' ? $idemp : null,
            $allowDep,
            (int) session()->get('user_id')
        );

        return redirect()->to(site_url('finance/pembayaran/aktivitas'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function verifikasiPenerimaan(int $penerimaanId)
    {
        $ref = trim((string) ($this->request->getPost('referensi_eksternal') ?? ''));
        $res = $this->billing->verifyPayment(
            $this->schoolId,
            $penerimaanId,
            (int) session()->get('user_id'),
            $ref !== '' ? $ref : null
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function batalPenerimaan(int $penerimaanId)
    {
        $reason = trim((string) ($this->request->getPost('alasan_batal') ?? ''));
        $res    = $this->billing->reverseOrRejectPayment(
            $this->schoolId,
            $penerimaanId,
            $reason,
            (int) session()->get('user_id')
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function batalTransaksi(int $trxId)
    {
        $trx = $this->findOwned('pembayaran_transaksi', $trxId);
        if (! $trx) {
            return redirect()->to(site_url('finance/pembayaran'))->with('error', 'Transaksi tidak ditemukan.');
        }

        $penerimaanId = (int) ($trx['penerimaan_id'] ?? 0);
        if ($penerimaanId <= 0) {
            return redirect()->to(site_url('finance/pembayaran/detail/' . (int) $trx['tagihan_id']))
                ->with('error', 'Referensi kuitansi penerimaan tidak ditemukan.');
        }

        $reason = trim((string) ($this->request->getPost('alasan_batal') ?? 'Dibatalkan dari detail tagihan'));
        $res    = $this->billing->reverseOrRejectPayment(
            $this->schoolId,
            $penerimaanId,
            $reason,
            (int) session()->get('user_id')
        );

        return redirect()->to(site_url('finance/pembayaran/detail/' . (int) $trx['tagihan_id']))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function applyDiskon(int $tagihanId)
    {
        $rules = [
            'jenis_keringanan' => 'required|in_list[beasiswa,keringanan,diskon_lunas,koreksi]',
            'tipe_nilai'       => 'required|in_list[nominal,persen]',
            'nilai_input'      => 'required|numeric|greater_than[0]',
            'alasan'           => 'required|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $res = $this->billing->applyDiscount(
            $this->schoolId,
            $tagihanId,
            (string) $this->request->getPost('jenis_keringanan'),
            (string) $this->request->getPost('tipe_nilai'),
            (float) $this->request->getPost('nilai_input'),
            (string) $this->request->getPost('alasan'),
            (int) session()->get('user_id')
        );

        return redirect()->to(site_url('finance/pembayaran/detail/' . $tagihanId))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function batalDiskon(int $potonganId)
    {
        $reason = trim((string) ($this->request->getPost('alasan') ?? 'Pembatalan potongan tagihan'));
        $res    = $this->billing->revokeDiscount(
            $this->schoolId,
            $potonganId,
            $reason,
            (int) session()->get('user_id')
        );

        return redirect()->back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function batalTagihan(int $tagihanId)
    {
        $reason = trim((string) ($this->request->getPost('alasan') ?? ''));
        $res    = $this->billing->cancelTagihan(
            $this->schoolId,
            $tagihanId,
            $reason,
            (int) session()->get('user_id')
        );

        return redirect()->to(site_url('finance/pembayaran/detail/' . $tagihanId))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    private function buildTagihanQuery(int $taId, string $q, string $jenis, string $status, int $kelasId, int $bulan, int $siswaId)
    {
        $builder = $this->db->table('tagihan_siswa t')
            ->select('t.*, s.nis, s.nama as nama_siswa, s.nama_ortu, s.no_hp_ortu, k.nama_kelas')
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
            ->selectSum('t.total_potongan', 'total_potongan')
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

        if (in_array($jenis, ['uang_masuk', 'spp', 'kegiatan', 'daftar_ulang', 'lainnya'], true)) {
            $builder->where('t.jenis', $jenis);
        }

        $today = date('Y-m-d');
        if ($status === 'overdue') {
            $builder->whereIn('t.status_pembayaran', ['belum_bayar', 'sebagian'])
                ->where('t.jatuh_tempo IS NOT NULL', null, false)
                ->where('t.jatuh_tempo <', $today);
        } elseif ($status === 'semua') {
            $builder->where('t.status_pembayaran !=', 'dibatalkan');
        } elseif (in_array($status, ['belum_bayar', 'sebagian', 'lunas', 'dibatalkan'], true)) {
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

    public function cetakKuitansi(int $penerimaanId)
    {
        $svc     = new FinanceBillingService($this->db);
        $payload = $svc->getReceiptPayload($this->schoolId, $penerimaanId);
        if (! $payload) {
            return redirect()->to(site_url('finance/pembayaran/aktivitas'))->with('error', 'Data kuitansi tidak ditemukan.');
        }

        return view('finance/pembayaran/kuitansi_cetak', [
            'title'       => 'Kuitansi ' . ($payload['penerimaan']['kode_kuitansi'] ?? ''),
            'profil'      => profil_sekolah(),
            'capUrl'      => sekolah_cap_url(),
            'receipt'     => $payload,
            'backUrl'     => site_url('finance/pembayaran/aktivitas'),
        ]);
    }

    public function tunggakan()
    {
        $tahunAktif  = $this->getActiveTahunAjaran();
        $taId        = $tahunAktif ? (int) $tahunAktif['id'] : 0;
        $kelasList   = $taId > 0
            ? $this->db->table('kelas')->where('school_id', $this->schoolId)->where('tahun_ajaran_id', $taId)->orderBy('nama_kelas', 'ASC')->get()->getResultArray()
            : [];
        $kelasId     = (int) ($this->request->getGet('kelas_id') ?? 0);
        $onlyOverdue = (string) ($this->request->getGet('overdue') ?? '') === '1';

        $svc   = new FinanceBillingService($this->db);
        $items = $svc->getArrearsByStudent($this->schoolId, $kelasId, $onlyOverdue);

        $totalNominal = 0.0;
        foreach ($items as $it) {
            $totalNominal += (float) ($it['total_sisa'] ?? 0);
        }

        return view('finance/pembayaran/tunggakan', [
            'title'        => 'Daftar Tunggakan Siswa & Pengingat WA',
            'activeMenu'   => 'pembayaran',
            'kelasList'    => $kelasList,
            'kelasId'      => $kelasId,
            'onlyOverdue'  => $onlyOverdue,
            'items'        => $items,
            'totalNominal' => $totalNominal,
            'profil'       => profil_sekolah(),
        ]);
    }

    public function suratTagihan(int $siswaId)
    {
        $svc     = new FinanceBillingService($this->db);
        $payload = $svc->getStudentArrearsPayload($this->schoolId, $siswaId);
        if (! $payload) {
            return redirect()->to(site_url('finance/pembayaran/tunggakan'))->with('error', 'Data siswa tidak ditemukan.');
        }

        $tglRaw = trim((string) ($this->request->getGet('tanggal') ?? date('Y-m-d')));
        $tgl    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglRaw) === 1 ? $tglRaw : date('Y-m-d');

        return view('finance/pembayaran/surat_tagihan_cetak', [
            'title'   => 'Surat Pemberitahuan Tagihan — ' . ($payload['siswa']['nama'] ?? ''),
            'profil'  => profil_sekolah(),
            'capUrl'  => sekolah_cap_url(),
            'payload' => $payload,
            'tanggal' => $tgl,
            'backUrl' => site_url('finance/pembayaran/tunggakan'),
        ]);
    }
}
