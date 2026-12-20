<?php

namespace App\Controllers;

use App\Libraries\PpdbService;
use App\Libraries\SubscriptionService;
use App\Libraries\TenantContext;
use App\Models\PpdbApplicantModel;
use App\Models\PpdbDocumentModel;
use App\Models\PpdbPaymentModel;
use App\Models\PpdbPeriodModel;
use App\Models\PpdbStatusLogModel;
use App\Models\SchoolModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Portal publik PPDB per sekolah (`/s/{slug}/ppdb`).
 * Seluruh pembacaan dan penulisan dikunci ke school_id dari slug sekolah terverifikasi.
 */
class PpdbPortal extends BaseController
{
    public function index(string $slug)
    {
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school, $sub] = $guard;

        return $this->renderPortal($school, $sub);
    }

    /**
     * Akses link publik PPDB menggunakan Unique ID Sekolah (`kode_sekolah` / `slug`)
     * dan kode gelombang opsional (`public_code`).
     */
    public function publicEntry(string $schoolUid, ?string $periodCode = null)
    {
        $school = (new SchoolModel())->findActiveBySlugOrCode($schoolUid);
        if (! $school) {
            throw PageNotFoundException::forPageNotFound('Portal PPDB sekolah dengan ID "' . $schoolUid . '" tidak ditemukan.');
        }

        $sub = SubscriptionService::evaluate($school);
        if (! empty($sub['is_blocked'])) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/subscription_expired', [
                    'school'       => $school,
                    'subscription' => $sub,
                ]));
        }

        if (session()->get('isLoggedIn') !== true) {
            TenantContext::set((int) $school['id'], $school);
        }

        $selectedPeriod = null;
        if ($periodCode !== null && trim($periodCode) !== '') {
            $selectedPeriod = (new PpdbPeriodModel())
                ->forSchool((int) $school['id'])
                ->where('UPPER(public_code)', strtoupper(trim($periodCode)))
                ->where('is_aktif', 1)
                ->first();

            if (! $selectedPeriod) {
                throw PageNotFoundException::forPageNotFound('Link gelombang PPDB tidak ditemukan atau sudah ditutup.');
            }
        }

        return $this->renderPortal($school, $sub, $selectedPeriod);
    }

    private function renderPortal(array $school, array $sub, ?array $selectedPeriod = null)
    {
        $schoolId = (int) $school['id'];
        $today    = date('Y-m-d');
        $periods  = (new PpdbPeriodModel())
            ->forSchool($schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'DESC')
            ->findAll();

        $activePeriods = [];
        foreach ($periods as $p) {
            $start = (string) ($p['tanggal_mulai'] ?? '0000-01-01');
            $end   = (string) ($p['tanggal_selesai'] ?? '9999-12-31');
            if ($today >= $start && $today <= $end) {
                $activePeriods[] = $p;
            }
        }

        return view('ppdb/portal_index', [
            'title'          => 'PPDB Online — ' . $school['nama_sekolah'],
            'school'         => $school,
            'subscription'   => $sub,
            'periods'        => $activePeriods,
            'selectedPeriod' => $selectedPeriod,
            'docTypes'       => PpdbService::DOC_TYPES,
        ]);
    }

    public function store(string $slug)
    {
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school] = $guard;
        $schoolId = (int) $school['id'];

        $today    = date('Y-m-d');
        $periodId = (int) $this->request->getPost('period_id');
        $period   = (new PpdbPeriodModel())
            ->forSchool($schoolId)
            ->where('id', $periodId)
            ->where('is_aktif', 1)
            ->first();

        if (! $period || $today < (string) ($period['tanggal_mulai'] ?? '0000-01-01') || $today > (string) ($period['tanggal_selesai'] ?? '9999-12-31')) {
            return redirect()->back()->withInput()->with('error', 'Gelombang/periode PPDB belum dibuka, sudah berakhir, atau dinonaktifkan.');
        }

        if ($this->request->getPost('consent_pdp') !== '1') {
            return redirect()->back()->withInput()->with('error', 'Orang tua / Wali wajib menyetujui pernyataan persetujuan pemrosesan data PPDB (UU PDP).');
        }

        $kuota = (int) ($period['kuota'] ?? 0);
        if ($kuota > 0) {
            $occupied = (new PpdbApplicantModel())
                ->forSchool($schoolId)
                ->where('period_id', $periodId)
                ->whereIn('status', ['accepted', 're_registration'])
                ->countAllResults();
            if ($occupied >= $kuota) {
                return redirect()->back()->withInput()->with('error', 'Kuota penerimaan gelombang PPDB ini sudah terpenuhi (' . $occupied . '/' . $kuota . ').');
            }
        }

        $rules = [
            'nama_lengkap'  => 'required|min_length[2]|max_length[120]',
            'jenis_kelamin' => 'required|in_list[L,P]',
            'tanggal_lahir' => 'required|valid_date',
            'nik'           => 'permit_empty|regex_match[/^\d{16}$/]',
            'nisn'          => 'permit_empty|regex_match[/^\d{10}$/]',
            'email_ortu'    => 'permit_empty|valid_email|max_length[120]',
            'nama_ortu'     => 'required|min_length[2]|max_length[120]',
            'no_hp_ortu'    => 'required|min_length[6]|max_length[25]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actionMode    = $this->request->getPost('submit_mode') === 'draft' ? 'draft' : 'submitted';
        $nisn          = trim((string) $this->request->getPost('nisn'));
        $nik           = trim((string) $this->request->getPost('nik'));
        $nilaiRaporRaw = trim((string) $this->request->getPost('nilai_rata_rapor'));
        $nilaiRapor    = $nilaiRaporRaw !== '' ? (float) $nilaiRaporRaw : null;

        if ($nisn !== '' && (new PpdbApplicantModel())->forSchool($schoolId)->where('period_id', $periodId)->where('nisn', $nisn)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NISN "' . $nisn . '" sudah terdaftar pada gelombang PPDB ini.');
        }
        if ($nik !== '' && (new PpdbApplicantModel())->forSchool($schoolId)->where('period_id', $periodId)->where('nik', $nik)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'NIK "' . $nik . '" sudah terdaftar pada gelombang PPDB ini.');
        }

        $kode  = PpdbService::generateRegistrationCode($schoolId);
        $token = PpdbService::generateAccessToken();
        $magic = PpdbService::generateStatusMagicToken();
        $now   = date('Y-m-d H:i:s');
        $nama  = trim((string) $this->request->getPost('nama_lengkap'));

        $applicantModel = new PpdbApplicantModel();
        $applicantModel->insert([
            'school_id'         => $schoolId,
            'period_id'         => $periodId,
            'kode_pendaftaran'  => $kode,
            'access_token'      => $token,
            'status_token_hash' => $magic['hash'],
            'nama_lengkap'      => $nama,
            'nik'              => $nik !== '' ? $nik : null,
            'nisn'             => $nisn !== '' ? $nisn : null,
            'jenis_kelamin'    => (string) $this->request->getPost('jenis_kelamin'),
            'tempat_lahir'     => trim((string) $this->request->getPost('tempat_lahir')) ?: null,
            'tanggal_lahir'    => trim((string) $this->request->getPost('tanggal_lahir')),
            'agama'            => trim((string) $this->request->getPost('agama')) ?: null,
            'asal_sekolah'     => trim((string) $this->request->getPost('asal_sekolah')) ?: null,
            'alamat'           => trim((string) $this->request->getPost('alamat')) ?: null,
            'nilai_rata_rapor' => $nilaiRapor,
            'nama_ortu'        => trim((string) $this->request->getPost('nama_ortu')),
            'hubungan_ortu'    => in_array((string) $this->request->getPost('hubungan_ortu'), ['Ayah', 'Ibu', 'Wali'], true)
                ? (string) $this->request->getPost('hubungan_ortu')
                : 'Ayah',
            'no_hp_ortu'       => trim((string) $this->request->getPost('no_hp_ortu')),
            'email_ortu'       => trim((string) $this->request->getPost('email_ortu')) ?: null,
            'pekerjaan_ortu'   => trim((string) $this->request->getPost('pekerjaan_ortu')) ?: null,
            'consent_pdp'      => 1,
            'consent_pdp_at'   => $now,
            'status'           => $actionMode,
            'submitted_at'     => $actionMode === 'submitted' ? $now : null,
        ]);

        $applicantId = (int) $applicantModel->getInsertID();
        PpdbService::logStatusChange(
            $schoolId,
            $applicantId,
            null,
            $actionMode,
            $actionMode === 'draft'
                ? 'Pendaftaran dibuat sebagai Draft.'
                : 'Formulir pendaftaran dikirim oleh calon peserta didik / orang tua.',
            'applicant',
            null,
            $nama
        );

        // Opsional unggah berkas awal sekaligus jika dipilih di form
        $docWarnings = [];
        $docFile     = $this->request->getFile('berkas_file');
        $docType     = trim((string) $this->request->getPost('berkas_jenis'));
        if ($docFile && $docFile->getError() !== UPLOAD_ERR_NO_FILE && $docType !== '') {
            $up = PpdbService::storeDocumentFile($schoolId, $applicantId, $docType, $docFile, $nama);
            if (! $up['ok']) {
                $docWarnings[] = $up['message'];
            }
        }

        $magicUrl = site_url('ppdb/status/' . $magic['raw']);
        $redirect = redirect()->to($magicUrl)
            ->with('ppdb_receipt_url', $magicUrl)
            ->with('success', 'Pendaftaran berhasil dicatat! Simpan Nomor "' . $kode . '", PIN Akses "' . $token . '", dan tautan pribadi di halaman ini untuk memantau pengumuman kapan saja tanpa login.');

        if (! empty($docWarnings)) {
            $redirect->with('error', implode(' ', $docWarnings));
        }

        return $redirect;
    }

    public function statusByToken(string $rawToken)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $resolved = $this->resolveByMagicToken($rawToken);
        if ($resolved === null) {
            if ($resp = $this->recordFailedLookup()) {
                return $resp;
            }

            return $this->neutralInvalidResponse();
        }
        if ($resolved instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $resolved;
        }

        [$school, $sub, $applicant] = $resolved;

        return $this->renderStatusPage($school, $sub, $applicant, $rawToken);
    }

    public function tokenSubmitDraft(string $rawToken)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $resolved = $this->resolveByMagicToken($rawToken);
        if ($resolved === null) {
            return $this->recordFailedLookup() ?: $this->neutralInvalidResponse();
        }
        if ($resolved instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $resolved;
        }
        [$school, $sub, $applicant] = $resolved;

        if ((string) $applicant['status'] !== 'draft') {
            return redirect()->to(site_url('ppdb/status/' . $rawToken))
                ->with('error', 'Hanya pendaftaran berstatus Draft yang dapat dikirim.');
        }

        $res = PpdbService::transitionStatus(
            (int) $school['id'],
            $applicant,
            'submitted',
            'Pendaftar mengirim formulir final (Draft -> Terkirim).',
            'applicant',
            null,
            (string) $applicant['nama_lengkap']
        );

        return redirect()->to(site_url('ppdb/status/' . $rawToken))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function tokenConfirmReRegistration(string $rawToken)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $resolved = $this->resolveByMagicToken($rawToken);
        if ($resolved === null) {
            return $this->recordFailedLookup() ?: $this->neutralInvalidResponse();
        }
        if ($resolved instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $resolved;
        }
        [$school, $sub, $applicant] = $resolved;
        $schoolId                   = (int) $school['id'];
        $period                     = (new PpdbPeriodModel())->findOwned($schoolId, (int) $applicant['period_id']);

        if (! $period || (int) ($period['is_announced'] ?? 0) !== 1 || (string) $applicant['status'] !== 'accepted') {
            return redirect()->to(site_url('ppdb/status/' . $rawToken))
                ->with('error', 'Konfirmasi daftar ulang hanya tersedia setelah pengumuman resmi diterbitkan bagi pendaftar berstatus Diterima.');
        }

        if (PpdbService::isReRegistrationPaidWave($period)) {
            return redirect()->to(site_url('ppdb/status/' . $rawToken))
                ->with('error', 'Gelombang ini memiliki tagihan daftar ulang. Silakan unggah bukti pembayaran agar panitia dapat mengonfirmasi Lunas.');
        }

        $res = PpdbService::transitionStatus(
            $schoolId,
            $applicant,
            're_registration',
            'Orang tua / pendaftar mengonfirmasi daftar ulang melalui tautan pribadi.',
            'applicant',
            null,
            (string) $applicant['nama_lengkap']
        );

        return redirect()->to(site_url('ppdb/status/' . $rawToken))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function tokenUploadDocument(string $rawToken)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $resolved = $this->resolveByMagicToken($rawToken);
        if ($resolved === null) {
            return $this->recordFailedLookup() ?: $this->neutralInvalidResponse();
        }
        if ($resolved instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $resolved;
        }
        [$school, $sub, $applicant] = $resolved;

        $period = (new PpdbPeriodModel())->findOwned((int) $school['id'], (int) $applicant['period_id']);
        $state  = PpdbService::resolvePublicDisplayState($applicant, $period);
        if (! $state['allow_upload']) {
            return redirect()->to(site_url('ppdb/status/' . $rawToken))
                ->with('error', 'Unggah berkas ditutup untuk status pendaftaran saat ini.');
        }

        $jenis = trim((string) $this->request->getPost('jenis_dokumen'));
        $file  = $this->request->getFile('berkas');
        $res   = PpdbService::storeDocumentFile((int) $school['id'], (int) $applicant['id'], $jenis, $file, (string) $applicant['nama_lengkap']);

        return redirect()->to(site_url('ppdb/status/' . $rawToken))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function tokenDownloadDocument(string $rawToken, int $docId)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $resolved = $this->resolveByMagicToken($rawToken);
        if ($resolved === null) {
            return $this->recordFailedLookup() ?: $this->neutralInvalidResponse();
        }
        if ($resolved instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $resolved;
        }
        [$school, $sub, $applicant] = $resolved;

        return $this->streamOwnedDocument((int) $school['id'], (int) $applicant['id'], $docId);
    }

    public function tokenUploadReRegistrationPayment(string $rawToken)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $resolved = $this->resolveByMagicToken($rawToken);
        if ($resolved === null) {
            return $this->recordFailedLookup() ?: $this->neutralInvalidResponse();
        }
        if ($resolved instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $resolved;
        }
        [$school, $sub, $applicant] = $resolved;
        $schoolId                   = (int) $school['id'];
        $period                     = (new PpdbPeriodModel())->findOwned($schoolId, (int) $applicant['period_id']);

        $res = PpdbService::submitReRegistrationPayment(
            $schoolId,
            $applicant,
            $period,
            [
                'metode_bayar'      => $this->request->getPost('metode_bayar'),
                'nama_pengirim'     => $this->request->getPost('nama_pengirim'),
                'tanggal_bayar'     => $this->request->getPost('tanggal_bayar'),
                'catatan_pendaftar' => $this->request->getPost('catatan_pendaftar'),
            ],
            $this->request->getFile('bukti_bayar'),
            (string) $applicant['nama_lengkap']
        );

        return redirect()->to(site_url('ppdb/status/' . $rawToken))
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function tokenDownloadReRegistrationPayment(string $rawToken, int $paymentId)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $resolved = $this->resolveByMagicToken($rawToken);
        if ($resolved === null) {
            return $this->recordFailedLookup() ?: $this->neutralInvalidResponse();
        }
        if ($resolved instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $resolved;
        }
        [$school, $sub, $applicant] = $resolved;

        return $this->streamOwnedPaymentProof((int) $school['id'], (int) $applicant['id'], $paymentId);
    }

    public function status(string $slug)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }

        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school, $sub] = $guard;
        $schoolId       = (int) $school['id'];

        $kode        = strtoupper(trim((string) ($this->request->getGet('kode') ?? '')));
        $token       = strtoupper(trim((string) ($this->request->getGet('token') ?? '')));
        $tglLahir    = trim((string) ($this->request->getGet('tanggal_lahir') ?? ''));
        $applicant   = null;
        $lookupErr   = '';
        $hasFullAuth = false;

        if ($kode !== '') {
            $row = (new PpdbApplicantModel())
                ->forSchool($schoolId)
                ->where('kode_pendaftaran', $kode)
                ->first();

            $validToken = $row && $token !== '' && hash_equals(strtoupper((string) $row['access_token']), $token);
            $validDob   = $row && $tglLahir !== '' && (string) ($row['tanggal_lahir'] ?? '') === $tglLahir;

            if ($row && ($validToken || $validDob)) {
                $applicant   = $row;
                $hasFullAuth = $validToken;
            } else {
                if ($resp = $this->recordFailedLookup()) {
                    return $resp;
                }
                $lookupErr = 'Data pendaftaran tidak ditemukan atau kombinasi kode dan PIN/tanggal lahir tidak cocok.';
            }
        }

        if ($applicant) {
            return $this->renderStatusPage($school, $sub, $applicant, null, $kode, $hasFullAuth ? $token : '', $tglLahir, $hasFullAuth);
        }

        return view('ppdb/portal_status', [
            'title'          => 'Cek Status PPDB — ' . $school['nama_sekolah'],
            'school'         => $school,
            'subscription'   => $sub,
            'kode'           => $kode,
            'token'          => $token,
            'tglLahir'       => $tglLahir,
            'lookupErr'      => $lookupErr,
            'applicant'      => null,
            'hasFullAuth'    => false,
            'period'       => null,
            'documents'    => [],
            'logs'           => [],
            'display'        => null,
            'latestPayment'  => null,
            'paymentMethods' => PpdbService::PAYMENT_METHODS,
            'magicToken'     => null,
            'magicUrl'     => null,
            'statusMeta'   => PpdbService::STATUS_META,
            'docTypes'     => PpdbService::DOC_TYPES,
        ]);
    }

    public function submitDraft(string $slug)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school] = $guard;
        $schoolId = (int) $school['id'];

        $applicant = $this->findAuthorizedApplicant($schoolId);
        if (! $applicant) {
            if ($resp = $this->recordFailedLookup()) {
                return $resp;
            }
            return redirect()->to(site_url('s/' . $school['slug'] . '/ppdb/status'))->with('error', 'Data pendaftar atau PIN akses tidak valid.');
        }

        if ((string) $applicant['status'] !== 'draft') {
            return $this->redirectToStatus($school['slug'], $applicant)->with('error', 'Hanya pendaftaran berstatus Draft yang dapat dikirim.');
        }

        $res = PpdbService::transitionStatus(
            $schoolId,
            $applicant,
            'submitted',
            'Pendaftar mengirim formulir final (Draft -> Terkirim).',
            'applicant',
            null,
            (string) $applicant['nama_lengkap']
        );

        return $this->redirectToStatus($school['slug'], $applicant)
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function confirmReRegistration(string $slug)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school] = $guard;
        $schoolId = (int) $school['id'];

        $applicant = $this->findAuthorizedApplicant($schoolId);
        if (! $applicant) {
            if ($resp = $this->recordFailedLookup()) {
                return $resp;
            }
            return redirect()->to(site_url('s/' . $school['slug'] . '/ppdb/status'))->with('error', 'Data pendaftar atau PIN akses tidak valid.');
        }

        $period = (new PpdbPeriodModel())->findOwned($schoolId, (int) $applicant['period_id']);
        if (! $period || (int) ($period['is_announced'] ?? 0) !== 1 || (string) $applicant['status'] !== 'accepted') {
            return $this->redirectToStatus($school['slug'], $applicant)->with('error', 'Konfirmasi daftar ulang hanya tersedia setelah pengumuman resmi diterbitkan bagi pendaftar berstatus "Diterima".');
        }

        if (PpdbService::isReRegistrationPaidWave($period)) {
            return $this->redirectToStatus($school['slug'], $applicant)->with('error', 'Gelombang ini memiliki tagihan daftar ulang. Silakan unggah bukti pembayaran agar panitia dapat mengonfirmasi Lunas.');
        }

        $res = PpdbService::transitionStatus(
            $schoolId,
            $applicant,
            're_registration',
            'Orang tua / pendaftar mengonfirmasi daftar ulang.',
            'applicant',
            null,
            (string) $applicant['nama_lengkap']
        );

        return $this->redirectToStatus($school['slug'], $applicant)
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function uploadDocument(string $slug)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school] = $guard;
        $schoolId = (int) $school['id'];

        $applicant = $this->findAuthorizedApplicant($schoolId);
        if (! $applicant) {
            if ($resp = $this->recordFailedLookup()) {
                return $resp;
            }
            return redirect()->to(site_url('s/' . $school['slug'] . '/ppdb/status'))->with('error', 'Data pendaftar atau PIN akses tidak valid.');
        }

        $period = (new PpdbPeriodModel())->findOwned($schoolId, (int) $applicant['period_id']);
        $state  = PpdbService::resolvePublicDisplayState($applicant, $period);
        if (! $state['allow_upload']) {
            return $this->redirectToStatus($school['slug'], $applicant)->with('error', 'Unggah berkas ditutup untuk status pendaftaran saat ini.');
        }

        $jenis = trim((string) $this->request->getPost('jenis_dokumen'));
        $file  = $this->request->getFile('berkas');
        $res   = PpdbService::storeDocumentFile($schoolId, (int) $applicant['id'], $jenis, $file, (string) $applicant['nama_lengkap']);

        return $this->redirectToStatus($school['slug'], $applicant)
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function downloadDocument(string $slug, int $docId)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school] = $guard;
        $schoolId = (int) $school['id'];

        $kode  = strtoupper(trim((string) ($this->request->getGet('kode') ?? '')));
        $token = strtoupper(trim((string) ($this->request->getGet('token') ?? '')));
        $app   = $this->verifyApplicantCredentials($schoolId, $kode, $token);
        if (! $app) {
            if ($resp = $this->recordFailedLookup()) {
                return $resp;
            }
            return $this->response->setStatusCode(403)->setBody('Akses berkas PPDB ditolak.');
        }

        return $this->streamOwnedDocument($schoolId, (int) $app['id'], $docId);
    }

    public function uploadReRegistrationPayment(string $slug)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school] = $guard;
        $schoolId = (int) $school['id'];

        $applicant = $this->findAuthorizedApplicant($schoolId);
        if (! $applicant) {
            if ($resp = $this->recordFailedLookup()) {
                return $resp;
            }
            return redirect()->to(site_url('s/' . $school['slug'] . '/ppdb/status'))->with('error', 'Data pendaftar atau PIN akses tidak valid.');
        }

        $period = (new PpdbPeriodModel())->findOwned($schoolId, (int) $applicant['period_id']);
        $res    = PpdbService::submitReRegistrationPayment(
            $schoolId,
            $applicant,
            $period,
            [
                'metode_bayar'      => $this->request->getPost('metode_bayar'),
                'nama_pengirim'     => $this->request->getPost('nama_pengirim'),
                'tanggal_bayar'     => $this->request->getPost('tanggal_bayar'),
                'catatan_pendaftar' => $this->request->getPost('catatan_pendaftar'),
            ],
            $this->request->getFile('bukti_bayar'),
            (string) $applicant['nama_lengkap']
        );

        return $this->redirectToStatus($school['slug'], $applicant)
            ->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function downloadReRegistrationPayment(string $slug, int $paymentId)
    {
        if ($resp = $this->checkRateLimitPrecheck()) {
            return $resp;
        }
        $guard = $this->resolveSchoolOrError($slug);
        if (! is_array($guard)) {
            return $guard;
        }
        [$school] = $guard;
        $schoolId = (int) $school['id'];

        $kode  = strtoupper(trim((string) ($this->request->getGet('kode') ?? '')));
        $token = strtoupper(trim((string) ($this->request->getGet('token') ?? '')));
        $app   = $this->verifyApplicantCredentials($schoolId, $kode, $token);
        if (! $app) {
            if ($resp = $this->recordFailedLookup()) {
                return $resp;
            }
            return $this->response->setStatusCode(403)->setBody('Akses bukti pembayaran PPDB ditolak.');
        }

        return $this->streamOwnedPaymentProof($schoolId, (int) $app['id'], $paymentId);
    }

    private function streamOwnedPaymentProof(int $schoolId, int $applicantId, int $paymentId)
    {
        $pay = (new PpdbPaymentModel())
            ->forSchool($schoolId)
            ->where('id', $paymentId)
            ->where('applicant_id', $applicantId)
            ->first();

        if (! $pay || empty($pay['bukti_file_path'])) {
            return $this->response->setStatusCode(404)->setBody('Bukti pembayaran PPDB tidak ditemukan.');
        }

        $fileName = basename((string) $pay['bukti_file_path']);
        $filePath = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/payments/' . $fileName;
        if (! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('File bukti pembayaran tidak ditemukan.');
        }

        $downloadName = str_replace('"', '', basename((string) ($pay['bukti_nama_asli'] ?? $fileName)));

        return $this->response
            ->setHeader('Content-Type', (string) ($pay['bukti_mime_type'] ?: 'application/octet-stream'))
            ->setHeader('Content-Disposition', 'inline; filename="' . $downloadName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($filePath));
    }

    private function streamOwnedDocument(int $schoolId, int $applicantId, int $docId)
    {
        $doc = (new PpdbDocumentModel())
            ->forSchool($schoolId)
            ->where('id', $docId)
            ->where('applicant_id', $applicantId)
            ->first();

        if (! $doc) {
            return $this->response->setStatusCode(404)->setBody('Berkas PPDB tidak ditemukan.');
        }

        $fileName = basename((string) $doc['file_path']);
        $filePath = WRITEPATH . 'uploads/ppdb/' . $schoolId . '/' . $fileName;
        if (! is_file($filePath)) {
            return $this->response->setStatusCode(404)->setBody('File tidak ditemukan.');
        }

        $downloadName = str_replace('"', '', basename((string) ($doc['nama_file_asli'] ?? $fileName)));

        return $this->response
            ->setHeader('Content-Type', (string) $doc['mime_type'])
            ->setHeader('Content-Disposition', 'inline; filename="' . $downloadName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($filePath));
    }

    private function renderStatusPage(
        array $school,
        array $sub,
        array $applicant,
        ?string $rawMagicToken = null,
        string $kode = '',
        string $token = '',
        string $tglLahir = '',
        bool $hasFullAuth = true
    ) {
        $schoolId  = (int) $school['id'];
        $period    = (new PpdbPeriodModel())->findOwned($schoolId, (int) $applicant['period_id']);
        $documents = (new PpdbDocumentModel())
            ->forSchool($schoolId)
            ->where('applicant_id', (int) $applicant['id'])
            ->orderBy('id', 'ASC')
            ->findAll();
        $rawLogs   = (new PpdbStatusLogModel())
            ->forSchool($schoolId)
            ->where('applicant_id', (int) $applicant['id'])
            ->orderBy('id', 'DESC')
            ->findAll();

        $latestPayment = PpdbService::getLatestPaymentForApplicant($schoolId, (int) $applicant['id']);
        $display       = PpdbService::resolvePublicDisplayState($applicant, $period, $documents, $latestPayment);

        // Sebelum pengumuman dipublikasikan, sembunyikan log keputusan diterima/ditolak maupun aktivitas daftar ulang
        $logs = [];
        foreach ($rawLogs as $lg) {
            if (! $display['is_announced'] && in_array((string) ($lg['status_ke'] ?? ''), ['accepted', 'rejected', 're_registration'], true)) {
                $lg['status_ke'] = 'under_review';
                $lg['catatan']   = 'Pembaruan proses seleksi oleh panitia (hasil resmi menunggu publikasi).';
            }
            $logs[] = $lg;
        }

        $magicUrl   = $hasFullAuth ? ($rawMagicToken !== null ? site_url('ppdb/status/' . $rawMagicToken) : (session()->getFlashdata('ppdb_receipt_url') ?: null)) : null;
        $safeToken  = $hasFullAuth ? ($token !== '' ? $token : (string) $applicant['access_token']) : '';

        return view('ppdb/portal_status', [
            'title'          => 'Cek Status & Bukti PPDB — ' . $school['nama_sekolah'],
            'school'         => $school,
            'subscription'   => $sub,
            'kode'           => $kode !== '' ? $kode : (string) $applicant['kode_pendaftaran'],
            'token'          => $safeToken,
            'tglLahir'       => $tglLahir,
            'hasFullAuth'    => $hasFullAuth,
            'lookupErr'      => '',
            'applicant'      => $applicant,
            'period'         => $period,
            'documents'      => $documents,
            'logs'           => $logs,
            'display'        => $display,
            'latestPayment'  => $latestPayment,
            'paymentMethods' => PpdbService::PAYMENT_METHODS,
            'magicToken'     => $rawMagicToken,
            'magicUrl'       => $magicUrl,
            'statusMeta'     => PpdbService::STATUS_META,
            'docTypes'       => PpdbService::DOC_TYPES,
        ]);
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>}|\CodeIgniter\HTTP\ResponseInterface|null
     */
    private function resolveByMagicToken(string $rawToken)
    {
        $clean = strtolower(trim($rawToken));
        if (! preg_match('/^[a-f0-9]{32,64}$/', $clean)) {
            return null;
        }

        $hash = PpdbService::hashStatusToken($clean);
        $db   = \Config\Database::connect();
        $row  = $db->table('ppdb_applicants a')
            ->select('a.*, sc.status AS school_status')
            ->join('schools sc', 'sc.id = a.school_id', 'inner')
            ->where('a.status_token_hash', $hash)
            ->where('sc.status !=', 'suspended')
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        $school = (new SchoolModel())->findActiveById((int) $row['school_id']);
        if (! $school) {
            return null;
        }

        $sub = SubscriptionService::evaluate($school);
        if (! empty($sub['is_blocked'])) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/subscription_expired', [
                    'school'       => $school,
                    'subscription' => $sub,
                ]));
        }

        if (session()->get('isLoggedIn') !== true) {
            TenantContext::set((int) $school['id'], $school);
        }

        return [$school, $sub, $row];
    }

    private function checkRateLimitPrecheck(): ?\CodeIgniter\HTTP\ResponseInterface
    {
        $ip        = (string) ($this->request->getIPAddress() ?: 'unknown');
        $ipKey     = md5($ip);
        $cache     = \Config\Services::cache();
        $throttler = \Config\Services::throttler();

        $lockedUntil = (int) ($cache->get('ppdb_status_lock_' . $ipKey) ?? 0);
        if ($lockedUntil > time()) {
            return $this->rateLimitedResponse();
        }

        if ($throttler->check('ppdb_status_all_' . $ipKey, 60, MINUTE) === false) {
            return $this->rateLimitedResponse();
        }

        return null;
    }

    private function recordFailedLookup(): ?\CodeIgniter\HTTP\ResponseInterface
    {
        $ip        = (string) ($this->request->getIPAddress() ?: 'unknown');
        $ipKey     = md5($ip);
        $throttler = \Config\Services::throttler();

        if ($throttler->check('ppdb_status_fail_' . $ipKey, 10, MINUTE) === false) {
            \Config\Services::cache()->save('ppdb_status_lock_' . $ipKey, time() + 60, 60);

            return $this->rateLimitedResponse();
        }

        return null;
    }

    private function rateLimitedResponse(): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response
            ->setStatusCode(429)
            ->setHeader('Retry-After', '60')
            ->setBody(view('ppdb/status_invalid', [
                'isRateLimited' => true,
                'message'       => 'Terlalu banyak percobaan pencarian status PPDB dari alamat Anda. Silakan tunggu 1 menit sebelum mencoba kembali.',
            ]));
    }

    private function neutralInvalidResponse(): \CodeIgniter\HTTP\ResponseInterface
    {
        return $this->response
            ->setStatusCode(404)
            ->setBody(view('ppdb/status_invalid', [
                'isRateLimited' => false,
                'message'       => 'Tautan status pendaftaran PPDB tidak valid atau tidak ditemukan.',
            ]));
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}|\CodeIgniter\HTTP\ResponseInterface
     */
    private function resolveSchoolOrError(string $slug)
    {
        $school = (new SchoolModel())->findActiveBySlug($slug);
        if (! $school) {
            throw PageNotFoundException::forPageNotFound('Portal PPDB sekolah tidak ditemukan atau sedang nonaktif.');
        }

        $sub = SubscriptionService::evaluate($school);
        if (! empty($sub['is_blocked'])) {
            return $this->response
                ->setStatusCode(403)
                ->setBody(view('errors/subscription_expired', [
                    'school'       => $school,
                    'subscription' => $sub,
                ]));
        }

        if (session()->get('isLoggedIn') !== true) {
            TenantContext::set((int) $school['id'], $school);
        }

        return [$school, $sub];
    }

    private function findAuthorizedApplicant(int $schoolId): ?array
    {
        $kode  = strtoupper(trim((string) ($this->request->getPost('kode_pendaftaran') ?? '')));
        $token = strtoupper(trim((string) ($this->request->getPost('access_token') ?? '')));

        return $this->verifyApplicantCredentials($schoolId, $kode, $token);
    }

    private function verifyApplicantCredentials(int $schoolId, string $kode, string $token): ?array
    {
        if ($kode === '' || $token === '') {
            return null;
        }

        $row = (new PpdbApplicantModel())
            ->forSchool($schoolId)
            ->where('kode_pendaftaran', $kode)
            ->first();

        if (! $row || ! hash_equals(strtoupper((string) $row['access_token']), $token)) {
            return null;
        }

        return $row;
    }

    private function redirectToStatus(string $slug, array $applicant)
    {
        return redirect()->to(site_url(
            's/' . $slug . '/ppdb/status?kode=' . urlencode((string) $applicant['kode_pendaftaran'])
            . '&token=' . urlencode((string) $applicant['access_token'])
        ));
    }
}
