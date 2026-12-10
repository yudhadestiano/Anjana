<?php

namespace App\Controllers\Admin;

use App\Libraries\PpdbService;
use App\Models\PpdbApplicantModel;
use App\Models\PpdbDocumentModel;
use App\Models\PpdbPaymentModel;
use App\Models\PpdbPeriodModel;
use App\Models\PpdbStatusLogModel;

/**
 * Panel Admin / Panitia PPDB Sekolah.
 * Seluruh operasi selalu terikat ke $this->schoolId dari sesi terverifikasi.
 */
class Ppdb extends BaseAdminController
{
    public function index()
    {
        $statusFilter = trim((string) ($this->request->getGet('status') ?? 'semua'));
        $payFilter    = trim((string) ($this->request->getGet('pay_status') ?? 'semua'));
        $periodFilter = (int) ($this->request->getGet('period_id') ?? 0);
        $q            = trim((string) ($this->request->getGet('q') ?? ''));

        $periods = $this->db->table('ppdb_periods p')
            ->select('p.*, ta.nama as nama_tahun_ajaran, (SELECT COUNT(*) FROM ppdb_applicants pa WHERE pa.period_id = p.id AND pa.school_id = p.school_id) as jumlah_pendaftar')
            ->join('tahun_ajaran ta', 'ta.id = p.tahun_ajaran_id AND ta.school_id = p.school_id', 'left')
            ->where('p.school_id', $this->schoolId)
            ->orderBy('p.is_aktif', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        $appBuilder = $this->db->table('ppdb_applicants a')
            ->select('a.*, p.nama_periode, p.jalur, p.biaya_pendaftaran, p.is_re_registration_paid, p.biaya_daftar_ulang, s.nis as converted_nis, (SELECT COUNT(*) FROM ppdb_documents d WHERE d.applicant_id = a.id AND d.school_id = a.school_id) as total_docs, (SELECT COUNT(*) FROM ppdb_documents d2 WHERE d2.applicant_id = a.id AND d2.school_id = a.school_id AND d2.status_verifikasi = "verified") as verified_docs, (SELECT rp.status FROM ppdb_re_registration_payments rp WHERE rp.applicant_id = a.id AND rp.school_id = a.school_id ORDER BY rp.id DESC LIMIT 1) as latest_pay_status, (SELECT rp2.id FROM ppdb_re_registration_payments rp2 WHERE rp2.applicant_id = a.id AND rp2.school_id = a.school_id ORDER BY rp2.id DESC LIMIT 1) as latest_pay_id')
            ->join('ppdb_periods p', 'p.id = a.period_id AND p.school_id = a.school_id', 'left')
            ->join('siswa s', 's.id = a.converted_siswa_id AND s.school_id = a.school_id', 'left')
            ->where('a.school_id', $this->schoolId);

        if ($statusFilter !== '' && $statusFilter !== 'semua' && isset(PpdbService::STATUS_META[$statusFilter])) {
            $appBuilder->where('a.status', $statusFilter);
        }
        if ($payFilter !== '' && $payFilter !== 'semua' && isset(PpdbService::PAYMENT_STATUS_META[$payFilter])) {
            if ($payFilter === 'unpaid') {
                $appBuilder->where('p.is_re_registration_paid', 1)
                    ->where('(p.biaya_pendaftaran > 0 OR p.biaya_daftar_ulang > 0)', null, false)
                    ->whereIn('a.status', ['accepted', 're_registration'])
                    ->where("((SELECT rp3.status FROM ppdb_re_registration_payments rp3 WHERE rp3.applicant_id = a.id AND rp3.school_id = a.school_id ORDER BY rp3.id DESC LIMIT 1) IS NULL OR (SELECT rp4.status FROM ppdb_re_registration_payments rp4 WHERE rp4.applicant_id = a.id AND rp4.school_id = a.school_id ORDER BY rp4.id DESC LIMIT 1) = 'unpaid')", null, false);
            } else {
                $escapedPay = $this->db->escape($payFilter);
                $appBuilder->where('(SELECT rp3.status FROM ppdb_re_registration_payments rp3 WHERE rp3.applicant_id = a.id AND rp3.school_id = a.school_id ORDER BY rp3.id DESC LIMIT 1) = ' . $escapedPay, null, false);
            }
        }
        if ($periodFilter > 0) {
            $appBuilder->where('a.period_id', $periodFilter);
        }
        if ($q !== '') {
            $appBuilder->groupStart()
                ->like('a.nama_lengkap', $q)
                ->orLike('a.kode_pendaftaran', $q)
                ->orLike('a.nisn', $q)
                ->orLike('a.nama_ortu', $q)
                ->groupEnd();
        }

        $applicants = $appBuilder->orderBy('a.id', 'DESC')->get()->getResultArray();

        $rawStats = $this->db->table('ppdb_applicants')
            ->select('status, COUNT(*) as jml, SUM(CASE WHEN converted_siswa_id IS NOT NULL THEN 1 ELSE 0 END) as jml_converted')
            ->where('school_id', $this->schoolId)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $stats = [
            'total'           => 0,
            'menunggu_review' => 0,
            'diterima'        => 0,
            'terkonversi'     => 0,
        ];
        foreach ($rawStats as $st) {
            $cnt = (int) $st['jml'];
            $stats['total'] += $cnt;
            $stats['terkonversi'] += (int) $st['jml_converted'];
            if (in_array($st['status'], ['submitted', 'under_review'], true)) {
                $stats['menunggu_review'] += $cnt;
            }
            if (in_array($st['status'], ['accepted', 're_registration'], true)) {
                $stats['diterima'] += $cnt;
            }
        }

        $tahunAjaranList = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $schoolRow  = $this->db->table('schools')
            ->select('id, slug, kode_sekolah, nama_sekolah')
            ->where('id', $this->schoolId)
            ->get()
            ->getRowArray() ?: ['id' => $this->schoolId, 'slug' => 'default', 'kode_sekolah' => 'SCH-001'];

        $schoolSlug = (string) ($schoolRow['slug'] ?? (session()->get('school_slug') ?: 'default'));
        $schoolUid  = (string) ($schoolRow['kode_sekolah'] ?: $schoolSlug);

        foreach ($periods as &$per) {
            $per['public_url'] = PpdbService::publicPeriodUrl($schoolRow, $per);
        }
        unset($per);

        $pendingPayments = $this->db->table('ppdb_re_registration_payments rp')
            ->select('rp.*, a.nama_lengkap, a.kode_pendaftaran, p.nama_periode, p.jalur')
            ->join('ppdb_applicants a', 'a.id = rp.applicant_id AND a.school_id = rp.school_id', 'inner')
            ->join('ppdb_periods p', 'p.id = rp.period_id AND p.school_id = rp.school_id', 'left')
            ->where('rp.school_id', $this->schoolId)
            ->where('rp.status', 'pending_confirmation')
            ->where('rp.id = (SELECT MAX(rp2.id) FROM ppdb_re_registration_payments rp2 WHERE rp2.applicant_id = rp.applicant_id AND rp2.school_id = rp.school_id)', null, false)
            ->orderBy('rp.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/ppdb/index', [
            'title'             => 'PPDB — Penerimaan Peserta Didik Baru',
            'activeMenu'        => 'ppdb',
            'periods'           => $periods,
            'applicants'        => $applicants,
            'pendingPayments'   => $pendingPayments,
            'stats'             => $stats,
            'tahunAjaranList'   => $tahunAjaranList,
            'statusFilter'      => $statusFilter,
            'payFilter'         => $payFilter,
            'periodFilter'      => $periodFilter,
            'q'                 => $q,
            'statusMeta'        => PpdbService::STATUS_META,
            'paymentStatusMeta' => PpdbService::PAYMENT_STATUS_META,
            'portalUrl'         => site_url('ppdb/' . rawurlencode($schoolUid)),
            'schoolUid'         => $schoolUid,
            'defaultPublicCode' => PpdbService::generatePeriodPublicCode($this->schoolId),
        ]);
    }

    public function storePeriod()
    {
        $nama   = trim((string) $this->request->getPost('nama_periode'));
        $jalur  = trim((string) ($this->request->getPost('jalur') ?? 'Reguler'));
        $mulai  = trim((string) $this->request->getPost('tanggal_mulai'));
        $selesai = trim((string) $this->request->getPost('tanggal_selesai'));
        $kuota  = max(1, (int) ($this->request->getPost('kuota') ?? 100));
        $biaya  = max(0.0, (float) preg_replace('/[^0-9.]/', '', (string) ($this->request->getPost('biaya_pendaftaran') ?? '0')));
        $taId   = (int) ($this->request->getPost('tahun_ajaran_id') ?? 0);

        if ($nama === '' || $mulai === '' || $selesai === '') {
            return redirect()->back()->withInput()->with('error', 'Nama gelombang, tanggal mulai, dan tanggal selesai wajib diisi.');
        }

        if ($taId > 0 && ! $this->existsOwned('tahun_ajaran', $taId)) {
            return redirect()->back()->withInput()->with('error', 'Tahun ajaran tidak valid untuk sekolah ini.');
        }

        $payCfg = $this->extractReRegistrationPaymentConfig($biaya);
        if (! $payCfg['ok']) {
            return redirect()->back()->withInput()->with('error', $payCfg['message']);
        }

        $publicCode = PpdbService::generatePeriodPublicCode(
            $this->schoolId,
            trim((string) ($this->request->getPost('public_code') ?? ''))
        );

        $instructions = trim((string) ($this->request->getPost('re_registration_instructions') ?? ''));

        (new PpdbPeriodModel())->insert([
            'school_id'                            => $this->schoolId,
            'tahun_ajaran_id'                      => $taId > 0 ? $taId : null,
            'nama_periode'                         => $nama,
            'jalur'                                => $jalur !== '' ? $jalur : 'Reguler',
            'public_code'                          => $publicCode,
            'tanggal_mulai'                        => $mulai,
            'tanggal_selesai'                      => $selesai,
            'kuota'                                => $kuota,
            'biaya_pendaftaran'                    => $payCfg['biaya_pendaftaran'],
            'is_re_registration_paid'              => $payCfg['is_re_registration_paid'],
            'biaya_daftar_ulang'                   => $payCfg['biaya_daftar_ulang'],
            'is_aktif'                             => $this->request->getPost('is_aktif') === '0' ? 0 : 1,
            'is_announced'                         => 0,
            're_registration_instructions'         => $instructions !== '' ? $instructions : null,
            're_registration_payment_instructions' => $payCfg['re_registration_payment_instructions'],
            're_registration_deadline'             => $payCfg['re_registration_deadline'],
            'keterangan'                           => trim((string) $this->request->getPost('keterangan')) ?: null,
        ]);

        $schoolRow = $this->db->table('schools')->select('slug, kode_sekolah')->where('id', $this->schoolId)->get()->getRowArray() ?: [];
        $pubUrl    = PpdbService::publicPeriodUrl($schoolRow, ['public_code' => $publicCode]);

        return redirect()->to(site_url('admin/ppdb'))
            ->with('success', 'Gelombang PPDB "' . $nama . '" berhasil dibuat! Link Publik: ' . $pubUrl);
    }

    public function updatePeriod(int $id)
    {
        $period = (new PpdbPeriodModel())->findOwned($this->schoolId, $id);
        if (! $period) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Periode PPDB tidak ditemukan.');
        }

        $nama   = trim((string) $this->request->getPost('nama_periode'));
        $jalur  = trim((string) ($this->request->getPost('jalur') ?? 'Reguler'));
        $mulai  = trim((string) $this->request->getPost('tanggal_mulai'));
        $selesai = trim((string) $this->request->getPost('tanggal_selesai'));
        $kuota  = max(1, (int) ($this->request->getPost('kuota') ?? 100));
        $biaya  = max(0.0, (float) preg_replace('/[^0-9.]/', '', (string) ($this->request->getPost('biaya_pendaftaran') ?? '0')));
        $taId   = (int) ($this->request->getPost('tahun_ajaran_id') ?? 0);

        if ($nama === '' || $mulai === '' || $selesai === '') {
            return redirect()->back()->with('error', 'Nama gelombang dan rentang tanggal wajib diisi.');
        }
        if ($taId > 0 && ! $this->existsOwned('tahun_ajaran', $taId)) {
            return redirect()->back()->with('error', 'Tahun ajaran tidak valid untuk sekolah ini.');
        }

        $publicCodeInput = trim((string) ($this->request->getPost('public_code') ?? ''));
        $publicCode      = (string) ($period['public_code'] ?? '');
        if ($publicCodeInput !== '' && strtoupper($publicCodeInput) !== strtoupper($publicCode)) {
            $publicCode = PpdbService::generatePeriodPublicCode($this->schoolId, $publicCodeInput);
        } elseif ($publicCode === '') {
            $publicCode = PpdbService::generatePeriodPublicCode($this->schoolId);
        }

        $payCfg = $this->extractReRegistrationPaymentConfig($biaya);
        if (! $payCfg['ok']) {
            return redirect()->back()->with('error', $payCfg['message']);
        }

        $instructions = trim((string) ($this->request->getPost('re_registration_instructions') ?? ''));

        (new PpdbPeriodModel())
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->set([
                'tahun_ajaran_id'                      => $taId > 0 ? $taId : null,
                'nama_periode'                         => $nama,
                'jalur'                                => $jalur !== '' ? $jalur : 'Reguler',
                'public_code'                          => $publicCode,
                'tanggal_mulai'                        => $mulai,
                'tanggal_selesai'                      => $selesai,
                'kuota'                                => $kuota,
                'biaya_pendaftaran'                    => $payCfg['biaya_pendaftaran'],
                'is_re_registration_paid'              => $payCfg['is_re_registration_paid'],
                'biaya_daftar_ulang'                   => $payCfg['biaya_daftar_ulang'],
                'is_aktif'                             => $this->request->getPost('is_aktif') === '1' ? 1 : 0,
                're_registration_instructions'         => $instructions !== '' ? $instructions : ($period['re_registration_instructions'] ?? null),
                're_registration_payment_instructions' => $payCfg['re_registration_payment_instructions'],
                're_registration_deadline'             => $payCfg['re_registration_deadline'],
                'keterangan'                           => trim((string) $this->request->getPost('keterangan')) ?: null,
            ])
            ->update();

        return redirect()->to(site_url('admin/ppdb'))->with('success', 'Gelombang PPDB "' . $nama . '" diperbarui.');
    }

