<?php

namespace App\Controllers;

use App\Libraries\ResendMailer;
use App\Libraries\SubscriptionService;
use App\Libraries\TenantContext;
use App\Libraries\TenantRegistrationGuard;
use App\Models\PlanModel;

class Onboarding extends BaseController
{
    private const RESERVED_SLUGS = [
        'admin', 'finance', 'guru', 'siswa', 'login', 'logout',
        'media', 'daftar-sekolah', 'assets', 'api', 's', 'platform',
        'masuk', 'harga', 'home', 'auth', 'gtm',
    ];

    public function index()
    {
        if ($active = TenantContext::activeSessionSummary()) {
            return redirect()->to(site_url('masuk'))
                ->with('error', 'Anda masih login di sekolah "' . $active['nama_sekolah'] . '". Logout terlebih dahulu untuk mendaftarkan sekolah baru.');
        }

        $planModel        = new PlanModel();
        $plans            = $planModel->getRegistrationPlans();
        $requestedPlan    = strtolower(trim((string) ($this->request->getGet('plan') ?? '')));
        $requestedCycle   = strtolower(trim((string) ($this->request->getGet('cycle') ?? 'monthly')));
        $validCodes       = array_column($plans, 'code');
        $defaultTrialPlan = $planModel->getDefaultTrialPlan();
        $defaultCode      = (string) ($defaultTrialPlan['code'] ?? ($validCodes[0] ?? 'trial'));

        if ($requestedPlan !== '' && in_array($requestedPlan, $validCodes, true)) {
            $selectedPlanCode = $requestedPlan;
        } else {
            $selectedPlanCode = $defaultCode;
        }

        $billingCycle      = in_array($requestedCycle, ['monthly', 'yearly'], true) ? $requestedCycle : 'monthly';
        $campaignRaw       = strtolower(trim((string) ($this->request->getGet('campaign') ?? '')));
        $campaign          = preg_replace('/[^a-z0-9_\-]/', '', $campaignRaw) ?: '';
        $prefillSchoolName = mb_substr(trim((string) ($this->request->getGet('school_name') ?? '')), 0, 150);
        $availableHook     = ($this->request->getGet('available') ?? '') === '1' && $prefillSchoolName !== '';

        $prefillSlug = '';
        if ($prefillSchoolName !== '') {
            $baseSlug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $prefillSchoolName), '-'));
            $baseSlug = mb_substr($baseSlug, 0, 50);
            if (strlen($baseSlug) >= 3) {
                $db          = \Config\Database::connect();
                $prefillSlug = $baseSlug;
                if (in_array($prefillSlug, self::RESERVED_SLUGS, true) || TenantRegistrationGuard::isSlugRegistered($db, $prefillSlug)) {
                    $prefillSlug = mb_substr($baseSlug, 0, 44) . '-baru';
                }
            }
        }

        $detectedJenjang = 'SMA';
        $upperName       = strtoupper($prefillSchoolName);
        if ($upperName !== '') {
            if (preg_match('/\b(SMK|STM)\b/', $upperName) === 1) {
                $detectedJenjang = 'SMK';
            } elseif (preg_match('/\b(SMA|MA|ALIYAH)\b/', $upperName) === 1) {
                $detectedJenjang = 'SMA';
            } elseif (preg_match('/\b(SMP|MTS|TSANAWIYAH)\b/', $upperName) === 1) {
                $detectedJenjang = 'SMP';
            } elseif (preg_match('/\b(SD|SDN|SDS|SDIT|MI|IBTIDAIYAH)\b/', $upperName) === 1) {
                $detectedJenjang = 'SD';
            } elseif (preg_match('/\b(TK|PAUD|KB|RA|RAUDHATUL)\b/', $upperName) === 1) {
                $detectedJenjang = 'TK/PAUD';
            }
        }

        return view('auth/daftar_sekolah', [
            'title'             => 'Daftarkan Sekolah Baru — Anjana',
            'plans'             => $plans,
            'selectedPlanCode'  => $selectedPlanCode,
            'billingCycle'      => $billingCycle,
            'campaign'          => $campaign,
            'prefillSchoolName' => $prefillSchoolName,
            'prefillSlug'       => $prefillSlug,
            'availableHook'     => $availableHook,
            'detectedJenjang'   => $detectedJenjang,
        ]);
    }

    /**
     * Endpoint AJAX real-time untuk mengecek keunikan Email, No. Telepon (normalisasi 08xx/628xx), dan Slug.
     */
    public function checkAvailability()
    {
        $db    = \Config\Database::connect();
        $email = trim((string) ($this->request->getGet('email') ?? ''));
        $phone = trim((string) ($this->request->getGet('no_telp') ?? ''));
        $slug  = strtolower(trim((string) ($this->request->getGet('slug') ?? '')));

        $emailAvailable = true;
        $emailMessage   = '';
        if ($email !== '') {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $emailAvailable = false;
                $emailMessage   = 'Format email sekolah belum valid.';
            } elseif (TenantRegistrationGuard::isEmailRegistered($db, $email)) {
                $emailAvailable = false;
                $emailMessage   = 'Email sudah terdaftar';
            }
        }

        $phoneAvailable  = true;
        $phoneMessage    = '';
        $normalizedPhone = TenantRegistrationGuard::normalizePhone($phone);
        if ($phone !== '') {
            if (strlen($normalizedPhone) < 8) {
                $phoneAvailable = false;
                $phoneMessage   = 'Nomor telepon minimal 8 digit.';
            } elseif (TenantRegistrationGuard::isPhoneRegistered($db, $phone)) {
                $phoneAvailable = false;
                $phoneMessage   = 'Nomor telepon sudah digunakan sekolah lain';
            }
        }

        $slugAvailable = true;
        $slugMessage   = '';
        if ($slug !== '') {
            if (strlen($slug) < 3 || preg_match('/^[a-z0-9_-]+$/', $slug) !== 1) {
                $slugAvailable = false;
                $slugMessage   = 'URL sekolah minimal 3 karakter (huruf, angka, -/_).';
            } elseif (in_array($slug, self::RESERVED_SLUGS, true)) {
                $slugAvailable = false;
                $slugMessage   = 'Nama URL sekolah tersebut tidak tersedia (reserved).';
            } elseif ($db->table('schools')->where('slug', $slug)->countAllResults() > 0) {
                $slugAvailable = false;
                $slugMessage   = 'Nama URL sekolah "' . $slug . '" sudah terdaftar.';
            }
        }

        return $this->response->setJSON([
            'email_available'  => $emailAvailable,
            'email_message'    => $emailMessage,
            'phone_available'  => $phoneAvailable,
            'phone_message'    => $phoneMessage,
            'normalized_phone' => $normalizedPhone,
            'slug_available'   => $slugAvailable,
            'slug_message'     => $slugMessage,
        ]);
    }

    public function store()
    {
        if (session()->get('isLoggedIn') === true && (int) session()->get('school_id') > 0) {
            return redirect()->back()->with('error', 'Silakan logout terlebih dahulu untuk mendaftarkan sekolah baru.');
        }

        $rules = [
            'nama_sekolah'           => 'required|max_length[150]',
            'slug'                   => 'required|min_length[3]|max_length[60]|alpha_dash',
            'jenjang'                => 'required|in_list[TK,SD,SMP,SMA,SMK,Lainnya]',
            'plan_code'              => 'permit_empty|max_length[40]|alpha_dash',
            'billing_cycle'          => 'permit_empty|in_list[monthly,yearly]',
            'tahun_ajaran_nama'      => 'required|max_length[20]',
            'semester'               => 'required|in_list[ganjil,genap]',
            'email_sekolah'          => 'required|valid_email|max_length[120]',
            'no_telp'                => 'required|min_length[8]|max_length[30]|regex_match[/^[0-9+\-\s()]+$/]',
            'alamat_sekolah'         => 'permit_empty|max_length[1000]',
            'admin_username'         => 'required|min_length[3]|max_length[60]|alpha_dash',
            'admin_password'         => 'required|min_length[8]|max_length[72]',
            'admin_password_confirm' => 'required|matches[admin_password]',
        ];

        $messages = [
            'slug' => [
                'alpha_dash' => 'Nama URL sekolah hanya boleh berisi huruf, angka, dan tanda hubung (-/_).',
            ],
            'email_sekolah' => [
                'required'    => 'Email sekolah wajib diisi untuk verifikasi aktivasi akun.',
                'valid_email' => 'Format email sekolah tidak valid.',
            ],
            'no_telp' => [
                'required'    => 'Nomor telepon / WhatsApp sekolah wajib diisi.',
                'min_length'  => 'Nomor telepon minimal 8 digit.',
                'regex_match' => 'Format nomor telepon tidak valid.',
            ],
            'admin_password' => [
                'min_length' => 'Password admin minimal 8 karakter.',
            ],
            'admin_password_confirm' => [
                'matches' => 'Konfirmasi password admin tidak cocok.',
            ],
        ];

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $namaSekolah  = trim((string) $this->request->getPost('nama_sekolah'));
        $slug         = strtolower(trim((string) $this->request->getPost('slug')));
        $jenjang      = (string) $this->request->getPost('jenjang');
        $planInput    = strtolower(trim((string) ($this->request->getPost('plan_code') ?? '')));
        $billingCycle = strtolower(trim((string) ($this->request->getPost('billing_cycle') ?? 'monthly')));
        if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
            $billingCycle = 'monthly';
        }
        $taNama       = trim((string) $this->request->getPost('tahun_ajaran_nama'));
        $semester     = (string) $this->request->getPost('semester');
        $emailSekolah = TenantRegistrationGuard::normalizeEmail((string) $this->request->getPost('email_sekolah'));
        $noTelpRaw    = trim((string) $this->request->getPost('no_telp'));
        $noTelpNorm   = TenantRegistrationGuard::normalizePhone($noTelpRaw);
        $alamat       = trim((string) $this->request->getPost('alamat_sekolah'));
        $adminUser    = trim((string) $this->request->getPost('admin_username'));
        $adminPass    = (string) $this->request->getPost('admin_password');
        $campaignRaw  = strtolower(trim((string) ($this->request->getPost('campaign') ?? '')));
        $campaign     = preg_replace('/[^a-z0-9_\-]/', '', $campaignRaw) ?: '';

        if ($namaSekolah === '' || $taNama === '' || $adminUser === '' || $emailSekolah === '' || strlen($noTelpNorm) < 8) {
            return redirect()->back()->withInput()->with('error', 'Nama sekolah, email, nomor telepon, tahun ajaran, dan username admin wajib diisi lengkap.');
        }

        if (in_array($slug, self::RESERVED_SLUGS, true)) {
            return redirect()->back()->withInput()
                ->with('errors', ['slug' => 'Nama URL sekolah tersebut tidak tersedia (reserved). Gunakan nama lain.'])
                ->with('error', 'Nama URL sekolah tersebut tidak tersedia (reserved). Gunakan nama lain.');
        }

        if ($this->request->getPost('consent_pdp') !== '1') {
            return redirect()->back()->withInput()
                ->with('error', 'Anda wajib menyetujui Kebijakan Privasi & Syarat Ketentuan Pemrosesan Data Anjana (UU PDP) untuk melanjutkan.');
        }

        $db = \Config\Database::connect();
        TenantRegistrationGuard::purgeExpiredUnverified($db, $slug, $emailSekolah, $noTelpNorm);

        if (TenantRegistrationGuard::isSlugRegistered($db, $slug)) {
            return redirect()->back()->withInput()
                ->with('errors', ['slug' => 'Nama URL sekolah "' . $slug . '" sudah terdaftar. Pilih nama lain.'])
                ->with('error', 'Nama URL sekolah "' . $slug . '" sudah terdaftar. Pilih nama lain.');
        }

        // Validasi Unik Backend: Email & No. Telepon (normalisasi 08xx / 628xx)
        $uniqErrors = [];
        if (TenantRegistrationGuard::isEmailRegistered($db, $emailSekolah)) {
            $uniqErrors['email_sekolah'] = 'Email sudah terdaftar';
        }
        if (TenantRegistrationGuard::isPhoneRegistered($db, $noTelpNorm)) {
            $uniqErrors['no_telp'] = 'Nomor telepon sudah digunakan sekolah lain';
        }
        if ($uniqErrors !== []) {
            return redirect()->back()->withInput()
                ->with('errors', $uniqErrors)
                ->with('error', implode(' • ', array_values($uniqErrors)));
        }

        // Validasi Paket sesuai centang "Aktif" & "Tampil di Form Daftar Sekolah"
        $planModel   = new PlanModel();
        $activePlans = $planModel->getRegistrationPlans();
        $planRow     = null;
        foreach ($activePlans as $ap) {
            if (strtolower((string) ($ap['code'] ?? '')) === $planInput) {
                $planRow = $ap;
                break;
            }
        }
        if (! $planRow) {
            $planRow = $planModel->getDefaultTrialPlan();
        }

        $planCode  = (string) ($planRow['code'] ?? 'trial');
        $planName  = (string) ($planRow['name'] ?? 'Trial (14 Hari)');
        $trialDays = max(1, (int) ($planRow['trial_days'] ?? SubscriptionService::DEFAULT_TRIAL_DAYS));

        $kodeSekolah = 'SCH-' . strtoupper(bin2hex(random_bytes(3)));
        while ($db->table('schools')->where('kode_sekolah', $kodeSekolah)->countAllResults() > 0) {
            $kodeSekolah = 'SCH-' . strtoupper(bin2hex(random_bytes(3)));
        }

        $verificationToken = bin2hex(random_bytes(32));
        $tokenExpiresAt    = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $now               = date('Y-m-d H:i:s');
        $db->transBegin();

        $schoolPayload = [
            'slug'                          => $slug,
            'kode_sekolah'                  => $kodeSekolah,
            'nama_sekolah'                  => $namaSekolah,
            'jenjang'                       => $jenjang,
            'alamat_sekolah'                => $alamat !== '' ? $alamat : null,
            'no_telp'                       => $noTelpNorm,
            'email_sekolah'                 => $emailSekolah,
            'verification_token'            => $verificationToken,
            'verification_token_expires_at' => $tokenExpiresAt,
            'email_verified_at'             => null,
            'login_judul_hero'              => 'Halo, Selamat Datang!',
            'login_deskripsi_hero'          => 'Kelola administrasi akademik, nilai siswa, jadwal mengajar, dan keuangan ' . $namaSekolah . ' secara terpadu.',
            'login_footer'                  => '© ' . date('Y') . ' ' . $namaSekolah . '. Didukung oleh Anjana.',
            'login_judul_form'              => 'Selamat Datang Kembali!',
            'login_subjudul_form'           => 'Masuk menggunakan akun sekolah ' . $namaSekolah . '.',
            'login_teks_tombol'             => 'Masuk Sekarang',
            'login_catatan_bantuan'         => 'Butuh bantuan akses? Hubungi Admin / Tata Usaha ' . $namaSekolah . '.',
            'status'                        => 'pending_verification',
            'paket_langganan'               => $planCode,
            'plan'                          => $planCode,
            'subscription_status'           => SubscriptionService::STATUS_TRIAL,
            'current_period_end'            => null,
            'trial_ends_at'                 => null,
            'email_reminder_stage'          => \App\Libraries\TrialEmailService::STAGE_NONE,
            'legal_consent_at'              => $now,
            'subscription_notes'            => 'Menunggu verifikasi email untuk paket ' . $planName . ' (Trial ' . $trialDays . ' hari).',
            'created_at'                    => $now,
            'updated_at'                    => $now,
        ];
        if ($db->fieldExists('onboarding_campaign', 'schools')) {
            $schoolPayload['onboarding_campaign'] = $campaign !== '' ? mb_substr($campaign, 0, 60) : null;
        }

        $db->table('schools')->insert($schoolPayload);
        $newSchoolId = (int) $db->insertID();

        // Sinkronisasi awal ke profil_sekolah milik tenant baru
        $db->table('profil_sekolah')->insert([
            'school_id'             => $newSchoolId,
            'nama_sekolah'          => $namaSekolah,
            'jenjang'               => $jenjang,
            'alamat_sekolah'        => $schoolPayload['alamat_sekolah'],
            'no_telp'               => $schoolPayload['no_telp'],
            'email_sekolah'         => $schoolPayload['email_sekolah'],
            'login_judul_hero'      => $schoolPayload['login_judul_hero'],
            'login_deskripsi_hero'  => $schoolPayload['login_deskripsi_hero'],
            'login_footer'          => $schoolPayload['login_footer'],
            'login_judul_form'      => $schoolPayload['login_judul_form'],
            'login_subjudul_form'   => $schoolPayload['login_subjudul_form'],
            'login_teks_tombol'     => $schoolPayload['login_teks_tombol'],
            'login_catatan_bantuan' => $schoolPayload['login_catatan_bantuan'],
            'updated_at'            => $now,
        ]);

        // Catat order pilihan paket
        $orderAmount = 0.0;
        if ($planRow) {
            $orderAmount = $billingCycle === 'yearly'
                ? (float) ($planRow['price_yearly'] ?? 0)
                : (float) ($planRow['price_monthly'] ?? 0);
        }

        $db->table('subscription_orders')->insert([
            'school_id'     => $newSchoolId,
            'order_code'    => 'ORD-' . strtoupper(bin2hex(random_bytes(4))),
            'plan_code'     => $planCode,
            'billing_cycle' => $billingCycle,
            'amount'        => $orderAmount,
            'status'        => 'trial_active',
            'notes'         => 'Registrasi paket ' . $planName . ' (menunggu verifikasi email, trial ' . $trialDays . ' hari).',
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        // Buat Tahun Ajaran aktif perdana milik sekolah baru
        $db->table('tahun_ajaran')->insert([
            'school_id'  => $newSchoolId,
            'nama'       => $taNama,
            'semester'   => $semester,
            'is_aktif'   => 1,
            'created_at' => $now,
        ]);
        $newTaId = (int) $db->insertID();

        // Buat Periode PPDB awal milik sekolah baru
        $db->table('ppdb_periods')->insert([
            'school_id'                          => $newSchoolId,
            'tahun_ajaran_id'                    => $newTaId > 0 ? $newTaId : null,
            'nama_periode'                       => 'PPDB Gelombang 1 (' . $taNama . ')',
            'jalur'                              => 'Reguler',
            'public_code'                        => 'GEL-' . strtoupper(bin2hex(random_bytes(3))),
            'tanggal_mulai'                      => date('Y-01-01'),
            'tanggal_selesai'                    => date('Y-12-31'),
            'kuota'                              => 100,
            'biaya_pendaftaran'                  => 0.00,
            'is_re_registration_paid'            => 0,
            'biaya_daftar_ulang'                 => 0.00,
            'is_aktif'                           => 1,
            'is_announced'                       => 0,
            're_registration_instructions'       => 'Silakan konfirmasi daftar ulang secara online melalui tautan status ini, lalu bawa berkas asli ke Sekretariat PPDB sekolah.',
            're_registration_payment_instructions' => null,
            're_registration_deadline'           => null,
            'keterangan'                         => 'Penerimaan Peserta Didik Baru ' . $namaSekolah,
            'created_at'                         => $now,
            'updated_at'                         => $now,
        ]);

        // Buat Akun Admin awal (nonaktif sampai verifikasi email selesai)
        $db->table('users')->insert([
            'school_id'     => $newSchoolId,
            'username'      => $adminUser,
            'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT),
            'role'          => 'admin',
            'is_active'     => 0,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('error', 'Gagal mendaftarkan sekolah baru. Silakan coba lagi.');
        }

        $db->transCommit();
        TenantContext::clear();

        $verifyUrl = site_url('auth/verify?token=' . urlencode($verificationToken));
        $mailRes   = $this->sendVerificationEmail($emailSekolah, $namaSekolah, $slug, $planName, $trialDays, $verifyUrl);

        // Kirim notifikasi ke Telegram Owner Anjana (non-blocking)
        try {
            (new \App\Libraries\TelegramNotifier($db))->notifyTrialRegistered($schoolPayload, [
                'plan_name'      => $planName,
                'billing_cycle'  => $billingCycle,
                'trial_days'     => $trialDays,
                'admin_username' => $adminUser,
                'campaign'       => $campaign,
                'mail_ok'        => ! empty($mailRes['ok']),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[Onboarding] Telegram notify error: ' . $e->getMessage());
        }

        if (! empty($mailRes['ok'])) {
            return redirect()->to(site_url('daftar-sekolah/menunggu-verifikasi?school=' . urlencode($slug)))
                ->with('success', 'Pendaftaran sekolah "' . $namaSekolah . '" berhasil! Silakan cek inbox email ' . $emailSekolah . ' dari onboarding@anjana.id dan klik tautan aktivasi (berlaku 24 jam).');
        }

        $redirect = redirect()->to(site_url('daftar-sekolah/menunggu-verifikasi?school=' . urlencode($slug)))
            ->with('success', 'Pendaftaran sekolah "' . $namaSekolah . '" berhasil disimpan dengan status menunggu verifikasi.')
            ->with('mail_error', (string) ($mailRes['error'] ?? 'Pengiriman email SMTP belum aktif.'));

        if (ENVIRONMENT === 'development') {
            $redirect->with('dev_verify_url', $verifyUrl);
        }

        return $redirect;
    }

    public function pendingVerification()
    {
        $slug   = strtolower(trim((string) ($this->request->getGet('school') ?? '')));
        $school = null;
        if ($slug !== '') {
            $db     = \Config\Database::connect();
            $school = $db->table('schools')->where('slug', $slug)->get()->getRowArray() ?: null;
        }

        if ($school && ($school['status'] ?? '') !== 'pending_verification' && ! empty($school['email_verified_at'])) {
            return redirect()->to(site_url('s/' . $slug . '/login'))
                ->with('success', 'Akun sekolah "' . $school['nama_sekolah'] . '" sudah aktif. Silakan login.');
        }

        $devVerifyUrl = session()->getFlashdata('dev_verify_url');

        return view('auth/menunggu_verifikasi', [
            'title'        => 'Menunggu Verifikasi Email — Anjana',
            'school'       => $school,
            'devVerifyUrl' => $devVerifyUrl,
        ]);
    }

    public function resendVerification()
    {
        $slug = strtolower(trim((string) ($this->request->getPost('slug') ?? '')));
        if ($slug === '') {
            return redirect()->to(site_url('daftar-sekolah'))->with('error', 'Data sekolah tidak ditemukan.');
        }

        $db     = \Config\Database::connect();
        $school = $db->table('schools')->where('slug', $slug)->get()->getRowArray();
        if (! $school) {
            return redirect()->to(site_url('daftar-sekolah'))->with('error', 'Sekolah tidak ditemukan.');
        }

        if (($school['status'] ?? '') !== 'pending_verification') {
            return redirect()->to(site_url('s/' . $slug . '/login'))
                ->with('success', 'Akun sekolah sudah aktif sebelumnya. Silakan login.');
        }

        $email = trim((string) ($school['email_sekolah'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->back()->with('error', 'Email sekolah tidak valid.');
        }

        $newToken  = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $db->table('schools')->where('id', (int) $school['id'])->update([
            'verification_token'            => $newToken,
            'verification_token_expires_at' => $expiresAt,
            'updated_at'                    => date('Y-m-d H:i:s'),
        ]);

        $planMeta  = SubscriptionService::getPlanMeta((string) ($school['plan'] ?? 'trial'));
        $planName  = (string) ($planMeta['name'] ?? 'Trial (14 Hari)');
        $trialDays = max(1, (int) ($planMeta['trial_days'] ?? SubscriptionService::DEFAULT_TRIAL_DAYS));
        $verifyUrl = site_url('auth/verify?token=' . urlencode($newToken));

        $mailRes = $this->sendVerificationEmail($email, (string) $school['nama_sekolah'], $slug, $planName, $trialDays, $verifyUrl);
        if (! empty($mailRes['ok'])) {
            return redirect()->to(site_url('daftar-sekolah/menunggu-verifikasi?school=' . urlencode($slug)))
                ->with('success', 'Tautan aktivasi baru telah dikirim ke inbox ' . $email . ' via onboarding@anjana.id (berlaku 24 jam).');
        }

        $redirect = redirect()->to(site_url('daftar-sekolah/menunggu-verifikasi?school=' . urlencode($slug)))
            ->with('mail_error', 'Pengiriman email verifikasi mengalami kendala. Silakan periksa kembali alamat email Anda atau coba kirim ulang beberapa saat lagi.');

        if (ENVIRONMENT === 'development') {
            $redirect->with('dev_verify_url', $verifyUrl);
        }

        return $redirect;
    }

    /**
     * @return array<string, mixed>
     */
    private function sendVerificationEmail(
        string $toEmail,
        string $namaSekolah,
        string $slug,
        string $planName,
        int $trialDays,
        string $verifyUrl
    ): array {
        try {
            $html = view('emails/verify_school', [
                'namaSekolah' => $namaSekolah,
                'slug'        => $slug,
                'planName'    => $planName,
                'trialDays'   => $trialDays,
                'verifyUrl'   => $verifyUrl,
            ]);
            $subject = 'Aktivasi Akun Sekolah ' . $namaSekolah . ' — Anjana';
            $mailer  = new ResendMailer();

            return $mailer->send($toEmail, $subject, $html, [
                'text' => "Halo {$namaSekolah}, klik tautan berikut untuk mengaktifkan akun sekolah Anjana Anda (berlaku 24 jam): {$verifyUrl}",
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Onboarding] Gagal mengirim email verifikasi: ' . $e->getMessage());

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
