<?php

namespace App\Controllers;

use App\Libraries\SubscriptionService;
use App\Libraries\TenantContext;
use App\Models\SchoolModel;

class Auth extends BaseController
{
    public function index()
    {
        if (session()->get('isLoggedIn') === true && (int) session()->get('school_id') > 0) {
            return redirect()->to($this->dashboardPathByRole((string) session()->get('role')));
        }

        return redirect()->to(site_url('login'));
    }

    public function loginForm(?string $routeSlug = null)
    {
        $active = TenantContext::activeSessionSummary();
        if ($active !== null) {
            $requestedSchool = trim((string) ($routeSlug ?? $this->request->getGet('school') ?? ''));
            if ($requestedSchool !== '') {
                $targetSchool = TenantContext::resolveForLogin($this->request, $routeSlug);
                if (! $targetSchool || (int) $targetSchool['id'] !== (int) $active['school_id']) {
                    $targetName = $targetSchool ? (string) $targetSchool['nama_sekolah'] : $requestedSchool;
                    $targetSlug = $targetSchool ? (string) $targetSchool['slug'] : '';

                    return redirect()->to(site_url('masuk'))
                        ->with('cross_school_block', [
                            'from_name'     => $active['nama_sekolah'],
                            'from_role'     => $active['role'],
                            'dashboard_url' => $active['dashboard_url'],
                            'to_name'       => $targetName,
                            'to_slug'       => $targetSlug,
                        ])
                        ->with('error', 'Anda masih login di sekolah "' . $active['nama_sekolah'] . '". Logout terlebih dahulu sebelum masuk ke "' . $targetName . '".');
                }
            }

            return redirect()->to($active['dashboard_url']);
        }

        $school = TenantContext::resolveForLogin($this->request, $routeSlug);
        if ($school) {
            TenantContext::set((int) $school['id'], $school);
        } elseif ($routeSlug !== null || trim((string) ($this->request->getGet('school') ?? '')) !== '') {
            return redirect()->to(site_url('login'))->with('error', 'Nama atau kode sekolah tersebut tidak ditemukan atau sedang nonaktif.');
        }

        return view('auth/login', [
            'title'        => 'Masuk Sistem Sekolah',
            'loginSlug'    => $school['slug'] ?? 'default',
            'subscription' => $school ? SubscriptionService::evaluate($school) : null,
        ]);
    }

