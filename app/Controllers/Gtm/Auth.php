<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;
use App\Libraries\TenantContext;

class Auth extends BaseController
{
    public function loginForm()
    {
        if (session()->get('gtmLoggedIn') === true && (int) session()->get('gtm_user_id') > 0) {
            return redirect()->to(site_url('gtm/dashboard'));
        }

        return view('gtm/login', [
            'title' => 'Login GTM Sales Team — Anjana',
        ]);
    }

    public function attemptLogin()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('gtm_users')
            ->where('username', $username)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (! $user || ! password_verify($password, (string) $user['password_hash'])) {
            return redirect()->back()
                ->withInput(['username' => $username])
                ->with('error', 'Username atau password GTM Team salah.');
        }

        if (! in_array((string) ($user['role'] ?? ''), ['sales', 'gtm_lead'], true)) {
            return redirect()->back()
                ->withInput(['username' => $username])
                ->with('error', 'Akun tidak memiliki hak akses Divisi GTM Sales.');
        }

        // Bersihkan konteks sekolah/platform agar sesi GTM Sales sepenuhnya terisolasi
        TenantContext::clear();
        session()->remove([
            'isLoggedIn', 'user_id', 'username', 'role', 'school_id', 'school_slug', 'school_nama', 'school_jenjang',
            'platformLoggedIn', 'platform_user_id', 'platform_username', 'platform_nama',
        ]);

        session()->regenerate(true);
        session()->set([
            'gtmLoggedIn'  => true,
            'gtm_user_id'  => (int) $user['id'],
            'gtm_username' => (string) $user['username'],
            'gtm_nama'     => (string) $user['nama'],
            'gtm_role'     => (string) $user['role'],
        ]);

        $db->table('gtm_users')->where('id', (int) $user['id'])->update([
            'last_login' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('gtm/dashboard'))
            ->with('success', 'Selamat datang di Portal GTM Sales Anjana, ' . $user['nama'] . '.');
    }

    public function logout()
    {
        session()->remove(['gtmLoggedIn', 'gtm_user_id', 'gtm_username', 'gtm_nama', 'gtm_role']);

        return redirect()->to(site_url('gtm/login'))->with('success', 'Anda telah keluar dari Portal GTM Sales Team.');
    }
}
