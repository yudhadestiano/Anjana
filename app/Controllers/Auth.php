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

        $subscription = SubscriptionService::evaluate($school);
        if ($subscription['is_blocked']) {
            return redirect()->back()->withInput(['username' => $username])->with('error', $subscription['block_reason']);
        }
        $schoolId = (int) $school['id'];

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

        $displayName = $this->resolveDisplayName($db, $schoolId, (int) $user['id'], (string) $user['role'], (string) $user['username']);

        TenantContext::set($schoolId, $school);
        session()->regenerate(true);
        session()->set([
            'isLoggedIn'   => true,
            'user_id'      => (int) $user['id'],
            'school_id'    => $schoolId,
            'school_slug'  => (string) $school['slug'],
            'username'     => $user['username'],
            'display_name' => $displayName,
            'role'         => $user['role'],
        ]);

        $db->table('users')
            ->where('id', (int) $user['id'])
            ->where('school_id', $schoolId)
            ->update([
                'last_login' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return redirect()->to($this->dashboardPathByRole((string) $user['role']))
            ->with('success', 'Selamat datang, ' . $displayName . '.');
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
        }

        return $fallback;
    }

    private function dashboardPathByRole(string $role): string
    {
        return TenantContext::dashboardPathForRole($role);
    }
}
