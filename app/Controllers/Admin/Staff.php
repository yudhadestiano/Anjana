<?php

namespace App\Controllers\Admin;

/**
 * Pengelolaan akun operator sekolah (khusus role ppdb_admin & finance) oleh Admin Sekolah.
 * Seluruh query & mutasi dikunci ke $this->schoolId milik admin yang sedang login.
 */
class Staff extends BaseAdminController
{
    private const ASSIGNABLE_ROLES = [
        'guru_bk'        => 'Guru BK / Konseling (Radar Presensi, Izin & Poin Siswa)',
        'ppdb_admin'     => 'Admin PPDB (Panitia Penerimaan Siswa Baru)',
        'finance'        => 'Staff Finance (SPP, Gaji, OPEX & CAPEX)',
        'kepala_sekolah' => 'Kepala Sekolah (Monitoring & Approval Read-Only)',
        'yayasan'        => 'Pengurus Yayasan (Monitoring Terpadu Read-Only)',
    ];

    public function index()
    {
        $staff = $this->db->table('users')
            ->select('id, school_id, username, role, is_active, last_login, created_at')
            ->where('school_id', $this->schoolId)
            ->whereIn('role', ['admin', 'guru_bk', 'ppdb_admin', 'finance', 'kepala_sekolah', 'yayasan'])
            ->orderBy("FIELD(role, 'admin', 'kepala_sekolah', 'yayasan', 'guru_bk', 'ppdb_admin', 'finance')", '', false)
            ->orderBy('username', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/staff/index', [
            'title'           => 'Akun Panitia PPDB & Staff Sekolah',
            'activeMenu'      => 'staff',
            'staff'           => $staff,
            'assignableRoles' => self::ASSIGNABLE_ROLES,
        ]);
    }

    public function store()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $role     = trim((string) $this->request->getPost('role'));

        if (! isset(self::ASSIGNABLE_ROLES[$role])) {
            return redirect()->back()->withInput()->with('error', 'Role staff yang dipilih tidak valid.');
        }

        if ($username === '' || ! preg_match('/^[a-zA-Z0-9._\-]{3,60}$/', $username)) {
            return redirect()->back()->withInput()->with('error', 'Username wajib 3-60 karakter (huruf, angka, titik, garis bawah, atau tanda hubung).');
        }

        if (strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Password minimal 6 karakter.');
        }

        $dup = $this->db->table('users')
            ->where('school_id', $this->schoolId)
            ->where('username', $username)
            ->countAllResults();

        if ($dup > 0) {
            return redirect()->back()->withInput()->with('error', 'Username "' . $username . '" sudah terdaftar di sekolah ini.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('users')->insert([
            'school_id'     => $this->schoolId,
            'username'      => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role'          => $role,
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $newUserId = (int) $this->db->insertID();
        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'staff',
            'users',
            $newUserId,
            'create_staff',
            'Tambah akun ' . $role . ': ' . $username,
            null,
            ['username' => $username, 'role' => $role],
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('admin/staff'))
            ->with('success', 'Akun "' . $username . '" dengan role ' . $role . ' berhasil ditambahkan untuk sekolah ini.');
    }

    public function toggle(int $id)
    {
        $target = $this->findStaffOwned($id);
        if (! $target) {
            return redirect()->to(site_url('admin/staff'))->with('error', 'Akun operator tidak ditemukan atau tidak dapat diubah.');
        }

        $next = (int) $target['is_active'] === 1 ? 0 : 1;
        $this->db->table('users')
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->update([
                'is_active'  => $next,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'staff',
            'users',
            $id,
            'toggle_staff',
            'Ubah status akun ' . $target['username'] . ' -> ' . ($next === 1 ? 'aktif' : 'nonaktif'),
            ['is_active' => (int) $target['is_active']],
            ['is_active' => $next],
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('admin/staff'))
            ->with('success', 'Status akun "' . $target['username'] . '" diubah menjadi ' . ($next === 1 ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function resetPassword(int $id)
    {
        $target = $this->findStaffOwned($id);
        if (! $target) {
            return redirect()->to(site_url('admin/staff'))->with('error', 'Akun operator tidak ditemukan.');
        }

        $newPass = (string) $this->request->getPost('password');
        if (strlen($newPass) < 6) {
            return redirect()->to(site_url('admin/staff'))->with('error', 'Password baru minimal 6 karakter.');
        }

        $this->db->table('users')
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->update([
                'password_hash' => password_hash($newPass, PASSWORD_DEFAULT),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
        \App\Libraries\ActivityAuditService::log(
            $this->schoolId,
            'staff',
            'users',
            $id,
            'reset_password_staff',
            'Reset password akun ' . $target['username'] . ' (' . $target['role'] . ')',
            null,
            null,
            null,
            null,
            $this->db
        );

        return redirect()->to(site_url('admin/staff'))
            ->with('success', 'Password untuk akun "' . $target['username'] . '" berhasil diperbarui.');
    }

    private function findStaffOwned(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table('users')
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->whereIn('role', array_keys(self::ASSIGNABLE_ROLES))
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}
