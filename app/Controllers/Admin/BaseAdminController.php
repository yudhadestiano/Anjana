<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseConnection;

abstract class BaseAdminController extends BaseController
{
    protected BaseConnection $db;
    protected int $schoolId = 0;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);
        $this->db       = \Config\Database::connect();
        $this->schoolId = $this->currentSchoolId();
    }

    protected function getActiveTahunAjaran(): ?array
    {
        $row = $this->db->table('tahun_ajaran')
            ->where('school_id', $this->schoolId)
            ->where('is_aktif', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    protected function findOwned(string $table, int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $row = $this->db->table($table)
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    protected function existsOwned(string $table, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->db->table($table)
            ->where('id', $id)
            ->where('school_id', $this->schoolId)
            ->countAllResults() > 0;
    }

    /**
     * Membuat atau memperbarui akun login pada tabel users yang tertaut ke profil guru/siswa di tenant aktif.
     *
     * @return array{ok: bool, message: string}
     */
    protected function saveLinkedAccount(
        string $profileTable,
        int $profileId,
        string $role,
        string $username,
        string $password,
        bool $profileIsActive
    ): array {
        $profile = $this->findOwned($profileTable, $profileId);
        if (! $profile) {
            return ['ok' => false, 'message' => 'Data profil tidak ditemukan.'];
        }

        $username = trim($username);
        $now      = date('Y-m-d H:i:s');
        $userId   = ! empty($profile['user_id']) ? (int) $profile['user_id'] : null;

        if ($userId === null) {
            if ($username === '' || strlen($password) < 6) {
                return ['ok' => false, 'message' => 'Username wajib diisi dan password minimal 6 karakter untuk membuat akun baru.'];
            }

            $dup = $this->db->table('users')
                ->where('school_id', $this->schoolId)
                ->where('username', $username)
                ->countAllResults();
            if ($dup > 0) {
                return ['ok' => false, 'message' => 'Username sudah digunakan oleh akun lain di sekolah ini.'];
            }

            $this->db->transBegin();
            $this->db->table('users')->insert([
                'school_id'     => $this->schoolId,
                'username'      => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role'          => $role,
                'is_active'     => $profileIsActive ? 1 : 0,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $newUserId = (int) $this->db->insertID();

            $this->db->table($profileTable)
                ->where('id', $profileId)
                ->where('school_id', $this->schoolId)
                ->update([
                    'user_id'    => $newUserId,
                    'updated_at' => $now,
                ]);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();

                return ['ok' => false, 'message' => 'Gagal membuat akun login.'];
            }
            $this->db->transCommit();

            return ['ok' => true, 'message' => 'Akun login berhasil dibuat dan ditautkan.'];
        }

        if ($username === '') {
            return ['ok' => false, 'message' => 'Username wajib diisi.'];
        }

        $dup = $this->db->table('users')
            ->where('school_id', $this->schoolId)
            ->where('username', $username)
            ->where('id !=', $userId)
            ->countAllResults();
        if ($dup > 0) {
            return ['ok' => false, 'message' => 'Username sudah digunakan oleh akun lain di sekolah ini.'];
        }

        $updateData = [
            'username'   => $username,
            'is_active'  => $profileIsActive ? 1 : 0,
            'updated_at' => $now,
        ];

        if ($password !== '') {
            if (strlen($password) < 6) {
                return ['ok' => false, 'message' => 'Password baru minimal 6 karakter.'];
            }
            $updateData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $this->db->table('users')
            ->where('id', $userId)
            ->where('school_id', $this->schoolId)
            ->update($updateData);

        return ['ok' => true, 'message' => 'Akun login berhasil diperbarui.'];
    }
}
