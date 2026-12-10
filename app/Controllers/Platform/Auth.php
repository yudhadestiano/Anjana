<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;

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
            return redirect()->back()->withInput(['username' => $username])->with('error', 'Username atau password Platform Owner salah.');
        }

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

        return redirect()->to(site_url('platform/dashboard'))->with('success', 'Selamat datang di Panel Anjana, ' . $user['nama'] . '.');
    }

    public function logout()
    {
        session()->remove(['platformLoggedIn', 'platform_user_id', 'platform_username', 'platform_nama']);

        return redirect()->to(site_url('platform/login'))->with('success', 'Anda telah keluar dari Panel Platform Anjana.');
    }
}