    /**
     * Nominal daftar ulang mengambil langsung dari `biaya_pendaftaran` gelombang yang diset.
     *
     * @return array{ok: bool, message?: string, is_re_registration_paid?: int, biaya_pendaftaran?: float, biaya_daftar_ulang?: float, re_registration_payment_instructions?: ?string, re_registration_deadline?: ?string}
     */
    private function extractReRegistrationPaymentConfig(float $biayaPendaftaran): array
    {
        $biayaDaftarUlangPosted = max(0.0, (float) preg_replace('/[^0-9.]/', '', (string) ($this->request->getPost('biaya_daftar_ulang') ?? '0')));
        $paidFlag               = $this->request->getPost('is_re_registration_paid');
        $isPaid                 = $paidFlag !== null ? ($paidFlag === '1' ? 1 : 0) : ($biayaPendaftaran > 0 || $biayaDaftarUlangPosted > 0 ? 1 : 0);

        $effectiveBiaya = $biayaPendaftaran > 0 ? $biayaPendaftaran : $biayaDaftarUlangPosted;
        if ($isPaid === 0) {
            $biayaDaftarUlang = 0.0;
        } else {
            if ($effectiveBiaya <= 0) {
                return ['ok' => false, 'message' => 'Isi nominal Biaya Pendaftaran lebih dari Rp 0 jika memilih status daftar ulang Berbayar.'];
            }
            $biayaPendaftaran = $effectiveBiaya;
            $biayaDaftarUlang = $effectiveBiaya;
        }

        $payInstr = trim((string) ($this->request->getPost('re_registration_payment_instructions') ?? ''));
        $deadline = trim((string) ($this->request->getPost('re_registration_deadline') ?? ''));
        if ($deadline !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            $deadline = '';
        }

        return [
            'ok'                                   => true,
            'is_re_registration_paid'              => $isPaid,
            'biaya_pendaftaran'                    => $biayaPendaftaran,
            'biaya_daftar_ulang'                   => $biayaDaftarUlang,
            're_registration_payment_instructions' => $payInstr !== '' ? $payInstr : null,
            're_registration_deadline'             => $deadline !== '' ? $deadline : null,
        ];
    }

