<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Libraries\LoginThrottle;
use App\Libraries\PlatformAuditLogger;
use App\Libraries\TenantContext;

class Auth extends BaseController
{
    public function loginForm()
    {
        if (session()->get('platformLoggedIn') === true && (int) session()->get('platform_user_id') > 0) {
            return redirect()->to(site_url('platform/dashboard'));
        }

        return view('platform/login', [
            'title' => 'Login Platform Owner — Anjana',
        ]);
    }

    public function attemptLogin()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $ip       = (string) ($this->request->getIPAddress() ?: 'unknown');

        $lockRemaining = LoginThrottle::isLocked('platform', $ip, $username);
        if ($lockRemaining > 0) {
            return redirect()->back()
                ->withInput(['username' => $username])
                ->with('error', 'Terlalu banyak percobaan login gagal. Silakan tunggu ' . ceil($lockRemaining / 60) . ' menit sebelum mencoba kembali.');
        }

        if ($username === '' || $password === '') {
            return redirect()->back()->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('platform_users')
            ->where('username', $username)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if (! $user || ! password_verify($password, (string) $user['password_hash'])) {
            $lockedSec = LoginThrottle::recordFailure('platform', $ip, $username);
            PlatformAuditLogger::record(
                'platform_login_failed',
                'platform_user',
                $user ? (int) $user['id'] : null,
                'Percobaan login Platform Owner gagal untuk username "' . $username . '".',
                ['username' => $username, 'locked' => $lockedSec > 0],
                $ip
            );
            $msg = $lockedSec > 0
                ? 'Terlalu banyak percobaan login gagal. Akun dikunci sementara selama ' . ceil($lockedSec / 60) . ' menit.'
                : 'Username atau password Platform Owner salah.';

            return redirect()->back()->withInput(['username' => $username])->with('error', $msg);
        }

        LoginThrottle::clear('platform', $ip, $username);

        // Bersihkan konteks sekolah/GTM agar sesi Platform Owner sepenuhnya terisolasi
        TenantContext::clear();
        session()->remove([
            'isLoggedIn', 'user_id', 'username', 'role', 'school_id', 'school_slug', 'school_nama', 'school_jenjang',
            'gtmLoggedIn', 'gtm_user_id', 'gtm_username', 'gtm_nama', 'gtm_role',
        ]);

        session()->regenerate(true);
        session()->set([
            'platformLoggedIn'  => true,
            'platform_user_id'  => (int) $user['id'],
            'platform_username' => (string) $user['username'],
            'platform_nama'     => (string) $user['nama'],
        ]);

        $db->table('platform_users')->where('id', (int) $user['id'])->update([
            'last_login' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        PlatformAuditLogger::record(
            'platform_login_success',
            'platform_user',
            (int) $user['id'],
            'Login Platform Owner berhasil (' . $user['username'] . ').',
            null,
            $ip
        );

        return redirect()->to(site_url('platform/dashboard'))->with('success', 'Selamat datang di Panel Anjana, ' . $user['nama'] . '.');
    }

    public function logout()
    {
        $userId   = session()->get('platform_user_id') ? (int) session()->get('platform_user_id') : null;
        $username = (string) (session()->get('platform_username') ?: '');
        if ($userId) {
            PlatformAuditLogger::record(
                'platform_logout',
                'platform_user',
                $userId,
                'Logout Platform Owner (' . $username . ').',
                null,
                (string) ($this->request->getIPAddress() ?: '')
            );
        }

        session()->remove(['platformLoggedIn', 'platform_user_id', 'platform_username', 'platform_nama']);
        session()->regenerate(true);

        return redirect()->to(site_url('platform/login'))->with('success', 'Anda telah keluar dari Panel Platform Anjana.');
    }
}