    public function attemptLogin(?string $routeSlug = null)
    {
        $active = TenantContext::activeSessionSummary();
        if ($active !== null) {
            $targetSchool = TenantContext::resolveForLogin($this->request, $routeSlug);
            if (! $targetSchool || (int) $targetSchool['id'] !== (int) $active['school_id']) {
                $targetName = $targetSchool ? (string) $targetSchool['nama_sekolah'] : 'sekolah lain';
                $targetSlug = $targetSchool ? (string) $targetSchool['slug'] : '';

                return redirect()->to(site_url('masuk'))
                    ->with('cross_school_block', [
                        'from_name'     => $active['nama_sekolah'],
                        'from_role'     => $active['role'],
                        'dashboard_url' => $active['dashboard_url'],
                        'to_name'       => $targetName,
                        'to_slug'       => $targetSlug,
                    ])
                    ->with('error', 'Akses masuk ke sekolah "' . $targetName . '" ditolak karena Anda masih login di "' . $active['nama_sekolah'] . '".');
            }

            return redirect()->to($active['dashboard_url']);
        }

        $rules = [
            'username' => [
                'label'  => 'Username',
                'rules'  => 'required|max_length[60]',
                'errors' => [
                    'required'   => 'Username dan password wajib diisi.',
                    'max_length' => 'Username atau password salah.',
                ],
            ],
            'password' => [
                'label'  => 'Password',
                'rules'  => 'required',
                'errors' => [
                    'required' => 'Username dan password wajib diisi.',
                ],
            ],
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $school = TenantContext::resolveForLogin($this->request, $routeSlug);
        if (! $school || ($school['status'] ?? '') === 'suspended') {
            return redirect()->back()->withInput(['username' => $username])->with('error', 'Sekolah tidak ditemukan atau sedang nonaktif.');
        }

        if (($school['status'] ?? '') === 'pending_verification') {
            $maskedEmail = \App\Libraries\ActivityAuditService::maskEmail($school['email_sekolah'] ?? '');
            return redirect()->to(site_url('daftar-sekolah/menunggu-verifikasi?school=' . urlencode((string) $school['slug'])))
                ->with('error', 'Akun sekolah belum diverifikasi. Silakan buka email (' . $maskedEmail . ') dan klik tautan aktivasi (berlaku 24 jam).');
        }

        $subscription = SubscriptionService::evaluate($school);
        $schoolId     = (int) $school['id'];

        $db   = \Config\Database::connect();
        $user = $db->table('users')
            ->where('username', $username)
            ->where('school_id', $schoolId)
            ->get()
            ->getRowArray();

        // Pesan generik agar tidak membocorkan keberadaan username atau status akun
        if (! $user || (int) $user['is_active'] !== 1 || ! password_verify($password, (string) $user['password_hash'])) {
            return redirect()->back()->withInput(['username' => $username])->with('error', 'Username atau password salah.');
        }

        // Saat expired penuh (SUBSCRIPTION_EXPIRED), hanya role 'admin' yang diizinkan masuk ke halaman Langganan & Ekspor
        if ($subscription['is_blocked'] && ! ($subscription['block_code'] === 'SUBSCRIPTION_EXPIRED' && (string) $user['role'] === 'admin')) {
            return redirect()->back()->withInput(['username' => $username])->with('error', $subscription['block_reason']);
        }

        $displayName = $this->resolveDisplayName($db, $schoolId, (int) $user['id'], (string) $user['role'], (string) $user['username']);

        TenantContext::set($schoolId, $school);
        session()->regenerate(true);
        session()->set([
            'isLoggedIn'                => true,
            'user_id'                   => (int) $user['id'],
            'school_id'                 => $schoolId,
            'school_slug'               => (string) $school['slug'],
            'username'                  => $user['username'],
            'display_name'              => $displayName,
            'role'                      => $user['role'],
            'tour_dismissed_this_login' => false,
        ]);

        $db->table('users')
            ->where('id', (int) $user['id'])
            ->where('school_id', $schoolId)
            ->update([
                'last_login' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        // Kirim notifikasi Telegram saat ada pengunjung mencoba portal Demo atau login sekolah Trial (non-blocking)
        try {
            (new \App\Libraries\TelegramNotifier($db))->notifyDemoOrTrialLogin(
                $school,
                $user,
                $displayName,
                (string) ($this->request->getIPAddress() ?: '')
            );
        } catch (\Throwable $e) {
            log_message('warning', '[Auth] Telegram login notify error: ' . $e->getMessage());
        }

        if ($subscription['is_blocked'] && (string) $user['role'] === 'admin') {
            return redirect()->to(site_url('admin/langganan'))
                ->with('warning', 'Masa aktif paket sekolah berakhir. Silakan lakukan perpanjangan paket atau ekspor backup data Anda.');
        }

        return redirect()->to($this->dashboardPathByRole((string) $user['role']))
            ->with('success', 'Selamat datang, ' . $displayName . '.');
    }

    public function verify()
    {
        $token = trim((string) ($this->request->getGet('token') ?? ''));
        if ($token === '' || preg_match('/^[a-f0-9]{32,128}$/i', $token) !== 1) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Tautan verifikasi tidak valid. Pastikan Anda membuka link lengkap dari email.');
        }

        $schoolModel = new SchoolModel();
        $school      = $schoolModel->findByVerificationToken($token);
        if (! $school) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Token verifikasi tidak ditemukan atau sudah digunakan.');
        }

        $slug = (string) ($school['slug'] ?? 'default');
        if (($school['status'] ?? '') === 'suspended') {
            return redirect()->to(site_url('login'))
                ->with('error', 'Akun sekolah "' . $school['nama_sekolah'] . '" sedang dinonaktifkan (Suspended) dan tidak dapat diaktifkan melalui tautan ini.');
        }
        if (($school['status'] ?? '') !== 'pending_verification') {
            return redirect()->to(site_url('s/' . $slug . '/login'))
                ->with('success', 'Akun sekolah "' . $school['nama_sekolah'] . '" sudah aktif sebelumnya. Silakan login.');
        }

        $expiresAt = trim((string) ($school['verification_token_expires_at'] ?? ''));
        $expiresTs = $expiresAt !== '' ? strtotime($expiresAt) : false;
        if ($expiresTs === false || $expiresTs < time()) {
            return redirect()->to(site_url('daftar-sekolah/menunggu-verifikasi?school=' . urlencode($slug)))
                ->with('error', 'Tautan verifikasi sudah kedaluwarsa (melebihi 24 jam). Silakan minta kirim ulang email verifikasi.');
        }

        $db       = \Config\Database::connect();
        $schoolId = (int) $school['id'];
        $planCode = strtolower(trim((string) ($school['plan'] ?? $school['paket_langganan'] ?? 'trial')));
        $planMeta = SubscriptionService::getPlanMeta($planCode);
        $trialDays = max(1, (int) ($planMeta['trial_days'] ?? SubscriptionService::DEFAULT_TRIAL_DAYS));
        $nowSql    = date('Y-m-d H:i:s');
        $trialEnd  = date('Y-m-d H:i:s', strtotime('+' . $trialDays . ' days'));

        $db->transBegin();

        $db->table('schools')->where('id', $schoolId)->update([
            'status'                        => 'aktif',
            'subscription_status'           => SubscriptionService::STATUS_TRIAL,
            'trial_ends_at'                 => $trialEnd,
            'current_period_end'            => $trialEnd,
            'email_verified_at'             => $nowSql,
            'verification_token'            => null,
            'verification_token_expires_at' => null,
            'subscription_notes'            => 'Email terverifikasi pada ' . $nowSql . '. Trial ' . $trialDays . ' hari aktif.',
            'updated_at'                    => $nowSql,
        ]);

        $db->table('users')->where('school_id', $schoolId)->update([
            'is_active'  => 1,
            'updated_at' => $nowSql,
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to(site_url('login'))
                ->with('error', 'Gagal mengaktifkan akun sekolah. Silakan coba lagi.');
        }

        $db->transCommit();
        TenantContext::clear();

        // Kirim email selamat datang & notifikasi Telegram (non-blocking)
        try {
            $freshSchool = $db->table('schools')->where('id', $schoolId)->get()->getRowArray();
            if (is_array($freshSchool)) {
                (new \App\Libraries\TrialEmailService())->sendStageForSchool(
                    $freshSchool,
                    \App\Libraries\TrialEmailService::STAGE_WELCOME
                );
                (new \App\Libraries\TelegramNotifier($db))->notifyTrialActivated($freshSchool, $trialDays);
            }
        } catch (\Throwable $e) {
            log_message('error', '[Verify] Gagal mengirim email welcome/Telegram setelah verifikasi: ' . $e->getMessage());
        }

        return redirect()->to(site_url('s/' . $slug . '/login'))
            ->with('success', 'Email berhasil diverifikasi! Akun sekolah "' . $school['nama_sekolah'] . '" kini aktif dengan masa Trial ' . $trialDays . ' hari. Silakan login sebagai administrator.');
    }

    public function logout()
    {
        $slug           = (string) (session()->get('school_slug') ?? '');
        $nextSlugInput  = strtolower(trim((string) ($this->request->getPost('next_school') ?? '')));
        $nextSchool     = $nextSlugInput !== '' ? (new SchoolModel())->findActiveBySlug($nextSlugInput) : null;

        TenantContext::clear();
        session()->destroy();

        if ($nextSchool) {
            return redirect()->to(site_url('s/' . $nextSchool['slug'] . '/login'))
                ->with('success', 'Anda telah keluar dari sesi sebelumnya. Silakan login ke ' . $nextSchool['nama_sekolah'] . '.');
        }

        $loginRedirect = ($slug !== '' && $slug !== 'default')
            ? site_url('s/' . $slug . '/login')
            : site_url('login');

        return redirect()->to($loginRedirect)->with('success', 'Anda telah keluar dari sistem.');
    }

    private function resolveDisplayName($db, int $schoolId, int $userId, string $role, string $fallback): string
    {
        if ($role === 'guru') {
            $guru = $db->table('guru')->select('nama')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
            if ($guru && ! empty($guru['nama'])) {
                return (string) $guru['nama'];
            }
        } elseif ($role === 'siswa') {
            $siswa = $db->table('siswa')->select('nama')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
            if ($siswa && ! empty($siswa['nama'])) {
                return (string) $siswa['nama'];
            }
        } elseif ($role === 'admin') {
            return 'Administrator';
        } elseif ($role === 'ppdb_admin') {
            return 'Panitia PPDB (' . $fallback . ')';
        } elseif ($role === 'finance') {
            return 'Staff Finance';
        } elseif ($role === 'guru_bk') {
            return 'Guru BK (' . $fallback . ')';
        } elseif ($role === 'kepala_sekolah') {
            return 'Kepala Sekolah (' . $fallback . ')';
        } elseif ($role === 'yayasan') {
            return 'Pengurus Yayasan (' . $fallback . ')';
        } elseif ($role === 'wali_murid') {
            $parent = $db->table('parents')->select('nama')->where('user_id', $userId)->where('school_id', $schoolId)->get()->getRowArray();
            return ($parent && ! empty($parent['nama'])) ? (string) $parent['nama'] : ('Wali Murid (' . $fallback . ')');
        }

        return $fallback;
    }

    private function dashboardPathByRole(string $role): string
    {
        return TenantContext::dashboardPathForRole($role);
    }
}
