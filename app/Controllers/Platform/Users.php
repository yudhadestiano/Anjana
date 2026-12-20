<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Libraries\PlatformAuditLogger;

class Users extends BaseController
{
    public function index()
    {
        $db    = \Config\Database::connect();
        $users = $db->table('platform_users')->orderBy('id', 'ASC')->get()->getResultArray();
        $logs  = $db->tableExists('platform_audit_logs')
            ? $db->table('platform_audit_logs')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray()
            : [];

        return view('platform/users', [
            'title'      => 'Akun Owner & Audit Log Platform',
            'activeMenu' => 'users',
            'users'      => $users,
            'auditLogs'  => $logs,
            'currentId'  => (int) session()->get('platform_user_id'),
        ]);
    }

    public function changePassword()
    {
        $userId      = (int) session()->get('platform_user_id');
        $currentPass = (string) $this->request->getPost('current_password');
        $newPass     = (string) $this->request->getPost('new_password');
        $confirmPass = (string) $this->request->getPost('confirm_password');

        if ($currentPass === '' || strlen($newPass) < 8) {
            return redirect()->back()->with('error', 'Password saat ini wajib diisi dan password baru minimal 8 karakter.');
        }
        if ($newPass !== $confirmPass) {
            return redirect()->back()->with('error', 'Konfirmasi password baru tidak cocok.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('platform_users')->where('id', $userId)->get()->getRowArray();
        if (! $user || ! password_verify($currentPass, (string) $user['password_hash'])) {
            return redirect()->back()->with('error', 'Password saat ini salah.');
        }

        $db->table('platform_users')->where('id', $userId)->update([
            'password_hash' => password_hash($newPass, PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        PlatformAuditLogger::record(
            'platform_password_changed',
            'platform_user',
            $userId,
            'Platform Owner "' . $user['username'] . '" mengubah password akunnya.',
            null,
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/users'))->with('success', 'Password akun Anda berhasil diperbarui.');
    }

    public function store()
    {
        $rules = [
            'username' => 'required|min_length[4]|max_length[60]|alpha_dash|is_unique[platform_users.username]',
            'nama'     => 'required|min_length[2]|max_length[120]',
            'email'    => 'permit_empty|valid_email|max_length[120]',
            'password' => 'required|min_length[8]|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $db       = \Config\Database::connect();
        $username = strtolower(trim((string) $this->request->getPost('username')));
        $nama     = trim((string) $this->request->getPost('nama'));
        $email    = trim((string) ($this->request->getPost('email') ?? '')) ?: null;
        $now      = date('Y-m-d H:i:s');

        $db->table('platform_users')->insert([
            'username'      => $username,
            'nama'          => $nama,
            'email'         => $email,
            'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $newId = (int) $db->insertID();

        PlatformAuditLogger::record(
            'platform_user_created',
            'platform_user',
            $newId,
            'Menambahkan akun Platform Owner "' . $username . '".',
            ['username' => $username, 'nama' => $nama],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/users'))->with('success', 'Akun Platform Owner "' . $username . '" berhasil ditambahkan.');
    }

    public function toggle(int $id)
    {
        $currentId = (int) session()->get('platform_user_id');
        if ($id === $currentId) {
            return redirect()->back()->with('error', 'Tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('platform_users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return redirect()->back()->with('error', 'Akun Platform Owner tidak ditemukan.');
        }

        $newState = ((int) $user['is_active'] === 1) ? 0 : 1;
        $db->table('platform_users')->where('id', $id)->update([
            'is_active'  => $newState,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        PlatformAuditLogger::record(
            'platform_user_toggled',
            'platform_user',
            $id,
            ($newState === 1 ? 'Mengaktifkan' : 'Menonaktifkan') . ' akun Platform Owner "' . $user['username'] . '".',
            ['is_active' => $newState],
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/users'))
            ->with('success', 'Status akun "' . $user['username'] . '" diubah menjadi ' . ($newState === 1 ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function resetPassword(int $id)
    {
        $newPass = (string) $this->request->getPost('new_password');
        if (strlen($newPass) < 8) {
            return redirect()->back()->with('error', 'Password reset minimal 8 karakter.');
        }

        $db   = \Config\Database::connect();
        $user = $db->table('platform_users')->where('id', $id)->get()->getRowArray();
        if (! $user) {
            return redirect()->back()->with('error', 'Akun Platform Owner tidak ditemukan.');
        }

        $db->table('platform_users')->where('id', $id)->update([
            'password_hash' => password_hash($newPass, PASSWORD_DEFAULT),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        PlatformAuditLogger::record(
            'platform_user_password_reset',
            'platform_user',
            $id,
            'Mereset password akun Platform Owner "' . $user['username'] . '".',
            null,
            (string) ($this->request->getIPAddress() ?: '')
        );

        return redirect()->to(site_url('platform/users'))
            ->with('success', 'Password akun "' . $user['username'] . '" berhasil direset.');
    }
}
