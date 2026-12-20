<?php

namespace App\Controllers\Gtm;

use App\Controllers\BaseController;

class Team extends BaseController
{
    public function index()
    {
        $db    = \Config\Database::connect();
        $users = $db->table('gtm_users')->orderBy('id', 'ASC')->get()->getResultArray();

        return view('gtm/team', [
            'title'      => 'Manajemen Akun GTM Sales Team',
            'activeMenu' => 'team',
            'users'      => $users,
        ]);
    }

    public function store()
    {
        $username = strtolower(trim((string) $this->request->getPost('username')));
        $nama     = trim((string) $this->request->getPost('nama'));
        $email    = strtolower(trim((string) ($this->request->getPost('email') ?? '')));
        $role     = trim((string) ($this->request->getPost('role') ?? 'sales'));
        $password = (string) $this->request->getPost('password');

        if (! preg_match('/^[a-z0-9_\-]{3,50}$/', $username) || $nama === '' || strlen($password) < 8) {
            return redirect()->back()->withInput()->with('error', 'Username (3-50 alfanumerik/-/_), nama, dan password min. 8 karakter wajib diisi.');
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return redirect()->back()->withInput()->with('error', 'Format alamat email anggota tim tidak valid.');
        }

        if (! in_array($role, ['sales', 'gtm_lead'], true)) {
            $role = 'sales';
        }

        $db = \Config\Database::connect();
        if ($db->table('gtm_users')->where('username', $username)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Username "' . $username . '" sudah digunakan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->table('gtm_users')->insert([
            'username'      => $username,
            'nama'          => $nama,
            'email'         => $email !== '' ? $email : null,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        return redirect()->to(site_url('gtm/team'))
            ->with('success', 'Akun tim sales "' . $nama . '" (' . $username . ') berhasil dibuat.');
    }

    public function toggle(int $id)
    {
        if ($id === (int) session()->get('gtm_user_id')) {
            return redirect()->back()->with('error', 'Tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('gtm_users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return redirect()->back()->with('error', 'Akun tidak ditemukan.');
        }

        $newState = ((int) $user['is_active'] === 1) ? 0 : 1;
        $db->table('gtm_users')->where('id', $id)->update([
            'is_active'  => $newState,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('gtm/team'))
            ->with('success', 'Status akun "' . $user['username'] . '" diubah menjadi ' . ($newState === 1 ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function resetPassword(int $id)
    {
        $newPass = (string) $this->request->getPost('new_password');
        if (strlen($newPass) < 8) {
            return redirect()->back()->with('error', 'Password reset minimal 8 karakter.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('gtm_users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return redirect()->back()->with('error', 'Akun tidak ditemukan.');
        }

        $db->table('gtm_users')->where('id', $id)->update([
            'password_hash' => password_hash($newPass, PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('gtm/team'))
            ->with('success', 'Password akun "' . $user['username'] . '" berhasil direset.');
    }
}