    public function regenerateLink(int $id)
    {
        $period = (new PpdbPeriodModel())->findOwned($this->schoolId, $id);
        if (! $period) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Periode PPDB tidak ditemukan.');
        }

        $newCode = PpdbService::generatePeriodPublicCode($this->schoolId);
        (new PpdbPeriodModel())
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->set(['public_code' => $newCode])
            ->update();

        $schoolRow = $this->db->table('schools')->select('slug, kode_sekolah')->where('id', $this->schoolId)->get()->getRowArray() ?: [];
        $pubUrl    = PpdbService::publicPeriodUrl($schoolRow, ['public_code' => $newCode]);

        return redirect()->to(site_url('admin/ppdb'))
            ->with('success', 'Link publik baru untuk "' . $period['nama_periode'] . '" berhasil dibuat: ' . $pubUrl);
    }

    public function togglePeriod(int $id)
    {
        $period = (new PpdbPeriodModel())->findOwned($this->schoolId, $id);
        if (! $period) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Periode PPDB tidak ditemukan.');
        }

        $next = (int) ($period['is_aktif'] ?? 0) === 1 ? 0 : 1;
        (new PpdbPeriodModel())
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->set(['is_aktif' => $next])
            ->update();

        return redirect()->to(site_url('admin/ppdb'))
            ->with('success', 'Status gelombang "' . $period['nama_periode'] . '" diubah menjadi ' . ($next === 1 ? 'Aktif' : 'Ditutup') . '.');
    }

    public function toggleAnnouncement(int $id)
    {
        $period = (new PpdbPeriodModel())->findOwned($this->schoolId, $id);
        if (! $period) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Periode PPDB tidak ditemukan.');
        }

        $next = (int) ($period['is_announced'] ?? 0) === 1 ? 0 : 1;
        $data = [
            'is_announced' => $next,
            'announced_at' => $next === 1 ? date('Y-m-d H:i:s') : null,
        ];
        $instructions = trim((string) ($this->request->getPost('re_registration_instructions') ?? ''));
        if ($instructions !== '') {
            $data['re_registration_instructions'] = $instructions;
        }

        (new PpdbPeriodModel())
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->set($data)
            ->update();

        $returnApplicantId = (int) ($this->request->getPost('return_applicant_id') ?? 0);
        $redirectTarget    = ($returnApplicantId > 0 && (new PpdbApplicantModel())->findOwned($this->schoolId, $returnApplicantId))
            ? 'admin/ppdb/pendaftar/' . $returnApplicantId
            : 'admin/ppdb';

        return redirect()->to(site_url($redirectTarget))
            ->with('success', $next === 1
                ? 'Pengumuman kelulusan gelombang "' . $period['nama_periode'] . '" resmi DIPUBLIKASIKAN ke tautan status pendaftar.'
                : 'Pengumuman gelombang "' . $period['nama_periode'] . '" ditarik kembali (status seleksi disembunyikan sementara).'
            );
    }

    public function storeApplicant()
    {
        $periodId = (int) $this->request->getPost('period_id');
        $period   = (new PpdbPeriodModel())->findOwned($this->schoolId, $periodId);
        if (! $period) {
            return redirect()->back()->withInput()->with('error', 'Periode PPDB tidak valid untuk sekolah ini.');
        }

        $nama         = trim((string) $this->request->getPost('nama_lengkap'));
        $jk           = (string) $this->request->getPost('jenis_kelamin');
        $tglLahir     = trim((string) $this->request->getPost('tanggal_lahir'));
        $namaOrtu     = trim((string) $this->request->getPost('nama_ortu'));
        $hpOrtu       = trim((string) $this->request->getPost('no_hp_ortu'));
        $statusInput  = trim((string) ($this->request->getPost('status') ?? 'submitted'));
        $status       = isset(PpdbService::STATUS_META[$statusInput]) ? $statusInput : 'submitted';

        if ($nama === '' || ! in_array($jk, ['L', 'P'], true) || $tglLahir === '' || $namaOrtu === '' || $hpOrtu === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap, JK, tanggal lahir, serta nama & HP orang tua wajib diisi.');
        }

        $nisn = trim((string) $this->request->getPost('nisn'));
        if ($nisn !== '' && (new PpdbApplicantModel())->forSchool($this->schoolId)->where('period_id', $periodId)->where('nisn', $nisn)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NISN "' . $nisn . '" sudah terdaftar di gelombang PPDB ini.');
        }

        $kode  = PpdbService::generateRegistrationCode($this->schoolId);
        $token = PpdbService::generateAccessToken();
        $magic = PpdbService::generateStatusMagicToken();
        $now   = date('Y-m-d H:i:s');

        $appModel = new PpdbApplicantModel();
        $appModel->insert([
            'school_id'         => $this->schoolId,
            'period_id'         => $periodId,
            'kode_pendaftaran'  => $kode,
            'access_token'      => $token,
            'status_token_hash' => $magic['hash'],
            'nama_lengkap'      => $nama,
            'nik'              => trim((string) $this->request->getPost('nik')) ?: null,
            'nisn'             => $nisn !== '' ? $nisn : null,
            'jenis_kelamin'    => $jk,
            'tempat_lahir'     => trim((string) $this->request->getPost('tempat_lahir')) ?: null,
            'tanggal_lahir'    => $tglLahir,
            'agama'            => trim((string) $this->request->getPost('agama')) ?: null,
            'asal_sekolah'     => trim((string) $this->request->getPost('asal_sekolah')) ?: null,
            'alamat'           => trim((string) $this->request->getPost('alamat')) ?: null,
            'nilai_rata_rapor' => trim((string) $this->request->getPost('nilai_rata_rapor')) !== '' ? (float) $this->request->getPost('nilai_rata_rapor') : null,
            'nama_ortu'        => $namaOrtu,
            'hubungan_ortu'    => in_array((string) $this->request->getPost('hubungan_ortu'), ['Ayah', 'Ibu', 'Wali'], true) ? (string) $this->request->getPost('hubungan_ortu') : 'Ayah',
            'no_hp_ortu'       => $hpOrtu,
            'email_ortu'       => trim((string) $this->request->getPost('email_ortu')) ?: null,
            'pekerjaan_ortu'   => trim((string) $this->request->getPost('pekerjaan_ortu')) ?: null,
            'status'           => $status,
            'submitted_at'     => $status !== 'draft' ? $now : null,
        ]);

        $newId = (int) $appModel->getInsertID();
        PpdbService::logStatusChange(
            $this->schoolId,
            $newId,
            null,
            $status,
            'Diinput oleh panitia/admin PPDB sekolah.',
            'admin',
            (int) session()->get('user_id') ?: null,
            (string) (session()->get('nama') ?? session()->get('username') ?? 'Admin')
        );

        return redirect()->to(site_url('admin/ppdb/pendaftar/' . $newId))
            ->with('ppdb_one_time_link', site_url('ppdb/status/' . $magic['raw']))
            ->with('success', 'Pendaftar "' . $nama . '" (' . $kode . ') berhasil dicatat.');
    }

    public function resetStatusToken(int $id)
    {
        $applicant = (new PpdbApplicantModel())->findOwned($this->schoolId, $id);
        if (! $applicant) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Data pendaftar PPDB tidak ditemukan.');
        }

        $magic = PpdbService::generateStatusMagicToken();
        (new PpdbApplicantModel())
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->set(['status_token_hash' => $magic['hash']])
            ->update();

        return redirect()->to(site_url('admin/ppdb/pendaftar/' . $id))
            ->with('ppdb_one_time_link', site_url('ppdb/status/' . $magic['raw']))
            ->with('success', 'Tautan status pribadi bertoken baru berhasil dibuat (link lama tidak berlaku lagi).');
    }

    public function detail(int $id)
    {
        $applicant = (new PpdbApplicantModel())->findOwned($this->schoolId, $id);
        if (! $applicant) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Data pendaftar PPDB tidak ditemukan.');
        }

        $period = (new PpdbPeriodModel())->findOwned($this->schoolId, (int) $applicant['period_id']);

        $documents = $this->db->table('ppdb_documents d')
            ->select('d.*, u.username as verifier_username')
            ->join('users u', 'u.id = d.verified_by_user_id AND u.school_id = d.school_id', 'left')
            ->where('d.school_id', $this->schoolId)
            ->where('d.applicant_id', $id)
            ->orderBy('d.id', 'ASC')
            ->get()
            ->getResultArray();

        $logs = (new PpdbStatusLogModel())
            ->forSchool($this->schoolId)
            ->where('applicant_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        $tahunAktif = $this->getActiveTahunAjaran();
        $taId       = ($period && ! empty($period['tahun_ajaran_id']))
            ? (int) $period['tahun_ajaran_id']
            : ($tahunAktif ? (int) $tahunAktif['id'] : 0);

        $kelasList = [];
        if ($taId > 0) {
            $kelasList = $this->db->table('kelas')
                ->where('school_id', $this->schoolId)
                ->where('tahun_ajaran_id', $taId)
                ->orderBy('nama_kelas', 'ASC')
                ->get()
                ->getResultArray();
        }

        $convertedSiswa = null;
        if (! empty($applicant['converted_siswa_id'])) {
            $convertedSiswa = $this->db->table('siswa s')
                ->select('s.*, p.nama as parent_nama, p.no_hp as parent_hp')
                ->join('parents p', 'p.id = s.parent_id AND p.school_id = s.school_id', 'left')
                ->where('s.id', (int) $applicant['converted_siswa_id'])
                ->where('s.school_id', $this->schoolId)
                ->get()
                ->getRowArray();
        }

        $latestPayment  = PpdbService::getLatestPaymentForApplicant($this->schoolId, $id);
        $paymentHistory = (new PpdbPaymentModel())
            ->forSchool($this->schoolId)
            ->select('ppdb_re_registration_payments.*, u.username as verifier_username')
            ->join('users u', 'u.id = ppdb_re_registration_payments.verified_by_user_id AND u.school_id = ppdb_re_registration_payments.school_id', 'left')
            ->where('ppdb_re_registration_payments.applicant_id', $id)
            ->orderBy('ppdb_re_registration_payments.id', 'DESC')
            ->findAll();

        $isPaidWave  = PpdbService::isReRegistrationPaidWave($period);
        $paymentPaid = $latestPayment && (string) ($latestPayment['status'] ?? '') === 'paid';
        $schoolSlug  = (string) (session()->get('school_slug') ?: 'default');

        return view('admin/ppdb/detail', [
            'title'             => 'Detail Pendaftar — ' . $applicant['nama_lengkap'],
            'activeMenu'        => 'ppdb',
            'applicant'         => $applicant,
            'period'            => $period,
            'documents'         => $documents,
            'logs'              => $logs,
            'latestPayment'     => $latestPayment,
            'paymentHistory'    => $paymentHistory,
            'isPaidWave'        => $isPaidWave,
            'paymentPaid'       => $paymentPaid,
            'kelasList'         => $kelasList,
            'convertedSiswa'    => $convertedSiswa,
            'statusMeta'        => PpdbService::STATUS_META,
            'docTypes'          => PpdbService::DOC_TYPES,
            'docStatusMeta'     => PpdbService::DOC_STATUS_META,
            'paymentStatusMeta' => PpdbService::PAYMENT_STATUS_META,
            'trackingUrl'       => site_url('s/' . $schoolSlug . '/ppdb/status?kode=' . urlencode((string) $applicant['kode_pendaftaran']) . '&token=' . urlencode((string) $applicant['access_token'])),
        ]);
    }

    public function updateStatus(int $id)
    {
        $applicant = (new PpdbApplicantModel())->findOwned($this->schoolId, $id);
        if (! $applicant) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Data pendaftar PPDB tidak ditemukan.');
        }

        $toStatus = trim((string) $this->request->getPost('status'));
        $catatan  = trim((string) ($this->request->getPost('catatan_panitia') ?? ''));

        $res = PpdbService::transitionStatus(
            $this->schoolId,
            $applicant,
            $toStatus,
            $catatan,
            'admin',
            (int) session()->get('user_id') ?: null,
            (string) (session()->get('nama') ?? session()->get('username') ?? 'Admin')
        );

        return redirect()->to(site_url('admin/ppdb/pendaftar/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function verifyReRegistrationPayment(int $id)
    {
        $applicant = (new PpdbApplicantModel())->findOwned($this->schoolId, $id);
        if (! $applicant) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Data pendaftar PPDB tidak ditemukan.');
        }

        $period    = (new PpdbPeriodModel())->findOwned($this->schoolId, (int) $applicant['period_id']);
        $decision  = trim((string) $this->request->getPost('decision'));
        $catatan   = trim((string) ($this->request->getPost('catatan_admin') ?? ''));
        $paymentId = (int) ($this->request->getPost('payment_id') ?? 0) ?: null;

        $res = PpdbService::verifyReRegistrationPayment(
            $this->db,
            $this->schoolId,
            $applicant,
            $period,
            $decision,
            $catatan,
            (int) session()->get('user_id') ?: null,
            (string) (session()->get('nama') ?? session()->get('username') ?? 'Admin'),
            $paymentId
        );

        return redirect()->to(site_url('admin/ppdb/pendaftar/' . $id . '#pembayaran-daftar-ulang'))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function uploadDocument(int $id)
    {
        $applicant = (new PpdbApplicantModel())->findOwned($this->schoolId, $id);
        if (! $applicant) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Data pendaftar tidak ditemukan.');
        }

        $jenis = trim((string) $this->request->getPost('jenis_dokumen'));
        $file  = $this->request->getFile('berkas');
        $res   = PpdbService::storeDocumentFile($this->schoolId, $id, $jenis, $file, 'Admin');

        return redirect()->to(site_url('admin/ppdb/pendaftar/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function verifyDocument(int $docId)
    {
        $doc = (new PpdbDocumentModel())->findOwned($this->schoolId, $docId);
        if (! $doc) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Berkas PPDB tidak ditemukan.');
        }

        $statusVerif = trim((string) $this->request->getPost('status_verifikasi'));
        $catatan     = trim((string) ($this->request->getPost('catatan_verifikasi') ?? ''));
        if (! in_array($statusVerif, ['pending', 'verified', 'rejected'], true)) {
            return redirect()->back()->with('error', 'Status verifikasi berkas tidak valid.');
        }

        $userId = (int) session()->get('user_id') ?: null;
        $now    = date('Y-m-d H:i:s');

        (new PpdbDocumentModel())
            ->where('id', $docId)
            ->where('school_id', $this->schoolId)
            ->set([
                'status_verifikasi'   => $statusVerif,
                'catatan_verifikasi'  => $catatan !== '' ? mb_substr($catatan, 0, 255) : null,
                'verified_by_user_id' => $userId,
                'verified_at'         => $statusVerif === 'pending' ? null : $now,
            ])
            ->update();

        $app = (new PpdbApplicantModel())->findOwned($this->schoolId, (int) $doc['applicant_id']);
        if ($app) {
            $docLabel   = PpdbService::DOC_TYPES[$doc['jenis_dokumen']] ?? (string) $doc['jenis_dokumen'];
            $verifLabel = PpdbService::docStatusMeta($statusVerif)['label'];
            PpdbService::logStatusChange(
                $this->schoolId,
                (int) $app['id'],
                (string) $app['status'],
                (string) $app['status'],
                'Verifikasi berkas "' . $docLabel . '": ' . $verifLabel . ($catatan !== '' ? ' (' . $catatan . ')' : ''),
                'admin',
                $userId,
                (string) (session()->get('nama') ?? session()->get('username') ?? 'Admin')
            );
        }

        return redirect()->to(site_url('admin/ppdb/pendaftar/' . (int) $doc['applicant_id']))
            ->with('success', 'Status verifikasi berkas berhasil disimpan.');
    }

    public function convertToStudent(int $id)
    {
        $res = PpdbService::convertApplicantToStudent(
            $this->db,
            $this->schoolId,
            $id,
            [
                'nis'            => $this->request->getPost('nis'),
                'kelas_id'       => $this->request->getPost('kelas_id'),
                'create_account' => $this->request->getPost('create_account') === '1',
                'username'       => $this->request->getPost('username'),
                'password'       => $this->request->getPost('password'),
            ],
            (int) session()->get('user_id') ?: null,
            (string) (session()->get('nama') ?? session()->get('username') ?? 'Admin')
        );

        return redirect()->to(site_url('admin/ppdb/pendaftar/' . $id))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function deleteApplicant(int $id)
    {
        $applicant = (new PpdbApplicantModel())->findOwned($this->schoolId, $id);
        if (! $applicant) {
            return redirect()->to(site_url('admin/ppdb'))->with('error', 'Data pendaftar tidak ditemukan.');
        }

        if (! empty($applicant['converted_siswa_id'])) {
            return redirect()->to(site_url('admin/ppdb/pendaftar/' . $id))->with('error', 'Pendaftar yang sudah menjadi siswa aktif tidak dapat dihapus.');
        }

        $docs = (new PpdbDocumentModel())
            ->forSchool($this->schoolId)
            ->where('applicant_id', $id)
            ->findAll();

        foreach ($docs as $d) {
            PpdbService::removeStoredDocumentFile($this->schoolId, (string) ($d['file_path'] ?? ''));
        }

        $pays = (new PpdbPaymentModel())
            ->forSchool($this->schoolId)
            ->where('applicant_id', $id)
            ->findAll();

        foreach ($pays as $p) {
            $pf = basename(trim((string) ($p['bukti_file_path'] ?? '')));
            if ($pf !== '') {
                $fullPay = WRITEPATH . 'uploads/ppdb/' . $this->schoolId . '/payments/' . $pf;
                if (is_file($fullPay)) {
                    @unlink($fullPay);
                }
            }
        }

        (new PpdbApplicantModel())
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->delete();

        return redirect()->to(site_url('admin/ppdb'))->with('success', 'Data pendaftar "' . $applicant['nama_lengkap'] . '" berhasil dihapus.');
    }
}
