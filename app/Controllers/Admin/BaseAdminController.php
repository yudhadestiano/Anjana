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

    /**
     * Menyimpan payload preview import sementara terisolasi per tenant (`school_id`).
     *
     * @param array<string, mixed> $payload
     */
    protected function saveStagedImportPayload(string $bucket, array $payload): void
    {
        $this->clearStagedImportPayload($bucket);
        $token = bin2hex(random_bytes(16));
        $dir   = WRITEPATH . 'cache/' . $bucket;
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return;
        }

        // Bersihkan file staged import usang > 24 jam agar disk tidak menumpuk
        $cutoff = time() - 86400;
        foreach (glob($dir . '/*.json') ?: [] as $staleFile) {
            if (is_file($staleFile) && (@filemtime($staleFile) ?: time()) < $cutoff) {
                @unlink($staleFile);
            }
        }

        $path = $dir . '/' . $this->schoolId . '_' . $token . '.json';
        if (@file_put_contents($path, json_encode($payload, JSON_UNESCAPED_UNICODE)) !== false) {
            session()->set($bucket . '_token', $token);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function loadStagedImportPayload(string $bucket): ?array
    {
        $token = (string) (session()->get($bucket . '_token') ?? '');
        if ($token === '' || preg_match('/^[a-f0-9]{16,64}$/', $token) !== 1) {
            return null;
        }

        $path = WRITEPATH . 'cache/' . $bucket . '/' . $this->schoolId . '_' . $token . '.json';
        if (! is_file($path)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    protected function clearStagedImportPayload(string $bucket): void
    {
        $token = (string) (session()->get($bucket . '_token') ?? '');
        if ($token !== '' && preg_match('/^[a-f0-9]{16,64}$/', $token) === 1) {
            $path = WRITEPATH . 'cache/' . $bucket . '/' . $this->schoolId . '_' . $token . '.json';
            if (is_file($path)) {
                @unlink($path);
            }
        }
        session()->remove($bucket . '_token');
    }

    /**
     * Mengirim file Excel (.xlsx) atau CSV dari matriks baris tabel sebagai response unduhan.
     *
     * @param array<int, array<int, string>> $matrix
     */
    protected function sendSpreadsheetDownload(
        array $matrix,
        string $format,
        string $baseFilename,
        string $sheetTitle
    ) {
        $fmt = strtolower(trim($format));
        if ($fmt !== 'csv') {
            $xlsx = \App\Libraries\SpreadsheetTemplateHelper::buildXlsxFromMatrix($matrix, $sheetTitle);
            if ($xlsx !== null) {
                return $this->response
                    ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                    ->setHeader('Content-Disposition', 'attachment; filename="' . $baseFilename . '.xlsx"')
                    ->setBody($xlsx);
            }
        }

        $csv = \App\Libraries\SpreadsheetTemplateHelper::buildCsvFromMatrix($matrix);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $baseFilename . '.csv"')
            ->setBody($csv);
    }
}
