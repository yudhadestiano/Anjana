<?php

namespace App\Controllers;

use App\Libraries\SubscriptionService;
use App\Libraries\TenantContext;
use App\Models\PlanModel;

class Onboarding extends BaseController
{
    private const RESERVED_SLUGS = [
        'admin', 'finance', 'guru', 'siswa', 'login', 'logout',
        'media', 'daftar-sekolah', 'assets', 'api', 's', 'platform',
        'masuk', 'harga', 'home',
    ];

    public function index()
    {
        if ($active = TenantContext::activeSessionSummary()) {
            return redirect()->to(site_url('masuk'))
                ->with('error', 'Anda masih login di sekolah "' . $active['nama_sekolah'] . '". Logout terlebih dahulu untuk mendaftarkan sekolah baru.');
        }

        $plans            = (new PlanModel())->getActivePlans();
        $requestedPlan    = strtolower(trim((string) ($this->request->getGet('plan') ?? 'trial')));
        $requestedCycle   = strtolower(trim((string) ($this->request->getGet('cycle') ?? 'monthly')));
        $validCodes       = array_column($plans, 'code');
        $selectedPlanCode = in_array($requestedPlan, $validCodes, true) ? $requestedPlan : ($validCodes[0] ?? 'trial');
        $billingCycle     = in_array($requestedCycle, ['monthly', 'yearly'], true) ? $requestedCycle : 'monthly';

        return view('auth/daftar_sekolah', [
            'title'            => 'Daftarkan Sekolah Baru — Anjana',
            'plans'            => $plans,
            'selectedPlanCode' => $selectedPlanCode,
            'billingCycle'     => $billingCycle,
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
            'email_sekolah'          => 'permit_empty|valid_email|max_length[120]',
            'no_telp'                => 'permit_empty|max_length[30]|regex_match[/^[0-9+\-\s()]*$/]',
            'alamat_sekolah'         => 'permit_empty|max_length[1000]',
            'admin_username'         => 'required|min_length[3]|max_length[60]|alpha_dash',
            'admin_password'         => 'required|min_length[8]|max_length[72]',
            'admin_password_confirm' => 'required|matches[admin_password]',
        ];

        $messages = [
            'slug' => [
                'alpha_dash' => 'Nama URL sekolah hanya boleh berisi huruf, angka, dan tanda hubung (-/_).',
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
        $planInput    = strtolower(trim((string) ($this->request->getPost('plan_code') ?? 'trial')));
        $billingCycle = strtolower(trim((string) ($this->request->getPost('billing_cycle') ?? 'monthly')));
        if (! in_array($billingCycle, ['monthly', 'yearly'], true)) {
            $billingCycle = 'monthly';
        }
        $taNama       = trim((string) $this->request->getPost('tahun_ajaran_nama'));
        $semester     = (string) $this->request->getPost('semester');
        $emailSekolah = trim((string) $this->request->getPost('email_sekolah'));
        $noTelp       = trim((string) $this->request->getPost('no_telp'));
        $alamat       = trim((string) $this->request->getPost('alamat_sekolah'));
        $adminUser    = trim((string) $this->request->getPost('admin_username'));
        $adminPass    = (string) $this->request->getPost('admin_password');

        if ($namaSekolah === '' || $taNama === '' || $adminUser === '') {
            return redirect()->back()->withInput()->with('error', 'Nama sekolah, tahun ajaran, dan username admin wajib diisi.');
        }

        if (in_array($slug, self::RESERVED_SLUGS, true)) {
            return redirect()->back()->withInput()->with('error', 'Nama URL sekolah tersebut tidak tersedia (reserved). Gunakan nama lain.');
        }

        $db = \Config\Database::connect();
        if ($db->table('schools')->where('slug', $slug)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Nama URL sekolah "' . $slug . '" sudah terdaftar. Pilih nama lain.');
        }

        $planModel = new PlanModel();
        $planRow   = $planModel->findByCode($planInput !== '' ? $planInput : 'trial');
        if (! $planRow || (int) ($planRow['is_active'] ?? 0) !== 1) {
            $planRow = $planModel->findByCode('trial');
        }

        $planCode  = (string) ($planRow['code'] ?? 'trial');
        $planName  = (string) ($planRow['name'] ?? 'Trial Gratis');
        $trialDays = max(1, (int) ($planRow['trial_days'] ?? SubscriptionService::DEFAULT_TRIAL_DAYS));
        $periodEnd = date('Y-m-d H:i:s', strtotime('+' . $trialDays . ' days'));

        $kodeSekolah = 'SCH-' . strtoupper(bin2hex(random_bytes(3)));
        while ($db->table('schools')->where('kode_sekolah', $kodeSekolah)->countAllResults() > 0) {
            $kodeSekolah = 'SCH-' . strtoupper(bin2hex(random_bytes(3)));
        }

        $now = date('Y-m-d H:i:s');
        $db->transBegin();

        $schoolPayload = [
            'slug'                  => $slug,
            'kode_sekolah'          => $kodeSekolah,
            'nama_sekolah'          => $namaSekolah,
            'jenjang'               => $jenjang,
            'alamat_sekolah'        => $alamat !== '' ? $alamat : null,
            'no_telp'               => $noTelp !== '' ? $noTelp : null,
            'email_sekolah'         => $emailSekolah !== '' ? $emailSekolah : null,
            'login_judul_hero'      => 'Halo, Selamat Datang!',
            'login_deskripsi_hero'  => 'Kelola administrasi akademik, nilai siswa, jadwal mengajar, dan keuangan ' . $namaSekolah . ' secara terpadu.',
            'login_footer'          => '© ' . date('Y') . ' ' . $namaSekolah . '. Didukung oleh Anjana.',
            'login_judul_form'      => 'Selamat Datang Kembali!',
            'login_subjudul_form'   => 'Masuk menggunakan akun sekolah ' . $namaSekolah . '.',
            'login_teks_tombol'     => 'Masuk Sekarang',
            'login_catatan_bantuan' => 'Butuh bantuan akses? Hubungi Admin / Tata Usaha ' . $namaSekolah . '.',
            'status'                => 'aktif',
            'paket_langganan'       => $planCode,
            'plan'                  => $planCode,
            'subscription_status'   => SubscriptionService::STATUS_TRIAL,
            'current_period_end'    => $periodEnd,
            'trial_ends_at'         => $periodEnd,
            'email_reminder_stage'  => \App\Libraries\TrialEmailService::STAGE_NONE,
            'subscription_notes'    => 'Registrasi awal paket ' . $planName . ' (Trial ' . $trialDays . ' hari).',
            'created_at'            => $now,
            'updated_at'            => $now,
        ];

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

        // Catat order pilihan paket (trial aktif terlebih dahulu)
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
            'notes'         => 'Registrasi paket ' . $planName . ' dengan masa trial ' . $trialDays . ' hari.',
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
            'school_id'                    => $newSchoolId,
            'tahun_ajaran_id'              => $newTaId > 0 ? $newTaId : null,
            'nama_periode'                 => 'PPDB Gelombang 1 (' . $taNama . ')',
            'jalur'                        => 'Reguler',
            'public_code'                  => 'GEL-' . strtoupper(bin2hex(random_bytes(3))),
            'tanggal_mulai'                => date('Y-01-01'),
            'tanggal_selesai'              => date('Y-12-31'),
            'kuota'                                => 100,
            'biaya_pendaftaran'                    => 0.00,
            'is_re_registration_paid'              => 0,
            'biaya_daftar_ulang'                   => 0.00,
            'is_aktif'                             => 1,
            'is_announced'                         => 0,
            're_registration_instructions'         => 'Silakan konfirmasi daftar ulang secara online melalui tautan status ini, lalu bawa berkas asli ke Sekretariat PPDB sekolah.',
            're_registration_payment_instructions' => null,
            're_registration_deadline'             => null,
            'keterangan'                           => 'Penerimaan Peserta Didik Baru ' . $namaSekolah,
            'created_at'                   => $now,
            'updated_at'                   => $now,
        ]);

        // Buat Akun Admin awal terikat ke school_id baru
        $db->table('users')->insert([
            'school_id'     => $newSchoolId,
            'username'      => $adminUser,
            'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT),
            'role'          => 'admin',
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('error', 'Gagal mendaftarkan sekolah baru. Silakan coba lagi.');
        }

        $db->transCommit();
        TenantContext::clear();

        // Kirim Welcome Email Hari ke-0 (non-blocking agar registrasi tetap sukses meski SMTP/Resend belum diisi)
        try {
            $createdSchool = $db->table('schools')->where('id', $newSchoolId)->get()->getRowArray();
            if (is_array($createdSchool)) {
                (new \App\Libraries\TrialEmailService())->sendStageForSchool(
                    $createdSchool,
                    \App\Libraries\TrialEmailService::STAGE_WELCOME
                );
            }
        } catch (\Throwable $e) {
            log_message('error', '[Onboarding] Gagal mengirim email welcome trial: ' . $e->getMessage());
        }

        return redirect()->to(site_url('s/' . $slug . '/login'))
            ->with('success', 'Sekolah "' . $namaSekolah . '" berhasil didaftarkan pada paket ' . $planName . ' (Trial ' . $trialDays . ' hari aktif). Silakan login sebagai "' . $adminUser . '".');
    }
}
